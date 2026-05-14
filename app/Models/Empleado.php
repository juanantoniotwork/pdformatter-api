<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Empleado extends Authenticatable implements JWTSubject
{
    use HasFactory;

    protected $table = 'empleados';

    protected $fillable = ['nombre', 'email', 'password', 'activo'];

    protected $hidden = ['password'];

    protected $casts = [
        'password' => 'hashed',
        'activo' => 'boolean',
    ];

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return ['guard' => 'empleado'];
    }

    public function pedidos()
    {
        return $this->hasMany(Pedido::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }
}
