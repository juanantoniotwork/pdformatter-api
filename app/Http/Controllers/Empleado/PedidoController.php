<?php

namespace App\Http\Controllers\Empleado;

use App\Http\Controllers\BaseController;
use App\Http\Requests\Empleado\StorePedidoRequest;
use App\Models\Pedido;
use App\Traits\HasFicheros;
use Illuminate\Http\JsonResponse;

class PedidoController extends BaseController
{
    use HasFicheros;

    public function store(StorePedidoRequest $request): JsonResponse
    {
        $empleado = auth('empleado')->user();
        $fichero  = $this->storePdf($request->file('pdf_file'));

        $pedido = Pedido::create([
            'empleado_id' => $empleado->id,
            'fichero_id'  => $fichero->id,
            'estado'      => 'pendiente',
        ]);

        return $this->successResponse([
            'id'             => $pedido->id,
            'estado'         => $pedido->estado,
            'fichero'        => [
                'id'  => $fichero->id,
                'url' => "/v1/ficheros/{$fichero->id}/ver",
            ],
            'nombre_cliente'  => null,
            'nombre_empresa'  => null,
            'fecha_pedido'    => null,
            'productos'       => [],
        ], 201);
    }
}
