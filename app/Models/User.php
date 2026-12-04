<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_OWNER = 'owner';

    protected $fillable = ['name', 'email', 'password', 'google_id', 'role', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token', 'google_id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_login_at' => 'immutable_datetime',
            'password' => 'hashed',
        ];
    }

    public function dashboardRoute(): string
    {
        return $this->role === self::ROLE_OWNER ? 'owner.dashboard' : 'admin.dashboard';
    }
}
