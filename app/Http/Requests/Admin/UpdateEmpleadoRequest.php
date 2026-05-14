<?php

namespace App\Http\Requests\Admin;

use App\Models\Empleado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmpleadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $empleado = $this->route('empleado');
        $id = $empleado instanceof Empleado ? $empleado->id : (int) $empleado;

        return [
            'nombre'   => ['sometimes', 'string', 'max:255'],
            'email'    => ['sometimes', 'email', Rule::unique('empleados', 'email')->ignore($id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:8'],
            'activo'   => ['sometimes', 'boolean'],
        ];
    }
}
