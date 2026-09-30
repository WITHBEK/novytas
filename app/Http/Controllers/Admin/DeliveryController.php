<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\OrderStatus;
use App\Services\DeliveryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admins watch every delivery and confirm the ones couriers report as handed over. They do not deliver. */
class DeliveryController extends Controller
{
    public const VIEWS = [
        'confirm' => 'Баталгаажуулах',
        'active' => 'Хүргэж буй',
        'waiting' => 'Хүргэгч хүлээж буй',
        'confirmed' => 'Баталгаажсан',
    ];

    public function __construct(private DeliveryService $deliveries) {}

    public function index(Request $request): View
    {
        $view = $request->validate(['view' => ['nullable', Rule::in(array_keys(self::VIEWS))]])['view'] ?? 'confirm';

        return view('admin.deliveries.index', [
            'view' => $view,
            'counts' => collect(self::VIEWS)->map(fn ($label, $key) => $this->scope($key)->count()),
            'orders' => $this->scope($view)->with(['items:id,order_id,product_name,quantity', 'courier:id,name', 'deliveryConfirmer:id,name'])
                ->orderByRaw('COALESCE(delivered_at, shipped_at, claimed_at, paid_at, created_at) DESC')->paginate(50)->withQueryString(),
        ]);
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        $this->deliveries->confirm($request->user('admin'), $order);

        return back()->with('success', $order->order_number.' хүргэлтийг баталгаажууллаа.');
    }

    private function scope(string $view): Builder
    {
        return match ($view) {
            'waiting' => $this->deliveries->available(),
            'active' => Order::whereNotNull('courier_id')->whereIn('order_status', [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped]),
            'confirm' => Order::where('order_status', OrderStatus::Delivered)->whereNull('delivery_confirmed_at'),
            'confirmed' => Order::whereNotNull('delivery_confirmed_at'),
        };
    }
}
