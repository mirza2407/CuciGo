<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class Display
{
    public static function dateTime(?CarbonInterface $value): string
    {
        return self::local($value)?->translatedFormat('d M Y, H:i') ?? '—';
    }

    public static function date(?CarbonInterface $value): string
    {
        return self::local($value)?->translatedFormat('d M Y') ?? '—';
    }

    public static function time(?CarbonInterface $value): string
    {
        return self::local($value)?->format('H:i') ?? '—';
    }

    public static function money(int|string $value): string
    {
        return 'Rp'.number_format((int) $value, 0, ',', '.');
    }

    private static function local(?CarbonInterface $value): ?CarbonInterface
    {
        return $value?->copy()->timezone(config('app.business_timezone', 'Asia/Jakarta'))->locale('id');
    }
}
