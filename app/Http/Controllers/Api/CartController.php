<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CartController extends Controller
{
    /**
     * GET CART
     */
    public function index(Request $request)
    {
        $cart = $this->getCartQuery($request)
            ->with([
                'product' => function ($query) {
                    $query->select([
                        'id',
                        'name',
                        'category_id',
                        'brand_id',
                        'featured_image'
                    ]);
                },

                'product.category' => function ($query) {
                    $query->select([
                        'id',
                        'name',
                        'slug',
                    ]);
                },

                'product.brand' => function ($query) {
                    $query->select([
                        'id',
                        'name',
                        'slug',
                    ]);
                },

                'variant' => function ($query) {
                    $query->select([
                        'id',
                        'product_id',
                        'sku',
                    ]);
                },
            ])
            ->get([
                'id',
                'user_id',
                'session_id',
                'product_id',
                'variant_id',
                'quantity',
            ]);

        return response()->json([
            'status' => true,
            'message' => 'Cart fetched successfully.',
            'data' => $cart,
            'total_items' => $cart->sum('quantity'),
        ]);
    }


    /**
     * ADD TO CART
     */




    public function add(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => [
                'required',
                'integer',
                'exists:products,id'
            ],
            'variant_id' => [
                'nullable',
                'integer',
                'exists:product_variants,id'
            ],
            'quantity' => [
                'required',
                'integer',
                'min:0'
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        // Check variant only when variant_id is provided
        if ($request->filled('variant_id')) {

            $variant = ProductVariant::where('id', $request->variant_id)
                ->where('product_id', $request->product_id)
                ->first();

            if (!$variant) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid product variant.',
                ], 404);
            }
        }

        // Identify cart owner
        $user = Auth::guard('sanctum')->user();

        $owner = $user
            ? ['user_id' => $user->id]
            : ['session_id' => $request->session()->getId()];

        try {

            $result = DB::transaction(function () use ($request, $owner) {

                $cartQuery = Cart::where($owner)
                    ->where('product_id', $request->product_id);

                // Match variant or simple product
                if ($request->filled('variant_id')) {
                    $cartQuery->where('variant_id', $request->variant_id);
                } else {
                    $cartQuery->whereNull('variant_id');
                }

                $cart = $cartQuery->lockForUpdate()->first();

                // Quantity 0 means remove item
                if ((int) $request->quantity === 0) {

                    if ($cart) {
                        $cart->delete();
                    }

                    return [
                        'action' => 'removed',
                        'cart' => null,
                    ];
                }

                // Existing item: update quantity
                if ($cart) {

                    $cart->update([
                        'quantity' => $request->quantity,
                    ]);

                    return [
                        'action' => 'updated',
                        'cart' => $cart,
                    ];
                }

                // Insert new cart item
                $cart = Cart::create(array_merge($owner, [
                    'product_id' => $request->product_id,
                    'variant_id' => $request->variant_id ?: null,
                    'quantity' => $request->quantity,
                ]));

                return [
                    'action' => 'added',
                    'cart' => $cart,
                ];
            });

            if ($result['action'] === 'removed') {
                return response()->json([
                    'status' => true,
                    'message' => 'Product removed from cart.',
                ]);
            }

            return response()->json([
                'status' => true,
                'message' => match ($result['action']) {
                    'added' => 'Product added to cart successfully.',
                    'updated' => 'Cart quantity updated successfully.',
                },
                'data' => [],
            ]);
        } catch (\Throwable $e) {

            Log::error('Cart API Error', [
                'error' => $e->getMessage(),
                'product_id' => $request->product_id,
                'variant_id' => $request->variant_id,
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Unable to update cart.',
            ], 500);
        }
    }




    /**
     * REMOVE CART ITEM
     */
    public function remove(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cart_id' => ['required', 'integer'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $cart = $this->getCartQuery($request)
            ->where('id', $request->cart_id)
            ->first();

        if (!$cart) {
            return response()->json([
                'status' => false,
                'message' => 'Cart item not found.',
            ], 404);
        }

        $cart->delete();

        return response()->json([
            'status' => true,
            'message' => 'Product removed from cart.',
        ]);
    }


    /**
     * CLEAR CART
     */
    public function clear(Request $request)
    {
        $this->getCartQuery($request)->delete();

        return response()->json([
            'status' => true,
            'message' => 'Cart cleared successfully.',
        ]);
    }


    /**
     * CART OWNER
     *
     * Logged-in user: user_id
     * Guest user: session_id
     */
    private function cartOwner(Request $request): array
    {
        $user = Auth::guard('sanctum')->user();

        if ($user) {
            return [
                'user_id' => $user->id,
            ];
        }

        return [
            'session_id' => $request->session()->getId(),
        ];
    }


    /**
     * GET CART QUERY
     */
    private function getCartQuery(Request $request)
    {
        return Cart::where($this->cartOwner($request));
    }
}
