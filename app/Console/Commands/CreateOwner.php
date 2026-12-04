<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\BackupPassword;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateOwner extends Command
{
    protected $signature = 'cucigo:create-owner';

    protected $description = 'Buat akun pertama Pemilik Usaha';

    public function handle(): int
    {
        if (User::where('role', User::ROLE_OWNER)->exists()) {
            $this->error('Akun pemilik sudah tersedia.');

            return self::FAILURE;
        }

        $validator = Validator::make([
            'name' => trim((string) $this->ask('Nama pemilik')),
            'email' => Str::lower(trim((string) $this->ask('Email pemilik'))),
            'password' => $this->secret('Kata sandi (minimal 12 karakter)', false),
            'password_confirmation' => $this->secret('Ulangi kata sandi', false),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => BackupPassword::rules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        try {
            $created = Cache::lock('cucigo:first-owner', 30)->get(function () use ($validator): bool {
                if (User::where('role', User::ROLE_OWNER)->exists()) {
                    return false;
                }

                User::create($validator->validated() + ['role' => User::ROLE_OWNER, 'is_active' => true]);

                return true;
            });
        } catch (UniqueConstraintViolationException) {
            $created = false;
        }

        if (! $created) {
            $this->error('Akun pemilik sudah tersedia atau email telah digunakan.');

            return self::FAILURE;
        }

        $this->info('Akun pemilik berhasil dibuat.');

        return self::SUCCESS;
    }
}
