<?php

namespace Tests\Support;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentUnavailableException;
use App\Models\Order;
use App\Models\Payment;
use App\PaymentStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Test-only stand-in for QPay: never part of the application, bound only by the test suite and browser harness. */
class FakeQPayGateway implements PaymentGateway
{
    public function provider(): string
    {
        return 'fake_qpay';
    }

    public function cancelInvoice(Payment $payment): void
    {
        $this->ensureEnabled();
    }

    public function canReplaceInvoice(): bool
    {
        return true;
    }

    private function ensureEnabled(): void
    {
        if (! app()->environment('testing') || config('payments.driver') !== 'fake') {
            throw new PaymentUnavailableException;
        }
    }

    public function createInvoice(Order $order): array
    {
        $this->ensureEnabled();
        if (! $order->exists || ! $order->items()->exists()) {
            throw new \LogicException('An order and its snapshots must exist before invoicing.');
        }

        // Demo bank buttons so the payment page layout can be reviewed locally; they go nowhere.
        $banks = collect(['Хаан банк', 'Голомт банк', 'Худалдаа хөгжлийн банк', 'Хас банк', 'Төрийн банк', 'qPay хэтэвч'])
            ->map(fn ($name) => ['name' => $name, 'description' => 'Туршилт', 'logo' => null, 'link' => '#demo-bank'])->all();

        return [
            'invoice_id' => 'FAKE-NV-'.Str::upper(Str::random(20)),
            'metadata' => ['fake_receipt' => ['status' => PaymentStatus::Pending->value], 'invoice' => ['deeplinks' => $banks]],
        ];
    }

    public function checkPayment(Order $order, Payment $payment): array
    {
        $this->ensureEnabled();
        $receipt = $payment->metadata['fake_receipt'] ?? [];

        return [
            'status' => $receipt['status'] ?? 'pending',
            'invoice_id' => $receipt['invoice_id'] ?? $payment->invoice_id,
            'payment_id' => $receipt['payment_id'] ?? null,
            'order_number' => $receipt['order_number'] ?? $order->order_number,
            'amount' => $receipt['amount'] ?? $payment->amount,
            'currency' => $receipt['currency'] ?? 'MNT',
        ];
    }

    /** Simulates the provider state only; PaymentService must still verify and finalize. */
    public function simulateSuccess(Order $order): void
    {
        $this->ensureEnabled();
        DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->isPaid()) {
                return;
            }
            $payment = $locked->payments()->latest('id')->lockForUpdate()->firstOrFail();
            if ($payment->provider !== $this->provider() || $payment->status !== 'pending') {
                return;
            }
            $payment->forceFill(['metadata' => [...($payment->metadata ?? []), 'fake_receipt' => [
                'status' => 'paid', 'invoice_id' => $payment->invoice_id,
                'order_number' => $locked->order_number, 'payment_id' => 'FAKEPAY-'.Str::uuid(),
                'amount' => $payment->amount, 'currency' => 'MNT',
            ]]])->save();
        }, 3);
    }
}
