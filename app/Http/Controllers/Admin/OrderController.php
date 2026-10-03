<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PaymentUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListRequest;
use App\Http\Requests\Admin\OrderStatusRequest;
use App\Models\Order;
use App\OrderStatus;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(ListRequest $request): View
    {
        $query = $request->filterQuery(Order::query(), ['order_number', 'customer_name', 'phone'], ['order_status' => 'order_status', 'payment_status' => 'payment_status']);

        if ($request->validated('attention')) {
            $query->whereNotNull('attention_reason');
        }

        return view('admin.orders.index', [
            'orders' => $query->latest('id')->paginate(20)->withQueryString(),
            'statusCounts' => Order::selectRaw('order_status, COUNT(*) AS aggregate')->groupBy('order_status')->pluck('aggregate', 'order_status'),
            'paidOrders' => Order::verifiedPaid()->count(),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', ['order' => $order->load(['items', 'payments'])]);
    }

    public function update(OrderStatusRequest $request, Order $order, OrderStatusService $service): RedirectResponse
    {
        $service->update($order, OrderStatus::from($request->validated('order_status')), OrderStatus::from($request->validated('expected_status')));

        return to_route('admin.orders.show', $order->id)->with('success', 'Захиалгын төлөв шинэчлэгдлээ.');
    }

    public function destroy(Order $order, OrderStatusService $service): RedirectResponse
    {
        try {
            $service->delete($order);
        } catch (PaymentUnavailableException) {
            return to_route('admin.orders.show', $order->id)->withErrors(['order' => 'QPay нэхэмжлэхийг цуцалж чадсангүй, тиймээс захиалгыг устгаагүй. Хэсэг хүлээгээд дахин оролдоно уу.']);
        }

        return to_route('admin.orders.index')->with('success', "{$order->order_number} захиалга устгагдлаа.");
    }
}
