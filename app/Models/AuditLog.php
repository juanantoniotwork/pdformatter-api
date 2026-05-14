<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_logs';

    protected $fillable = [
        'administrador_id',
        'empleado_id',
        'accion',
        'descripcion',
        'ip',
    ];

    public function administrador()
    {
        return $this->belongsTo(Administrador::class);
    }

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }
}
