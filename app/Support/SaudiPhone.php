<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class SaudiPhone
{
    /** +9665XXXXXXXX, or null when it is not a Saudi mobile number */
    public static function normalize(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        return match (true) {
            str_starts_with($digits, '966') && strlen($digits) === 12 && $digits[3] === '5' => '+'.$digits,
            str_starts_with($digits, '05') && strlen($digits) === 10 => '+966'.substr($digits, 1),
            str_starts_with($digits, '5') && strlen($digits) === 9 => '+966'.$digits,
            default => null,
        };
    }

    /** The number of a new account: valid, and nobody else's */
    public static function forNewAccount(string $raw): string
    {
        $isAr = app()->getLocale() === 'ar';
        $phone = self::normalize($raw);

        if (! $phone) {
            throw ValidationException::withMessages(['phone' => $isAr
                ? 'يرجى إدخال رقم جوال سعودي صحيح (يبدأ بـ 05 أو 5 ويتكون من 9 أرقام بعد 966+).'
                : 'Please enter a valid Saudi mobile number (e.g. 05XXXXXXXX or 5XXXXXXXX).']);
        }
        if (User::where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => $isAr ? 'رقم الجوال مستخدم مسبقاً.' : 'This phone number is already registered.']);
        }

        return $phone;
    }
}
