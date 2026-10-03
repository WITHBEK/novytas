<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\OrderStatus;
use App\Services\DeliveryService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The courier board. Couriers see only what they need to deliver: order number, items and
 * address, plus the phone number once the order is theirs. Queries select nothing else.
 */
class BoardController extends Controller
{
    public function __construct(private DeliveryService $deliveries) {}

    public function index(Request $request): View
    {
        $me = $request->user('courier');
        $items = ['items' => fn (HasMany $items) => $items->select(['id', 'order_id', 'product_name', 'quantity'])];

        // Deliveries per day for the last 7 days (grouped in PHP so it works on MySQL and SQLite alike).
        $recent = Order::where('courier_id', $me->id)->where('order_status', OrderStatus::Delivered)
            ->where('delivered_at', '>=', today()->subDays(6))->get(['delivered_at'])
            ->countBy(fn (Order $order) => $order->delivered_at->toDateString());
        $week = collect(range(6, 0))->map(fn ($back) => today()->subDays($back))
            ->map(fn ($day) => ['label' => ['Ня', 'Да', 'Мя', 'Лх', 'Пү', 'Ба', 'Бя'][$day->dayOfWeek], 'count' => $recent[$day->toDateString()] ?? 0, 'today' => $day->isToday()]);

        return view('delivery.board', [
            'week' => $week,
            'available' => $this->deliveries->available()->with($items)->oldest('paid_at')
                ->get(['id', 'order_number', 'delivery_address', 'paid_at']),
            'mine' => Order::where('courier_id', $me->id)->whereIn('order_status', [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped])
                ->with($items)->oldest('claimed_at')->get(['id', 'order_number', 'delivery_address', 'phone', 'order_status', 'courier_id', 'claimed_at', 'shipped_at']),
            'deliveredToday' => Order::where('courier_id', $me->id)->where('order_status', OrderStatus::Delivered)
                ->where('delivered_at', '>=', today())->with($items)->latest('delivered_at')->get(['id', 'order_number', 'delivery_address', 'delivered_at']),
            'deliveredThisMonth' => Order::where('courier_id', $me->id)->where('order_status', OrderStatus::Delivered)
                ->where('delivered_at', '>=', now()->startOfMonth())->count(),
        ]);
    }

    public function claim(Request $request, Order $order): RedirectResponse
    {
        $this->deliveries->claim($request->user('courier'), $order);

        return $this->back('Захиалгыг авлаа. "Миний хүргэлтүүд" хэсэгт харагдана.');
    }

    public function ship(Request $request, Order $order): RedirectResponse
    {
        $this->deliveries->ship($request->user('courier'), $order);

        return $this->back('Хүргэлтэд гарсан гэж тэмдэглэлээ.');
    }

    public function deliver(Request $request, Order $order): RedirectResponse
    {
        $this->deliveries->deliver($request->user('courier'), $order);

        return $this->back('Хүргэсэн гэж тэмдэглэлээ.');
    }

    public function release(Request $request, Order $order): RedirectResponse
    {
        $this->deliveries->release($request->user('courier'), $order);

        return $this->back('Захиалгыг буцаалаа. Бусад хүргэгч авах боломжтой.');
    }

    private function back(string $message): RedirectResponse
    {
        return to_route('delivery.index')->with('success', $message);
    }
}
