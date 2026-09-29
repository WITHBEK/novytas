<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class PhoneAuthController extends Controller
{
    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($phone, '976')) {
            $phone = substr($phone, 3);
        }

        if (strlen($phone) !== 8) {
            throw ValidationException::withMessages([
                'phone' => 'Утасны дугаар 8 оронтой байх ёстой.',
            ]);
        }

        return '+976'.$phone;
    }

    public function requestOtp(Request $request)
    {
        $request->validate([
            'phone' => ['required', 'string'],
        ]);

        $phone = $this->normalizePhone($request->phone);

        $key = 'otp-request:'.$phone;

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->json([
                'message' => 'Хэт олон удаа OTP хүссэн байна. Түр хүлээнэ үү.',
            ], 429);
        }

        RateLimiter::hit($key, 60);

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

        // LOCAL DEVELOPMENT ONLY
        Log::info("NOVYTAS OTP for {$phone}: {$otp}");

        return response()->json([
            'message' => 'OTP код илгээгдлээ.',
            'expires_in' => 300,
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'phone' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
        ]);

        $phone = $this->normalizePhone($request->phone);

        $otpRecord = OtpCode::where('phone', $phone)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (! $otpRecord) {
            return response()->json([
                'message' => 'OTP код олдсонгүй.',
            ], 422);
        }

        if ($otpRecord->expires_at->isPast()) {
            return response()->json([
                'message' => 'OTP кодын хугацаа дууссан.',
            ], 422);
        }

        if ($otpRecord->attempts >= 5) {
            return response()->json([
                'message' => 'OTP шалгах оролдлогын тоо хэтэрсэн.',
            ], 429);
        }

        if (! Hash::check($request->code, $otpRecord->code_hash)) {
            $otpRecord->increment('attempts');

            return response()->json([
                'message' => 'OTP код буруу байна.',
            ], 422);
        }

        $user = DB::transaction(function () use ($otpRecord, $phone) {
            $otpRecord->update([
                'verified_at' => now(),
            ]);

            return User::firstOrCreate(
                ['phone' => $phone],
                [
                    'phone_verified_at' => now(),
                    'is_active' => true,
                ]
            );
        });

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Хэрэглэгчийн эрх идэвхгүй байна.',
            ], 403);
        }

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
