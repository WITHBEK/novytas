<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListRequest;
use App\Models\User;
use App\PaymentStatus;
use App\Rules\SecurePin;
use App\Services\PhoneNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Storefront customers: admins can correct contact details, block, reset the code or delete an account. */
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

    /** Correct a customer's name, phone or email. A changed phone or email signs them out everywhere. */
    public function update(Request $request, User $customer, PhoneNormalizer $phones): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
        ], ['email.email' => 'Имэйл хаяг буруу байна.']);
        $phone = filled($data['phone'] ?? null) ? $phones->normalize($data['phone']) : null;
        $email = filled($data['email'] ?? null) ? strtolower(trim($data['email'])) : null;
        if (! $phone && ! $customer->google_id) {
            throw ValidationException::withMessages(['phone' => 'Утасны дугаараар нэвтэрдэг хэрэглэгчийн дугаарыг хоосон орхих боломжгүй.']);
        }
        DB::transaction(function () use ($customer, $data, $phone, $email) {
            $locked = User::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            if ($phone && User::where('phone', $phone)->whereKeyNot($locked->id)->exists()) {
                throw ValidationException::withMessages(['phone' => 'Энэ дугаараар өөр хэрэглэгч бүртгэлтэй байна.']);
            }
            if ($email && User::where('email', $email)->whereKeyNot($locked->id)->exists()) {
                throw ValidationException::withMessages(['email' => 'Энэ имэйлээр өөр хэрэглэгч бүртгэлтэй байна.']);
            }
            $identityChanged = $locked->phone !== $phone || $locked->email !== $email;
            $locked->forceFill(['name' => filled($data['name'] ?? null) ? trim($data['name']) : null, 'phone' => $phone, 'email' => $email]);
            if ($identityChanged) {
                $locked->forceFill(['remember_token' => Str::random(60)]);
            }
            $locked->save();
            if ($identityChanged) {
                $this->endSessions($locked);
            }
        });

        return to_route('admin.customers.show', $customer->id)->with('success', 'Хэрэглэгчийн мэдээлэл шинэчлэгдлээ.');
    }

    /** Removes the account and signs it out; its orders stay in the order history without the link. */
    public function destroy(User $customer): RedirectResponse
    {
        DB::transaction(function () use ($customer) {
            $this->endSessions($customer);
            $customer->delete();
        });

        return to_route('admin.customers.index')->with('success', 'Хэрэглэгч устгагдлаа. Захиалгын түүх хадгалагдсан.');
    }

    public function status(Request $request, User $customer): RedirectResponse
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
