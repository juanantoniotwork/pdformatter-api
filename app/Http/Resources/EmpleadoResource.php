<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmpleadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'nombre'             => $this->nombre,
            'email'              => $this->email,
            'activo'             => $this->activo,
            'pedidos_procesados' => $this->pedidos_procesados ?? 0,
            'ultimo_acceso'      => null,
            'created_at'         => $this->created_at,
            'pedidos'            => $this->whenLoaded('pedidos'),
        ];
    }
}
