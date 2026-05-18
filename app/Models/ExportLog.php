<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExportLog extends Model
{
    use HasFactory;

    protected $table = 'export_logs';

    const UPDATED_AT = null;

    protected $fillable = [
        'administrador_id',
        'num_pedidos',
        'formato',
    ];

    public function administrador()
    {
        return $this->belongsTo(Administrador::class);
    }
}
