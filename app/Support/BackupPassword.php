<?php

namespace App\Support;

use Closure;

class BackupPassword
{
    public static function rules(bool $required = true): array
    {
        return [
            'bail', $required ? 'required' : 'nullable', 'string', 'min:12', 'confirmed',
            function (string $attribute, string $value, Closure $fail): void {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('Kata sandi maksimal 72 byte dan harus berupa teks.');
                }
            },
        ];
    }
}
