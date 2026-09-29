<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Exceptions\SmsDeliveryException;
use App\Models\OtpCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class PhoneOtpService
{
    public const TTL_MINUTES = 5;

    public const RESEND_SECONDS = 60;

    public const MAX_ATTEMPTS = 5;

    public function __construct(private SmsSender $sms) {}

    /** Phone sign-in needs a real SMS provider outside local development. */
    public function available(): bool
    {
        return $this->sms->delivers() || ! app()->isProduction();
    }

    /** Seconds until another code may be sent to this phone (0 = now). */
    public function cooldown(string $phone): int
    {
        $last = OtpCode::where('phone', $phone)->latest('id')->value('created_at');

        return $last ? max(0, self::RESEND_SECONDS - (int) now()->diffInSeconds($last, true)) : 0;
    }

    public function send(string $phone, string $ip): void
    {
        abort_unless($this->available(), 404);
        if ($wait = $this->cooldown($phone)) {
            throw ValidationException::withMessages(['phone' => "Шинэ код авахын тулд {$wait} секунд хүлээнэ үү."]);
        }
        // Per number and per network, so nobody can flood one phone or many phones with texts.
        foreach (['otp-phone:'.$phone => 3, 'otp-ip:'.$ip => 10] as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                throw ValidationException::withMessages(['phone' => 'Хэт олон удаа код хүслээ. '.ceil(RateLimiter::availableIn($key) / 60).' минутын дараа дахин оролдоно уу.']);
            }
        }
        foreach (['otp-phone:'.$phone, 'otp-ip:'.$ip] as $key) {
            RateLimiter::hit($key, 600);
        }
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DB::transaction(function () use ($phone, $code) {
            OtpCode::where('phone', $phone)->whereNull('verified_at')->delete();
            OtpCode::create(['phone' => $phone, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(self::TTL_MINUTES), 'attempts' => 0]);
        });
        try {
            // Kept under 70 characters so a Cyrillic message is billed as one SMS.
            $this->sms->send($phone, "Novytas код: {$code}. ".self::TTL_MINUTES.' минут хүчинтэй. Хэнд ч бүү хэл.');
        } catch (SmsDeliveryException) {
            OtpCode::where('phone', $phone)->whereNull('verified_at')->delete();
            throw ValidationException::withMessages(['phone' => 'SMS илгээж чадсангүй. Хэдэн минутын дараа дахин оролдох эсвэл Google-ээр нэвтэрнэ үү.']);
        }
    }

    /** Consumes the code on success; every wrong guess counts against the code. */
    public function verify(string $phone, string $code): void
    {
        $error = DB::transaction(function () use ($phone, $code) {
            $record = OtpCode::where('phone', $phone)->whereNull('verified_at')->latest('id')->lockForUpdate()->first();
            if (! $record || $record->expires_at->isPast()) {
                return 'Кодын хугацаа дууссан байна. Шинэ код авна уу.';
            }
            if ($record->attempts >= self::MAX_ATTEMPTS) {
                return 'Буруу оролдлого хэт олон боллоо. Шинэ код авна уу.';
            }
            if (! Hash::check($code, $record->code_hash)) {
                $record->increment('attempts');
                $left = self::MAX_ATTEMPTS - $record->attempts;

                return $left > 0 ? "Код буруу байна. {$left} оролдлого үлдлээ." : 'Буруу оролдлого хэт олон боллоо. Шинэ код авна уу.';
            }
            $record->forceFill(['verified_at' => now()])->save();

            return null;
        });
        if ($error) {
            throw ValidationException::withMessages(['code' => $error]);
        }
    }
}
