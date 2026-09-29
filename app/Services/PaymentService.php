<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentUnavailableException;
use App\Models\Order;
use App\Models\Payment;
use App\OrderStatus;
use App\PaymentStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private PaymentGateway $gateway, private StockService $stock) {}

    public function invoice(Order $order): Payment
    {
        [$payment, $create] = DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->order_status === OrderStatus::Cancelled || in_array($locked->payment_status, [PaymentStatus::Cancelled->value, PaymentStatus::Refunded->value, PaymentStatus::Expired->value], true)
                || $locked->stock_state === StockService::RELEASED) {
                throw ValidationException::withMessages(['payment' => 'Энэ захиалгад төлбөр үүсгэх боломжгүй.']);
            }
            $latest = $locked->payments()->latest('id')->first();
            if ($latest?->status === 'creating') {
                throw new PaymentUnavailableException;
            }
            if ($latest && in_array($latest->status, ['pending', 'paid'], true)) {
                return [$latest, false];
            }
            if ($latest && ($latest->metadata['invoice_state'] ?? null) !== 'retryable'
                && ! ($latest->provider === $this->gateway->provider() && $this->gateway->canReplaceInvoice())) {
                Log::warning('Invoice requires reconciliation before retry', ['order_number' => $locked->order_number, 'invoice_id' => $latest->invoice_id]);
                throw new PaymentUnavailableException;
            }
            $payment = $latest && ($latest->metadata['invoice_state'] ?? null) === 'retryable' ? $latest : new Payment;
            $payment->forceFill([
                'order_id' => $locked->id, 'provider' => $this->gateway->provider(),
                'amount' => $locked->total_amount, 'status' => 'creating',
                'metadata' => ['invoice_state' => 'creating', 'sender_invoice_no' => $locked->order_number],
            ])->save();
            $locked->forceFill(['payment_status' => PaymentStatus::Pending->value])->save();

            return [$payment, true];
        }, 3);
        if (! $create) {
            return $payment;
        }
        // Commit the attempt before the remote side effect. A timeout/crash cannot
        // roll it back and accidentally send the same invoice creation again.
        try {
            $invoice = $this->gateway->createInvoice($order->fresh());
        } catch (PaymentUnavailableException $exception) {
            $payment->forceFill(['status' => 'failed', 'metadata' => [...$payment->metadata,
                'invoice_state' => $exception->safeToRetryInvoice ? 'retryable' : 'unknown',
            ]])->save();
            throw $exception;
        }

        return DB::transaction(function () use ($order, $payment, $invoice) {
            Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill(['invoice_id' => $invoice['invoice_id'], 'status' => 'pending',
                'metadata' => [...$locked->metadata, ...$invoice['metadata'], 'invoice_state' => 'created'],
                'provider_response' => $invoice['provider_response'] ?? null,
            ])->save();

            return $locked;
        }, 3);
    }

    public function check(Order $order): Order
    {
        return $this->verifyAndFinalize($order);
    }

    public function verifyAndFinalize(Order $order, ?Payment $expectedPayment = null): Order
    {
        [$result, $error] = DB::transaction(function () use ($order, $expectedPayment) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->payment_status === PaymentStatus::Paid->value) {
                return [$locked, null];
            }
            $payment = $locked->payments()->latest('id')->lockForUpdate()->firstOrFail();
            if ($expectedPayment && $expectedPayment->id !== $payment->id) {
                throw new PaymentUnavailableException;
            }
            if ($payment->status !== PaymentStatus::Pending->value) {
                return [$locked, null];
            }
            if ($payment->provider !== $this->gateway->provider()) {
                return $this->fail($locked, $payment, 'provider_mismatch', 'Төлбөрийн үйлчилгээ тохирохгүй байна.');
            }
            // Ask the provider even for cancelled orders: a customer can still pay an open invoice,
            // and money that was really received must never be recorded as failed.
            $receipt = $this->gateway->checkPayment($locked, $payment);
            $status = PaymentStatus::tryFrom($receipt['status']);
            $payment->forceFill(['provider_response' => [...($payment->provider_response ?? []), 'verification' => $receipt]])->save();
            $cancelled = $locked->order_status === OrderStatus::Cancelled;
            if ($status === PaymentStatus::Pending) {
                return $cancelled
                    ? $this->fail($locked, $payment, 'order_cancelled', 'Захиалга цуцлагдсан байна.', PaymentStatus::Cancelled)
                    : [$locked, null];
            }
            if ($status !== PaymentStatus::Paid) {
                return $this->fail($locked, $payment, 'provider_failed', 'Төлбөр амжилтгүй. Дахин оролдоно уу.',
                    $status === PaymentStatus::Cancelled ? PaymentStatus::Cancelled : PaymentStatus::Failed);
            }
            if (! is_int($receipt['amount']) || $receipt['amount'] !== $locked->total_amount || $payment->amount !== $locked->total_amount
                || $receipt['invoice_id'] !== $payment->invoice_id || $receipt['order_number'] !== $locked->order_number
                || $receipt['currency'] !== 'MNT' || ! is_string($receipt['payment_id']) || $receipt['payment_id'] === '') {
                return $this->fail($locked, $payment, 'verification_mismatch', 'Төлбөрийн мэдээлэл захиалгатай тохирохгүй байна.');
            }
            if (! $locked->items()->exists()) {
                return $this->fail($locked, $payment, 'empty_order', 'Захиалгын мэдээлэл хүчингүй байна.');
            }
            $attention = null;
            if ($cancelled) {
                $attention = 'paid_after_cancel';
            } elseif ($locked->stock_state === StockService::RESERVED) {
                $locked->stock_state = StockService::COMMITTED;
            } elseif (! $this->stock->take($locked)) {
                // Legacy order or expired reservation that can no longer be filled.
                $attention = 'stock_shortage';
            }
            if ($attention) {
                Log::warning('Paid order requires staff attention', ['order_number' => $locked->order_number, 'reason' => $attention]);
            }
            $now = now();
            $payment->forceFill([
                'payment_id' => $receipt['payment_id'], 'status' => PaymentStatus::Paid->value,
                'paid_at' => $now, 'verified_at' => $now,
            ])->save();
            $locked->forceFill(['payment_status' => PaymentStatus::Paid->value, 'paid_at' => $now, 'attention_reason' => $attention,
                'order_status' => ! $attention && $locked->order_status === OrderStatus::Pending ? OrderStatus::Confirmed : $locked->order_status,
            ])->save();

            return [$locked, null];
        }, 3);
        if ($error) {
            throw ValidationException::withMessages(['payment' => $error]);
        }

        return $result;
    }

    /**
     * Cancels an unpaid order whose stock hold ran out and returns its units.
     * Returns false when the order was paid meanwhile or the provider could not be reached (retry later).
     */
    public function expire(Order $order): bool
    {
        try {
            $order = $this->verifyAndFinalize($order);
        } catch (ValidationException) {
            $order = $order->fresh();
        } catch (PaymentUnavailableException) {
            return false;
        }
        if ($order->isPaid() || $order->stock_state !== StockService::RESERVED) {
            return false;
        }
        $payment = $order->payments()->latest('id')->first();
        if ($payment?->status === 'creating') {
            return false;
        }
        if ($payment?->status === PaymentStatus::Pending->value && $payment->invoice_id && $payment->provider === $this->gateway->provider()) {
            try {
                // Close the invoice first so the customer cannot pay after the units are released.
                $this->gateway->cancelInvoice($payment);
            } catch (PaymentUnavailableException) {
                return false;
            }
        }

        return DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->isPaid() || $locked->stock_state !== StockService::RESERVED) {
                return false;
            }
            $payment = $locked->payments()->latest('id')->lockForUpdate()->first();
            if ($payment && in_array($payment->status, [PaymentStatus::Pending->value, PaymentStatus::Failed->value], true)) {
                $payment->forceFill(['status' => PaymentStatus::Expired->value,
                    'metadata' => [...($payment->metadata ?? []), 'failure_reason' => 'reservation_expired']])->save();
            }
            $this->stock->release($locked);
            $locked->forceFill(['payment_status' => PaymentStatus::Expired->value, 'order_status' => OrderStatus::Cancelled])->save();

            return true;
        }, 3);
    }

    /** Persist failure inside the transaction; report it only after the transaction commits. */
    private function fail(Order $order, Payment $payment, string $reason, string $message, PaymentStatus $status = PaymentStatus::Failed): array
    {
        Log::warning('Payment verification rejected', ['order_number' => $order->order_number,
            'invoice_id' => $payment->invoice_id, 'reason' => $reason]);
        $payment->forceFill(['status' => $status->value, 'metadata' => [...($payment->metadata ?? []), 'failure_reason' => $reason]])->save();
        $order->forceFill(['payment_status' => $status->value])->save();

        return [$order, $message];
    }
}
