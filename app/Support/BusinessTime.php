<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class BusinessTime
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.business_timezone', 'Asia/Jakarta'));
    }

    public static function local(string $date, string $time = '00:00'): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d H:i', "$date $time", config('app.business_timezone', 'Asia/Jakarta'));
    }

    public static function todayBounds(): array
    {
        $start = self::now()->startOfDay();

        return [$start->utc(), $start->addDay()->utc()];
    }
}
