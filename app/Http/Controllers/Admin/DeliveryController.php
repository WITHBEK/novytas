<?php

namespace App\Http\Controllers\Admin;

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
class DeliveryController extends Controller
{
    public function __construct(private DeliveryService $deliveries) {}

    public function index(Request $request): View
    {
        $me = $request->user('admin');
        $items = ['items' => fn (HasMany $items) => $items->select(['id', 'order_id', 'product_name', 'quantity'])];

        return view('admin.deliveries.index', [
            'available' => $this->deliveries->available()->with($items)->oldest('paid_at')
                ->get(['id', 'order_number', 'delivery_address']),
            'mine' => Order::where('courier_id', $me->id)->whereIn('order_status', [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped])
                ->with($items)->oldest('claimed_at')->get(['id', 'order_number', 'delivery_address', 'phone', 'order_status', 'courier_id']),
            'deliveredToday' => Order::where('courier_id', $me->id)->where('order_status', OrderStatus::Delivered)
                ->where('delivered_at', '>=', today())->with($items)->latest('delivered_at')->get(['id', 'order_number', 'delivery_address', 'delivered_at']),
        ]);
    }

    public function claim(Request $request, Order $order): RedirectResponse
    {
        $this->deliveries->claim($request->user('admin'), $order);

        return $this->back('Захиалгыг авлаа. "Миний хүргэлтүүд" хэсэгт харагдана.');
    }

    public function ship(Request $request, Order $order): RedirectResponse
    {
        $this->deliveries->ship($request->user('admin'), $order);

        return $this->back('Хүргэлтэд гарсан гэж тэмдэглэлээ.');
    }

    public function deliver(Request $request, Order $order): RedirectResponse
    {
        $this->deliveries->deliver($request->user('admin'), $order);

        return $this->back('Хүргэсэн гэж тэмдэглэлээ.');
    }

    public function release(Request $request, Order $order): RedirectResponse
    {
        $this->deliveries->release($request->user('admin'), $order);

        return $this->back('Захиалгыг буцаалаа. Бусад хүргэгч авах боломжтой.');
    }

    private function back(string $message): RedirectResponse
    {
        return to_route('admin.deliveries.index')->with('success', $message);
    }
}
