<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class PhoneAuthController extends Controller
{
    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);

        if (str_starts_with($phone, '976')) {
            $phone = substr($phone, 3);
        }

        abort_if(strlen($phone) !== 8, 422, 'Утасны дугаар 8 оронтой байх ёстой.');

        return '+976'.$phone;
    }

    public function requestOtp(Request $request)
    {
        $request->validate([
            'phone' => ['required', 'string'],
        ]);

        $phone = $this->normalizePhone($request->phone);

        OtpCode::where('phone', $phone)
            ->whereNull('verified_at')
            ->delete();

        $otp = (string) random_int(100000, 999999);

        OtpCode::create([
            'phone' => $phone,
            'code_hash' => Hash::make($otp),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
        ]);

        // Одоохондоо SMS холбоогүй учраас local log дээр харуулна
        Log::info("NOVYTAS OTP {$phone}: {$otp}");

        return response()->json([
            'message' => 'OTP код илгээгдлээ.',
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'phone' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
        ]);

        $phone = $this->normalizePhone($request->phone);

        $record = OtpCode::where('phone', $phone)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (! $record || $record->expires_at->isPast()) {
            return response()->json([
                'message' => 'OTP код хүчингүй эсвэл хугацаа дууссан.',
            ], 422);
        }

        if ($record->attempts >= 5) {
            return response()->json([
                'message' => 'Оролдлогын тоо хэтэрсэн.',
            ], 429);
        }

        if (! Hash::check($request->code, $record->code_hash)) {
            $record->increment('attempts');

            return response()->json([
                'message' => 'OTP код буруу байна.',
            ], 422);
        }

        $record->update([
            'verified_at' => now(),
        ]);

        $user = User::firstOrCreate(
            ['phone' => $phone],
            [
                'phone_verified_at' => now(),
                'is_active' => true,
            ]
        );

        if (! $user->phone_verified_at) {
            $user->update([
                'phone_verified_at' => now(),
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Амжилттай нэвтэрлээ.',
            'user' => $user,
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Системээс гарлаа.',
        ]);
    }
}
