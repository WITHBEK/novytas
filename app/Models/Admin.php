<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    use HasFactory;

    protected $fillable = ['name', 'username', 'password', 'is_active', 'last_login_at'];

    protected $hidden = ['password'];

    public const ROLE_ADMIN = 'admin';

    public const ROLE_COURIER = 'courier';

    public function isCourier(): bool
    {
        return $this->role === self::ROLE_COURIER;
    }

    /** Where this staff member lands after signing in. */
    public function homeRoute(): string
    {
        return $this->isCourier() ? 'admin.deliveries.index' : 'admin.dashboard';
    }

    /** Orders this courier has taken. */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Order::class, 'courier_id');
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'last_login_at' => 'datetime'];
    }
}
