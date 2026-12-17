<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

use App\Mail\AdminProductRequestMail;
use App\Mail\CustomerProductRequestMail;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'message' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Please login to submit your request.'
            ], 401);
        }

        // Get logged-in customer's cart
        $cartItems = Cart::with([
            'product',
            'variant'
        ])
            ->where('user_id', $user->id)
            ->get();


        if ($cartItems->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'Your cart is empty.'
            ], 422);
        }

        try {

            $order = DB::transaction(function () use ($user, $cartItems, $request) {

                $order = Order::create([
                    'order_number' => 'REQ-' .
                        now()->format('Ymd') . '-' .
                        Str::upper(Str::random(6)),

                    'customer_name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone_number ?? null,
                    'message' => $request->message,
                    'status' => 'pending'
                ]);

                foreach ($cartItems as $cart) {

                    if (!$cart->product) {
                        throw new \Exception('A cart product is no longer available.');
                    }

                    // Get variant attributes
                    $attributes = [];

                    if ($cart->variant && !empty($cart->variant->product_attributes)) {

                        $variantAttributes = $cart->variant->product_attributes;

                        // Extract all attribute IDs
                        $attributeIds = collect($variantAttributes)
                            ->pluck('product_attribute_id')
                            ->filter()
                            ->unique()
                            ->values();

                        // Fetch attribute names in one query
                        $attributeNames = ProductAttribute::whereIn('id', $attributeIds)
                            ->pluck('name', 'id');

                        // Format attributes
                        $attributes = collect($variantAttributes)
                            ->map(function ($item) use ($attributeNames) {

                                return [
                                    'attribute' => $attributeNames[$item['product_attribute_id']] ?? 'Unknown',
                                    'value' => $item['value'] ?? null,
                                ];
                            })
                            ->values()
                            ->toArray();
                    }

                    $order->details()->create([

                        'product_id' => $cart->product_id,

                        // New attributes format
                        'attributes' => $attributes,

                        'quantity' => $cart->quantity,

                        'notes' => null,

                    ]);
                }

                return $order;
            });

            // Load saved order details
            $order->load('details.product');

            foreach ($order->details as $detail) {
                $detail->setRelation(
                    'selectedAttributes',
                    $detail->attributeRecords()
                );
            }

            // Admin email
            try {
                $adminEmail = env('ORDER_REQUEST_RECEIVED_EMAIL');

                if ($adminEmail) {
                    Mail::to($adminEmail)->send(
                        new AdminProductRequestMail($order)
                    );
                }
            } catch (\Throwable $e) {
                Log::error('Admin request email failed: ' . $e->getMessage());
            }

            // Customer email
            try {
                Mail::to($user->email)->send(
                    new CustomerProductRequestMail($order)
                );
            } catch (\Throwable $e) {
                Log::error('Customer request email failed: ' . $e->getMessage());
            }

            // Remove cart items after successful order creation
            Cart::where('user_id', $user->id)->delete();

            return response()->json([
                'status' => true,
                'message' => 'Your product request has been submitted successfully.',
                'data' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number
                ]
            ], 201);
        } catch (\Throwable $e) {

            Log::error('Product request failed: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Unable to submit product request.'
            ], 500);
        }
    }
}
