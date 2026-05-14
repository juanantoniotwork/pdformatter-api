<?php

namespace App\Http\Requests\Empleado;

use Illuminate\Foundation\Http\FormRequest;

class StorePedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ];
    }

    public function messages(): array
    {
        return [
            'pdf_file.required' => 'El fichero PDF es obligatorio.',
            'pdf_file.mimes'    => 'El fichero debe ser un PDF.',
            'pdf_file.max'      => 'El fichero no puede superar los 20 MB.',
        ];
    }
}
