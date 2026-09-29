<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Exceptions\SmsDeliveryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Brevo transactional SMS: https://developers.brevo.com/docs/transactional-sms-endpoints */
class BrevoSmsSender implements SmsSender
{
    public function __construct(private ?string $apiKey, private string $sender) {}

    public function delivers(): bool
    {
        return filled($this->apiKey);
    }

    public function send(string $phone, string $message): void
    {
        if (! $this->delivers()) {
            throw new SmsDeliveryException('Brevo API key is not configured.');
        }
        // Never log the message: it contains the sign-in code.
        $context = ['phone' => substr($phone, 0, -4).'****'];
        try {
            $response = Http::baseUrl('https://api.brevo.com/v3')
                ->withHeaders(['api-key' => $this->apiKey])
                ->acceptJson()->asJson()->connectTimeout(5)->timeout(10)
                ->post('/transactionalSMS/send', [
                    'sender' => mb_substr($this->sender, 0, 11),
                    'recipient' => ltrim($phone, '+'),
                    'content' => $message,
                    'type' => 'transactional',
                    'tag' => 'login-code',
                    // Cyrillic needs unicode; it also shrinks one SMS from 160 to 70 characters.
                    'unicodeEnabled' => preg_match('/[^\x00-\x7F]/', $message) === 1,
                ]);
        } catch (ConnectionException) {
            Log::warning('Brevo SMS unreachable', $context);
            throw new SmsDeliveryException('Brevo is unreachable.');
        }
        if (! $response->successful()) {
            Log::warning('Brevo SMS rejected', [...$context, 'status' => $response->status(), 'code' => $response->json('code')]);
            throw new SmsDeliveryException('Brevo rejected the message.');
        }
    }
}
