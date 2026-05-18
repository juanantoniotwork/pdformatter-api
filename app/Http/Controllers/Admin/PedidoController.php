<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\BaseController;
use App\Models\Empleado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PedidoController extends BaseController
{
    public function index(Request $request, Empleado $empleado): JsonResponse
    {
        $query = $empleado->pedidos()->withCount('productos');

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('desde')) {
            $query->whereDate('created_at', '>=', $request->desde);
        }

        if ($request->filled('hasta')) {
            $query->whereDate('created_at', '<=', $request->hasta);
        }

        $perPage    = (int) $request->get('per_page', 15);
        $paginator  = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => $paginator->getCollection()->map(fn ($p) => [
                'id'             => $p->id,
                'estado'         => $p->estado,
                'nombre_cliente' => $p->nombre_cliente,
                'nombre_empresa' => $p->nombre_empresa,
                'fecha_pedido'   => $p->fecha_pedido?->format('Y-m-d'),
                'confirmado_at'  => $p->confirmado_at?->toIso8601String(),
                'num_productos'  => $p->productos_count,
                'created_at'     => $p->created_at->toIso8601String(),
            ])->values(),
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    public function auditoria(Request $request, Empleado $empleado): JsonResponse
    {
        $perPage   = (int) $request->get('per_page', 15);
        $paginator = $empleado->auditLogs()->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => $paginator->getCollection()->map(fn ($log) => [
                'id'          => $log->id,
                'accion'      => $log->accion,
                'descripcion' => $log->descripcion,
                'ip'          => $log->ip,
                'created_at'  => $log->created_at->toIso8601String(),
            ])->values(),
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }
}
