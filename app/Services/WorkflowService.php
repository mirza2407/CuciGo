<?php

namespace App\Services;

use InvalidArgumentException;

class WorkflowService
{
    public const RECEIVED = 'Diterima';

    public const WASHED = 'Dicuci';

    public const DRIED = 'Dikeringkan';

    public const IRONED = 'Disetrika';

    public const READY = 'Siap Diambil';

    public const COMPLETED = 'Selesai';

    public const UNPAID = 'Belum Lunas';

    public const PAID = 'Lunas';

    public const PROCESSING_STAGES = [self::WASHED, self::DRIED, self::IRONED];

    public const PREPARATION_STAGES = [self::RECEIVED, ...self::PROCESSING_STAGES];

    public const ACTIVE_STAGES = [...self::PREPARATION_STAGES, self::READY];

    public static function stages(string $serviceSlug): array
    {
        return match ($serviceSlug) {
            'cuci-saja' => [self::RECEIVED, self::WASHED, self::DRIED, self::READY, self::COMPLETED],
            'setrika-saja' => [self::RECEIVED, self::IRONED, self::READY, self::COMPLETED],
            'cuci-setrika' => [self::RECEIVED, self::WASHED, self::DRIED, self::IRONED, self::READY, self::COMPLETED],
            default => throw new InvalidArgumentException('Layanan laundry tidak dikenal.'),
        };
    }

    public static function nextStage(string $serviceSlug, string $currentStatus): ?string
    {
        $stages = self::stages($serviceSlug);
        $position = array_search($currentStatus, $stages, true);
        $next = $position === false ? null : ($stages[$position + 1] ?? null);

        return $next === self::COMPLETED ? null : $next;
    }

    public static function inPreparation(string $status): bool
    {
        return in_array($status, self::PREPARATION_STAGES, true);
    }
}
