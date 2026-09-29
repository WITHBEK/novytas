<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class PhoneNormalizer
{
    public function normalize(string $phone): string
    {
        $phone = trim($phone);
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (! preg_match('/^\+?[0-9\s()-]+$/D', $phone)
            || (str_starts_with($phone, '+') && ! (strlen($digits) === 11 && str_starts_with($digits, '976')))) {
            throw ValidationException::withMessages(['phone' => 'Монгол улсын 8 оронтой утасны дугаар оруулна уу.']);
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '976')) {
            $digits = substr($digits, 3);
        }
        if (strlen($digits) !== 8) {
            throw ValidationException::withMessages(['phone' => 'Монгол улсын 8 оронтой утасны дугаар оруулна уу.']);
        }

        return '+976'.$digits;
    }
}
