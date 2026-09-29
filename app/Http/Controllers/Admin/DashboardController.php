<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $products = Product::selectRaw('COUNT(*) AS total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active, SUM(CASE WHEN stock_quantity = 0 THEN 1 ELSE 0 END) AS out_of_stock, SUM(CASE WHEN is_active = 1 AND stock_quantity <= 5 THEN 1 ELSE 0 END) AS low_stock')->first();
        $statusRows = Order::selectRaw("order_status, COUNT(*) AS aggregate, SUM(CASE WHEN attention_reason IS NOT NULL AND payment_status <> 'refunded' THEN 1 ELSE 0 END) AS attention")->groupBy('order_status')->toBase()->get();
        $statusCounts = $statusRows->pluck('aggregate', 'order_status');
        $orders = (object) ['order_count' => $statusCounts->sum(), 'pending' => $statusCounts['pending'] ?? 0];
        $revenue = Payment::where('status', 'paid')->whereNotNull('verified_at')->whereNotNull('paid_at')
            ->selectRaw('SUM(amount) AS total, SUM(CASE WHEN paid_at BETWEEN ? AND ? THEN amount ELSE 0 END) AS today, SUM(CASE WHEN paid_at BETWEEN ? AND ? THEN amount ELSE 0 END) AS month', [today(), today()->endOfDay(), now()->startOfMonth(), now()])->first();

        return view('admin.dashboard.index', [
            'products' => $products, 'orders' => $orders,
            'paidOrders' => Order::verifiedPaid()->count(),
            'attentionOrders' => (int) $statusRows->sum('attention'),
            'todayOrders' => Order::whereBetween('created_at', [today(), today()->endOfDay()])->count(),
            'revenue' => (int) $revenue->total,
            'recentOrders' => Order::latest('id')->limit(8)->get(),
            'todayRevenue' => (int) $revenue->today,
            'monthRevenue' => (int) $revenue->month,
            'statusCounts' => $statusCounts,
            'lowStock' => Product::where('is_active', true)->where('stock_quantity', '<=', 5)->orderBy('stock_quantity')->limit(5)->get(),
            'lowStockCount' => (int) $products->low_stock,
            'paymentAlerts' => Payment::whereIn('status', ['pending', 'failed', 'expired'])->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->pluck('aggregate', 'status'),
            'recentPayments' => Payment::with('order')->latest('id')->limit(4)->get(),
            'recentProducts' => Product::latest('updated_at')->limit(3)->get(),
        ]);
    }
}
