<?php

namespace App\Services;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

final class QrCodeService
{
    public function url(string $token): string
    {
        return rtrim(config('app.url'), '/').'/track/'.$token;
    }

    public function png(string $token, int $size = 512): string
    {
        $code = new QrCode(
            data: $this->url($token),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $size,
            margin: (int) ceil($size / 7),
            foregroundColor: new Color(38, 53, 42),
        );

        return (new PngWriter)->write($code)->getString();
    }

    public function scannedToken(string $value): ?string
    {
        $submitted = parse_url($value);
        $base = parse_url(config('app.url'));

        if (! is_array($submitted) || ! is_array($base)
            || ! isset($submitted['scheme'], $submitted['host'], $submitted['path'], $base['scheme'], $base['host'])
            || ! in_array(strtolower($submitted['scheme']), ['http', 'https'], true)
            || array_intersect_key($submitted, array_flip(['user', 'pass', 'query', 'fragment']))
            || strcasecmp($submitted['scheme'], $base['scheme']) !== 0
            || strcasecmp($submitted['host'], $base['host']) !== 0
            || $this->effectivePort($submitted) !== $this->effectivePort($base)) {
            return null;
        }

        $prefix = rtrim($base['path'] ?? '', '/').'/track/';
        if (! str_starts_with($submitted['path'], $prefix)) {
            return null;
        }

        $token = substr($submitted['path'], strlen($prefix));

        return $this->validToken($token) ? $token : null;
    }

    public function validToken(string $token): bool
    {
        return preg_match('/\A[a-f0-9]{64}\z/D', $token) === 1;
    }

    private function effectivePort(array $url): int
    {
        return $url['port'] ?? (strtolower($url['scheme']) === 'https' ? 443 : 80);
    }
}
