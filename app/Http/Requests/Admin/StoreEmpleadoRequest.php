<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmpleadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre'   => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:empleados,email'],
            'password' => ['required', 'string', 'min:8'],
            'activo'   => ['sometimes', 'boolean'],
        ];
    }
}
