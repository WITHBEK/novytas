<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A new 6-digit sign-in code: digits only, and not one of the codes people guess first. */
class SecurePin implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $pin = (string) $value;
        if (! preg_match('/^\d{6}$/D', $pin)) {
            $fail('Код 6 оронтой тоо байна.');

            return;
        }
        $guessable = count(array_unique(str_split($pin))) <= 2          // 111111, 121212, 112211
            || str_contains('0123456789012', $pin) || str_contains('9876543210987', $pin)   // 123456, 654321
            || substr($pin, 0, 3) === substr($pin, 3);                    // 123123
        if ($guessable) {
            $fail('Энэ кодыг таахад амархан байна. Өөр 6 оронтой код сонгоно уу.');
        }
    }
}
