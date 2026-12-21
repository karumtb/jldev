<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use App\Mail\OrderStatusChangedMail;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'keyword' => 'nullable|string|max:255',
            'status' => [
                'nullable',
                Rule::in(array_keys(config('order.statuses'))),
            ],
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $orders = Order::with('customer')
            ->withCount('details')
            ->when($request->keyword, function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('order_number', 'like', "%{$keyword}%")
                        ->orWhereHas('customer', function ($customer) use ($keyword) {
                            $customer->where('name', 'like', "%{$keyword}%")
                                ->orWhere('email', 'like', "%{$keyword}%");
                        });
                });
            })
            ->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate($request->per_page ?? 10);

        return response()->json([
            'status' => true,
            'data' => $orders,
        ]);
    }

    public function show(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:orders,id',
        ]);

        $order = Order::with([
            'customer',
            'details.product',
        ])->findOrFail($request->id);

        return response()->json([
            'status' => true,
            'data' => $order,
        ]);
    }

    public function updateStatus(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:orders,id',
            'status' => [
                'required',
                Rule::in(array_keys(config('order.statuses'))),
            ],
        ]);

        $order = Order::with('customer', 'details.product')
            ->findOrFail($validated['id']);

        $oldStatus = $order->status;
        $newStatus = $validated['status'];

        if ($oldStatus === $newStatus) {
            return response()->json([
                'status' => true,
                'message' => 'Order status is already up to date.',
            ]);
        }
        $note = !empty($request->note) ? $request->note : '';
        DB::transaction(function () use ($order, $newStatus, $note) {
            $order->update([
                'status' => $newStatus,
                'message' => $note
            ]);
        });

        // Send notification only when status changes.
        if ($order->customer?->email) {
            try {
                Mail::to($order->customer->email)
                    ->send(new OrderStatusChangedMail(
                        $order,
                        $oldStatus,
                        $newStatus
                    ));
            } catch (\Throwable $e) {
                Log::error('Order status email failed', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Order status updated successfully.',
            'data' => [
                'id' => $order->id,
                'status' => $order->status,
            ],
        ]);
    }
}
