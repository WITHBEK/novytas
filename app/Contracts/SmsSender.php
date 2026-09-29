<?php

namespace App\Contracts;

interface SmsSender
{
    /** Whether messages actually reach phones. Phone sign-in is only offered in production when true. */
    public function delivers(): bool;

    public function send(string $phone, string $message): void;
}
