<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\BaseController;
use App\Models\Empleado;
use App\Models\Pedido;
use Illuminate\Http\JsonResponse;

class StatsController extends BaseController
{
    public function index(): JsonResponse
    {
        return $this->successResponse([
            'empleados_activos'      => Empleado::where('activo', true)->count(),
            'pedidos_procesados_mes' => Pedido::where('estado', 'procesado')
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count(),
            'pedidos_con_error'      => Pedido::where('estado', 'error')
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count(),
        ]);
    }
}
