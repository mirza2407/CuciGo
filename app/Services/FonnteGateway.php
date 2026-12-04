<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class FonnteGateway
{
    public function configured(): bool
    {
        $url = (string) config('whatsapp.fonnte.url');
        $origin = parse_url($url);

        return config('whatsapp.enabled')
            && config('whatsapp.driver') === 'fonnte'
            && trim((string) config('whatsapp.fonnte.token')) !== ''
            && ($origin['scheme'] ?? '') === 'https'
            && isset($origin['host'])
            && ! isset($origin['user'])
            && ! isset($origin['pass']);
    }

    /** @return array{status: string, provider_id?: string, error?: string, media_rejected?: bool} */
    public function send(string $recipient, string $message, ?string $qrImage = null): array
    {
        $request = Http::acceptJson()
            ->withHeaders(['Authorization' => trim((string) config('whatsapp.fonnte.token'))])
            ->withoutRedirecting()
            ->connectTimeout(3)
            ->timeout(8);

        if ($qrImage !== null) {
            $request->attach('file', $qrImage, 'cucigo-qr.png', ['Content-Type' => 'image/png']);
        } else {
            $request->asForm();
        }

        try {
            $response = $request->post((string) config('whatsapp.fonnte.url'), [
                'target' => $recipient,
                'message' => $message,
                'countryCode' => '0',
            ]);
        } catch (ConnectionException) {
            return ['status' => 'unknown', 'error' => 'Gateway tidak memberikan konfirmasi. Periksa riwayat Fonnte.'];
        }

        $payload = $response->json();
        if (is_array($payload) && (! array_key_exists('status', $payload)
                || ! array_key_exists('Status', $payload) || $payload['status'] === $payload['Status'])) {
            $status = $payload['status'] ?? $payload['Status'] ?? null;
            $ids = $payload['id'] ?? null;
            $id = is_array($ids) && count($ids) === 1 ? ($ids[0] ?? null) : null;
            if ($response->successful() && $status === true
                && ($payload['target'] ?? null) === [$recipient]
                && (is_string($id) || is_int($id)) && preg_match('/^\d{1,48}$/D', (string) $id)) {
                return ['status' => 'accepted', 'provider_id' => (string) $id];
            }

            $reason = $payload['reason'] ?? null;
            if (($response->successful() || $response->clientError()) && $status === false
                && empty($payload['id']) && is_string($reason) && trim($reason) !== '') {
                return $this->rejected($reason);
            }
        }

        return ['status' => 'unknown', 'error' => 'Respons gateway tidak dapat diverifikasi. Periksa riwayat Fonnte.'];
    }

    private function rejected(string $reason): array
    {
        $reason = strtolower($reason);
        if (preg_match('/\b(?:file|media|package|plan|url)\b/', $reason)) {
            return ['status' => 'failed', 'error' => 'Gateway menolak lampiran QR.', 'media_rejected' => true];
        }

        $message = match (true) {
            str_contains($reason, 'token') => 'Token Fonnte ditolak.',
            str_contains($reason, 'target') => 'Nomor tujuan ditolak.',
            str_contains($reason, 'device') => 'Perangkat WhatsApp belum terhubung.',
            str_contains($reason, 'quota') => 'Kuota Fonnte tidak mencukupi.',
            default => 'Gateway menolak pesan.',
        };

        return ['status' => 'failed', 'error' => $message];
    }
}
