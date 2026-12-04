<?php

namespace App\Services;

use InvalidArgumentException;

class PricingService
{
    public const MAX_PRICE_PER_KG = 1_000_000_000;

    public const MAX_WEIGHT_KG = 1000;

    public const WEIGHT_PATTERN = '/\A[0-9]{1,4}(?:\.[0-9]{1,2})?\z/';

    public static function total(string $weightKg, int $pricePerKg): int
    {
        if (! preg_match(self::WEIGHT_PATTERN, $weightKg)) {
            throw new InvalidArgumentException('Berat harus memiliki maksimal dua angka desimal.');
        }

        [$kilograms, $fraction] = array_pad(explode('.', $weightKg, 2), 2, '');
        $hundredths = ((int) $kilograms * 100) + (int) str_pad($fraction, 2, '0');
        if ($hundredths < 1 || $hundredths > self::MAX_WEIGHT_KG * 100) {
            throw new InvalidArgumentException('Berat laundry di luar batas.');
        }

        if ($pricePerKg < 1 || $pricePerKg > self::MAX_PRICE_PER_KG) {
            throw new InvalidArgumentException('Tarif layanan di luar batas.');
        }

        // Round positive amounts to the nearest whole Rupiah, with half values rounded up.
        return intdiv(($hundredths * $pricePerKg) + 50, 100);
    }
}
