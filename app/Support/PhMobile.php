<?php

namespace App\Support;

class PhMobile
{
    public const PATTERN = '/^09\d{9}$/';

    /** Turns "+63 917 123 4567", "917-123-4567" and similar into "09171234567". */
    public static function normalize(string $phone): string
    {
        $digits = (string) preg_replace('/\D/', '', $phone);

        return match (true) {
            strlen($digits) === 12 && str_starts_with($digits, '639') => '0'.substr($digits, 2),
            strlen($digits) === 10 && str_starts_with($digits, '9') => '0'.$digits,
            default => $digits,
        };
    }
}
