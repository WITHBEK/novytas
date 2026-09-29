<?php

namespace App\Contracts;

use App\Models\Order;
use App\Models\Payment;

interface PaymentGateway
{
    public function provider(): string;

    public function cancelInvoice(Payment $payment): void;

    public function canReplaceInvoice(): bool;

    /** @return array{invoice_id: string, metadata: array, provider_response?: array} */
    public function createInvoice(Order $order): array;

    /** @return array{status: string, invoice_id: string, payment_id: ?string, order_number: string, amount: int, currency: string} */
    public function checkPayment(Order $order, Payment $payment): array;
}
