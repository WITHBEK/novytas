<?php

namespace App\Exceptions;

class PaymentUnavailableException extends \RuntimeException
{
    public function __construct(public readonly bool $safeToRetryInvoice = false)
    {
        parent::__construct('Төлбөрийн үйлчилгээ одоогоор боломжгүй байна. Захиалга хадгалагдсан, дараа дахин оролдоно уу.');
    }
}
