<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomerDashboardController extends Controller
{
    public function index(Request $request)
    {
        try {

            $user = $request->user();

            // Base order query for logged-in customer
            $orders = Order::where('user_id', $user->id);

            // Total orders
            $totalOrders = (clone $orders)->count();

            // Pending orders (Pending + Processing)
            $pendingOrders = (clone $orders)
                ->whereIn('status', ['pending', 'processing'])
                ->count();

            // Completed orders
            $completedOrders = (clone $orders)
                ->where('status', 'completed')
                ->count();

            // Latest 3 orders
            $recentOrders = (clone $orders)
                ->select(
                    'id',
                    'order_number',
                    'user_id',
                    'message',
                    'status',
                    'created_at'
                )
                ->latest('created_at')
                ->take(3)
                ->get()
                ->map(function ($order) {
                    return [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'date' => $order->created_at->format('d M Y'),
                        'status' => ucfirst($order->status),
                    ];
                });

            return response()->json([
                'status' => true,
                'message' => 'Dashboard data fetched successfully.',
                'data' => [
                    'summary' => [
                        'total_orders' => $totalOrders,
                        'pending_orders' => $pendingOrders,
                        'completed_orders' => $completedOrders,
                    ],
                    'recent_orders' => $recentOrders,
                ]
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'status' => false,
                'message' => 'Unable to fetch dashboard data.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function orderDetails(Request $request)
    {
        try {

            // Validation
            $validator = Validator::make($request->all(), [
                'order_number' => 'required|string|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Validation failed.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $user = $request->user();

            // Find order belonging to logged-in customer
            $order = Order::with([
                'details.product'
            ])
                ->where('user_id', $user->id)
                ->where('order_number', $request->order_number)
                ->first();

            if (!$order) {
                return response()->json([
                    'status' => false,
                    'message' => 'Order not found.',
                ], 404);
            }

            // Product Details
            $products = $order->details->map(function ($detail) {

                return [
                    'id' => $detail->id,
                    'product_id' => $detail->product_id,
                    'product' => $detail->product,
                    'attributes' => $detail->attributes ?? [],
                    'quantity' => $detail->quantity,
                    'notes' => $detail->notes,
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'Order details fetched successfully.',
                'data' => [
                    'order' => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'status' => $order->status,
                        'date' => $order->created_at?->format('d M Y'),
                        'time' => $order->created_at?->format('h:i A'),
                        'message' => $order->message,
                    ],
                    'products' => $products,
                ]
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'status' => false,
                'message' => 'Unable to fetch order details.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    public function customerOrders(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'search' => 'nullable|string|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Validation failed.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $user = $request->user();

            $query = Order::where('user_id', $user->id);

            // Optional order number search
            if ($request->filled('search')) {
                $query->where('order_number', 'like', '%' . $request->search . '%');
            }

            $orders = $query
                ->select([
                    'id',
                    'order_number',
                    'status',
                    'created_at',
                ])
                ->latest()
                ->get()
                ->map(function ($order) {
                    return [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'date' => $order->created_at?->format('d M Y'),
                        'status' => ucfirst($order->status),
                        'status_class' => strtolower($order->status),
                    ];
                });

            return response()->json([
                'status' => true,
                'message' => 'Customer orders fetched successfully.',
                'data' => [
                    'orders' => $orders,
                    'total_orders' => $orders->count(),
                ],
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'status' => false,
                'message' => 'Unable to fetch customer orders.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
