<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Order;
use App\OrderStatus;
use App\Services\DeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CourierController extends Controller
{
    public function index(): View
    {
        return view('admin.couriers.index', [
            'couriers' => Admin::where('role', Admin::ROLE_COURIER)->orderByDesc('is_active')->orderBy('name')
                ->withCount([
                    'deliveries as active_count' => fn ($orders) => $orders->whereIn('order_status', [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped]),
                    'deliveries as delivered_count' => fn ($orders) => $orders->where('order_status', OrderStatus::Delivered),
                ])->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9._-]+$/', 'unique:admins,username'],
            'password' => ['required', 'string', 'max:200', Password::min(10)],
        ], [
            'name.required' => 'Нэрийг оруулна уу.', 'username.required' => 'Нэвтрэх нэрийг оруулна уу.',
            'username.regex' => 'Нэвтрэх нэр зөвхөн жижиг латин үсэг, тоо, . _ - агуулна.', 'username.unique' => 'Энэ нэвтрэх нэр бүртгэлтэй байна.',
            'password.required' => 'Нууц үг оруулна уу.', 'password.min' => 'Нууц үг хамгийн багадаа 10 тэмдэгт байна.',
        ]);
        $courier = new Admin;
        $courier->forceFill([...$data, 'username' => strtolower($data['username']), 'role' => Admin::ROLE_COURIER, 'is_active' => true])->save();

        return to_route('admin.couriers.index')->with('success', "{$courier->name} хүргэгч нэмэгдлээ. Нэвтрэх нэр: {$courier->username}");
    }

    public function update(Request $request, Admin $courier): RedirectResponse
    {
        abort_unless($courier->isCourier(), 404);
        $active = (bool) $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        DB::transaction(function () use ($courier, $active) {
            $courier->forceFill(['is_active' => $active])->save();
            if (! $active) {
                // Orders this courier took but has not left with go back to the pool.
                Order::where('courier_id', $courier->id)
                    ->whereIn('order_status', array_map(fn ($status) => $status->value, DeliveryService::READY))
                    ->update(['courier_id' => null, 'claimed_at' => null]);
            }
        });

        return to_route('admin.couriers.index')->with('success', $active ? 'Хүргэгчийг идэвхжүүллээ.' : 'Хүргэгчийг идэвхгүй болголоо. Гараагүй захиалгууд нь буцаж хүлээгдэж буй болсон.');
    }

    /**
     * Removes a courier account. Orders still on the road must be finished first; orders taken but not
     * yet out go back to the pool. Delivered orders keep their history without the courier link.
     */
    public function destroy(Admin $courier): RedirectResponse
    {
        abort_unless($courier->isCourier(), 404);
        $deleted = DB::transaction(function () use ($courier) {
            $locked = Admin::whereKey($courier->id)->lockForUpdate()->firstOrFail();
            if (Order::where('courier_id', $locked->id)->where('order_status', OrderStatus::Shipped)->lockForUpdate()->exists()) {
                return false;
            }
            Order::where('courier_id', $locked->id)
                ->whereIn('order_status', array_map(fn ($status) => $status->value, DeliveryService::READY))
                ->update(['courier_id' => null, 'claimed_at' => null]);
            $locked->delete();

            return true;
        });

        return $deleted
            ? to_route('admin.couriers.index')->with('success', "{$courier->name} хүргэгчийг устгалаа. Гараагүй захиалгууд нь бусад хүргэгчид шилжлээ.")
            : to_route('admin.couriers.index')->withErrors(['courier' => "{$courier->name} хүргэлтэд гарсан захиалгатай байна. Хүргэж дууссаны дараа устгана уу."]);
    }
}
