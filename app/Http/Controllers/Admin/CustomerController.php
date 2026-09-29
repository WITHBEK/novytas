<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListRequest;
use App\Models\User;
use App\PaymentStatus;
use App\Rules\SecurePin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Read-only view of storefront customers. Admins can block an account but never edit its sign-in identity. */
class CustomerController extends Controller
{
    public function index(ListRequest $request): View
    {
        $query = $request->filterQuery($this->withTotals(User::query()), ['name', 'phone', 'email'], ['active' => 'is_active']);
        match ($request->validated('method')) {
            'phone' => $query->whereNotNull('password'),
            'google' => $query->whereNotNull('google_id'),
            default => null,
        };

        return view('admin.customers.index', ['customers' => $query->latest('id')->paginate(20)->withQueryString()]);
    }

    public function show(User $customer): View
    {
        $customer = $this->withTotals(User::whereKey($customer->id))->firstOrFail();

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->latest('id')->paginate(10),
        ]);
    }

    public function update(Request $request, User $customer): RedirectResponse
    {
        $active = $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        DB::transaction(function () use ($customer, $active) {
            $customer->forceFill(['is_active' => (bool) $active])->save();
            if (! $active) {
                // Sign the customer out everywhere: stored sessions and "remember me" cookies.
                $customer->forceFill(['remember_token' => Str::random(60)])->save();
                $this->endSessions($customer);
            }
        });

        return to_route('admin.customers.show', $customer->id)
            ->with('success', $active ? 'Хэрэглэгчийг идэвхжүүллээ.' : 'Хэрэглэгчийг идэвхгүй болголоо. Тэр дахин нэвтэрч чадахгүй.');
    }

    /**
     * The customer forgot their password (there is no SMS/email reset): issue a one-time temporary
     * password that staff read out by phone. It is shown once and signs the customer out elsewhere.
     */
    public function resetPassword(User $customer): RedirectResponse
    {
        abort_unless($customer->phone, 422);
        do {
            $temporary = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Validator::make(['pin' => $temporary], ['pin' => new SecurePin])->fails());
        DB::transaction(function () use ($customer, $temporary) {
            $customer->forceFill(['password' => $temporary, 'remember_token' => Str::random(60)])->save();
            $this->endSessions($customer);
        });

        return to_route('admin.customers.show', $customer->id)->with('temporary_password', $temporary);
    }

    private function endSessions(User $customer): void
    {
        $sessions = config('session.table', 'sessions');
        if (Schema::hasTable($sessions)) {
            DB::table($sessions)->where('user_id', $customer->id)->delete();
        }
    }

    private function withTotals(Builder $query): Builder
    {
        return $query->withCount('orders')
            ->withSum(['orders as paid_total' => fn (Builder $orders) => $orders->where('payment_status', PaymentStatus::Paid->value)], 'total_amount');
    }
}
