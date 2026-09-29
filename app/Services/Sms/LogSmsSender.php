<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;

/** Development driver: writes the message to the log instead of sending it. */
class LogSmsSender implements SmsSender
{
    public function delivers(): bool
    {
        return false;
    }

    public function send(string $phone, string $message): void
    {
        Log::info('SMS (not sent, log driver)', ['phone' => $phone, 'message' => $message]);
    }
}
