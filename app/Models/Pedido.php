<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    use HasFactory;

    protected $table = 'pedidos';

    protected $fillable = [
        'empleado_id',
        'fichero_id',
        'nombre_cliente',
        'nombre_empresa',
        'fecha_pedido',
        'estado',
        'ia_raw_response',
        'ia_confianza',
        'confirmado_at',
    ];

    protected $casts = [
        'fecha_pedido'  => 'date',
        'ia_confianza'  => 'array',
        'confirmado_at' => 'datetime',
    ];

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function fichero()
    {
        return $this->belongsTo(Fichero::class);
    }

    public function productos()
    {
        return $this->hasMany(PedidoProducto::class);
    }
}
