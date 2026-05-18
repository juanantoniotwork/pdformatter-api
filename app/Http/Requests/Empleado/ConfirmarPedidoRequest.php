<?php

namespace App\Http\Requests\Empleado;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmarPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre_cliente'            => ['required', 'string', 'max:255'],
            'nombre_empresa'            => ['required', 'string', 'max:255'],
            'fecha_pedido'              => ['required', 'date_format:Y-m-d'],
            'productos'                 => ['required', 'array', 'min:1'],
            'productos.*.nombre'        => ['required', 'string'],
            'productos.*.cantidad'      => ['required', 'numeric', 'min:0'],
            'productos.*.precio_unitario' => ['nullable', 'numeric', 'min:0'],
            'productos.*.referencia'    => ['nullable', 'string', 'max:100'],
        ];
    }
}
