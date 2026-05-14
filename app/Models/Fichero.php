<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fichero extends Model
{
    use HasFactory;

    protected $table = 'ficheros';

    protected $fillable = [
        'nombre_original',
        'ruta',
        'mime_type',
        'tamanyo',
    ];

    public function pedidos()
    {
        return $this->hasMany(Pedido::class);
    }
}
