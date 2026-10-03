<?php

namespace App\Console\Commands;

use App\Exceptions\PaymentUnavailableException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\QPayGateway;
use Illuminate\Console\Command;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/**
 * Proves the QPay keys in .env work without taking a payment: signs in, creates a 100₮ invoice
 * for a throwaway order inside a rolled-back transaction, checks it and cancels it. Prints no secrets.
 */
class CheckQPay extends Command
{
    protected $signature = 'qpay:check';

    protected $description = 'Check the QPay connection with a 100₮ test invoice that is cancelled straight away';

    public function handle(QPayGateway $gateway): int
    {
        $this->line('Орчин: '.config('payments.qpay.environment').' · '.config('payments.qpay.base_url'));
        $this->line('Driver: '.config('payments.driver').' · Callback: '.config('payments.qpay.callback_url'));
        if (config('payments.driver') !== 'qpay') {
            $this->error('.env дээр PAYMENT_DRIVER=qpay болгоод php artisan config:clear ажиллуулна уу.');

            return self::FAILURE;
        }

        $reason = null;
        Event::listen(MessageLogged::class, function (MessageLogged $log) use (&$reason) {
            $reason ??= $log->context['reason'] ?? null;
            if (isset($log->context['error'])) {
                $reason .= ' ('.$log->context['error'].')';
            }
            if (isset($log->context['provider_code'])) {
                $reason .= ' ('.$log->context['http_status'].' '.$log->context['provider_code'].')';
            }
        });

        DB::beginTransaction();
        try {
            $order = new Order;
            $order->forceFill(['order_number' => 'NV-CHECK'.strtoupper(Str::random(6)), 'customer_name' => 'QPay шалгалт',
                'phone' => '+97699000000', 'delivery_address' => 'QPay шалгалт', 'subtotal' => 100, 'delivery_fee' => 0,
                'total_amount' => 100, 'order_status' => 'pending', 'payment_status' => 'pending'])->save();
            $order->items()->create(['product_name' => 'QPay шалгалт', 'sku' => 'CHECK', 'unit_price' => 100, 'quantity' => 1, 'subtotal' => 100]);

            $invoice = $gateway->createInvoice($order)['provider_response'];
            $this->info('✓ Нэвтрэлт амжилттай');
            $this->info('✓ 100₮-ийн нэхэмжлэх үүслээ · банкны апп: '.count($invoice['deeplinks']));

            $payment = new Payment;
            $payment->forceFill(['provider' => 'qpay', 'invoice_id' => $invoice['invoice_id'], 'status' => 'pending']);
            $this->info('✓ Төлбөр шалгалт: '.$gateway->checkPayment($order, $payment)['status']);
            $gateway->cancelInvoice($payment);
            $this->info('✓ Туршилтын нэхэмжлэх цуцлагдлаа');
        } catch (PaymentUnavailableException) {
            $this->error('✗ QPay холболт амжилтгүй: '.($reason ?? 'тодорхойгүй'));
            $this->line(match (true) {
                str_starts_with((string) $reason, 'configuration_error') => 'QPAY_CLIENT_ID, QPAY_CLIENT_SECRET, QPAY_INVOICE_CODE бөглөгдсөн, QPAY_ENV болон QPAY_BASE_URL таарч, QPAY_CALLBACK_URL https:// байх ёстой.',
                str_contains((string) $reason, '(401'), str_contains((string) $reason, 'UNAUTHORIZED'), str_starts_with((string) $reason, 'authentication_failed') => 'Client ID эсвэл нууц үг буруу, эсвэл sandbox/production орчин таарахгүй байна (QPAY_ENV, QPAY_BASE_URL).',
                str_contains((string) $reason, '(400'), str_contains((string) $reason, 'VALIDATION_ERROR') => 'QPay хүсэлтийг хүлээж авсангүй: QPAY_INVOICE_CODE буруу эсвэл энэ эрхэд хамаарахгүй байж магадгүй.',
                str_contains((string) $reason, 'connection_failure') => 'QPay хугацаандаа хариулсангүй. Хэсэг хүлээгээд дахин оролдоно уу; давтагдвал серверийн интернэт холболтыг шалгана уу.',
                default => 'Дэлгэрэнгүйг storage/logs/laravel.log-оос харна уу.',
            });

            return self::FAILURE;
        } finally {
            DB::rollBack();
        }

        return self::SUCCESS;
    }
}
