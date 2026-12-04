<?php

namespace App\Support;

class IndonesianPhone
{
    public const PATTERN = '/\A628[0-9]{8,11}\z/';

    public static function normalize(string $input): string
    {
        $number = preg_replace('/[\s().-]+/u', '', trim($input)) ?? '';

        return match (true) {
            str_starts_with($number, '+') => substr($number, 1),
            str_starts_with($number, '00') => substr($number, 2),
            str_starts_with($number, '0') => '62'.substr($number, 1),
            str_starts_with($number, '8') => '62'.$number,
            default => $number,
        };
    }

    public static function searchPrefix(string $input): ?string
    {
        $number = self::normalize($input);

        return ctype_digit($number) ? $number : null;
    }
}
