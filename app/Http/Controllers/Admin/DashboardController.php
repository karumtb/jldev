<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $totalCustomers = User::count();

        $totalOrders = Order::count();

        $totalPending = Order::whereRaw(
            'LOWER(status) = ?',
            ['pending']
        )->count();

        $totalDelivered = Order::whereRaw(
            'LOWER(status) = ?',
            ['completed']
        )->count();

        // Monthly order statistics for current year
        $year = now()->year;

        $monthlyOrders = Order::whereYear('created_at', $year)
            ->select('status', 'created_at')
            ->get();

        $months = [];

        for ($month = 1; $month <= 12; $month++) {
            $months[] = [
                'month' => Carbon::create($year, $month, 1)->format('M'),
                'pending' => 0,
                'completed' => 0,
            ];
        }

        foreach ($monthlyOrders as $order) {
            $monthIndex = Carbon::parse($order->created_at)->month - 1;

            $status = strtolower($order->status);

            if ($status === 'pending') {
                $months[$monthIndex]['pending']++;
            }

            if ($status === 'completed') {
                $months[$monthIndex]['completed']++;
            }
        }

        // Latest 5 orders
        $latestOrders = Order::with('customer:id,name,email')
            ->withCount('details')
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer' => $order->customer?->name ?? 'Guest',
                    'order_date' => $order->created_at?->format('d M Y'),
                    'details_count' => $order->details_count,
                    'status' => $order->status,
                ];
            });

        return response()->json([
            'status' => true,
            'message' => 'Dashboard data fetched successfully.',
            'data' => [
                'stats' => [
                    'total_customers' => $totalCustomers,
                    'total_orders' => $totalOrders,
                    'total_pending' => $totalPending,
                    'total_delivered' => $totalDelivered,
                ],

                'chart' => [
                    'year' => $year,
                    'labels' => collect($months)->pluck('month'),
                    'pending' => collect($months)->pluck('pending'),
                    'delivered' => collect($months)->pluck('completed'),
                ],

                'latest_orders' => $latestOrders,
            ],
        ]);
    }
}
