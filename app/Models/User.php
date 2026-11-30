<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'company_name',
        'phone',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return strtoupper($this->role) === 'ADMIN';
    }

    public function isOperator(): bool
    {
        return strtoupper($this->role) === 'OPERATOR';
    }

    public function isCustomer(): bool
    {
        return strtoupper($this->role) === 'CUSTOMER';
    }

    public function canManageShipments(): bool
    {
        return in_array(strtoupper($this->role), ['ADMIN', 'OPERATOR']);
    }

    public function canManageUsers(): bool
    {
        return $this->isAdmin();
    }

    public function shipments()
    {
        return $this->hasMany(Shipment::class, 'customer_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class)->orderBy('created_at', 'desc');
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }
}
