<?php

namespace App\Http\Controllers\Empleado;

use App\Http\Controllers\BaseController;
use App\Http\Requests\Empleado\ConfirmarPedidoRequest;
use App\Http\Requests\Empleado\StorePedidoRequest;
use App\Models\AuditLog;
use App\Models\Pedido;
use App\Services\IaExtractionService;
use App\Traits\HasFicheros;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PedidoController extends BaseController
{
    use HasFicheros;

    public function index(Request $request): JsonResponse
    {
        $empleado = auth('empleado')->user();

        $query = Pedido::where('empleado_id', $empleado->id)
            ->withCount('productos');

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('desde')) {
            $query->whereDate('created_at', '>=', $request->desde);
        }

        if ($request->filled('hasta')) {
            $query->whereDate('created_at', '<=', $request->hasta);
        }

        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('nombre_cliente', 'like', "%{$buscar}%")
                  ->orWhere('nombre_empresa', 'like', "%{$buscar}%");
            });
        }

        $perPage   = (int) $request->get('per_page', 15);
        $paginator = $query->latest()->paginate($perPage);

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

    public function stats(): JsonResponse
    {
        $empleado = auth('empleado')->user();

        $base = Pedido::where('empleado_id', $empleado->id);

        return $this->successResponse([
            'hoy'                    => (clone $base)
                ->whereDate('created_at', today())
                ->count(),
            'semana'                 => (clone $base)
                ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
                ->count(),
            'pendientes_confirmacion' => (clone $base)
                ->where('estado', 'procesado')
                ->whereNull('confirmado_at')
                ->count(),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $empleado = auth('empleado')->user();

        $pedido = Pedido::where('id', $id)
            ->where('empleado_id', $empleado->id)
            ->with(['fichero', 'productos'])
            ->firstOrFail();

        return $this->successResponse([
            'id'             => $pedido->id,
            'estado'         => $pedido->estado,
            'fichero'        => $pedido->fichero ? [
                'id'  => $pedido->fichero->id,
                'url' => "/v1/ficheros/{$pedido->fichero->id}/ver",
            ] : null,
            'nombre_cliente' => $pedido->nombre_cliente,
            'nombre_empresa' => $pedido->nombre_empresa,
            'fecha_pedido'   => $pedido->fecha_pedido?->format('Y-m-d'),
            'ia_confianza'   => $pedido->ia_confianza,
            'confirmado_at'  => $pedido->confirmado_at?->toIso8601String(),
            'created_at'     => $pedido->created_at->toIso8601String(),
            'productos'      => $pedido->productos->map(fn ($p) => [
                'id'              => $p->id,
                'nombre'          => $p->nombre,
                'cantidad'        => $p->cantidad,
                'precio_unitario' => $p->precio_unitario,
                'referencia'      => $p->referencia,
            ])->values()->toArray(),
        ]);
    }

    public function store(StorePedidoRequest $request): JsonResponse
    {
        $empleado = auth('empleado')->user();
        $fichero  = $this->storePdf($request->file('pdf_file'));

        $pedido = Pedido::create([
            'empleado_id' => $empleado->id,
            'fichero_id'  => $fichero->id,
            'estado'      => 'pendiente',
        ]);

        try {
            app(IaExtractionService::class)->process($pedido);
            $pedido->refresh()->load('productos');
        } catch (\Throwable) {
            return $this->successResponse([
                'id'             => $pedido->id,
                'estado'         => 'error',
                'fichero'        => ['id' => $fichero->id, 'url' => "/v1/ficheros/{$fichero->id}/ver"],
                'nombre_cliente' => null,
                'nombre_empresa' => null,
                'fecha_pedido'   => null,
                'ia_confianza'   => null,
                'productos'      => [],
            ], 201);
        }

        return $this->successResponse([
            'id'             => $pedido->id,
            'estado'         => $pedido->estado,
            'fichero'        => ['id' => $fichero->id, 'url' => "/v1/ficheros/{$fichero->id}/ver"],
            'nombre_cliente' => $pedido->nombre_cliente,
            'nombre_empresa' => $pedido->nombre_empresa,
            'fecha_pedido'   => $pedido->fecha_pedido?->format('Y-m-d'),
            'ia_confianza'   => $pedido->ia_confianza,
            'productos'      => $pedido->productos->map(fn ($p) => [
                'id'              => $p->id,
                'nombre'          => $p->nombre,
                'cantidad'        => $p->cantidad,
                'precio_unitario' => $p->precio_unitario,
                'referencia'      => $p->referencia,
            ])->values()->toArray(),
        ], 201);
    }

    public function estado(int $id): JsonResponse
    {
        $empleado = auth('empleado')->user();

        $pedido = Pedido::where('id', $id)
            ->where('empleado_id', $empleado->id)
            ->firstOrFail();

        return $this->successResponse(['estado' => $pedido->estado]);
    }

    public function confirmar(ConfirmarPedidoRequest $request, int $id): JsonResponse
    {
        $empleado = auth('empleado')->user();

        $pedido = Pedido::where('id', $id)
            ->where('empleado_id', $empleado->id)
            ->firstOrFail();

        if ($pedido->estado !== 'procesado') {
            return $this->errorResponse(
                'Solo se pueden confirmar pedidos en estado procesado.',
                [],
                422
            );
        }

        DB::transaction(function () use ($pedido, $request) {
            $pedido->update([
                'nombre_cliente' => $request->nombre_cliente,
                'nombre_empresa' => $request->nombre_empresa,
                'fecha_pedido'   => $request->fecha_pedido,
                'confirmado_at'  => now(),
            ]);

            $pedido->productos()->delete();

            foreach ($request->productos as $producto) {
                $pedido->productos()->create([
                    'nombre'          => $producto['nombre'],
                    'cantidad'        => $producto['cantidad'],
                    'precio_unitario' => $producto['precio_unitario'] ?? null,
                    'referencia'      => $producto['referencia'] ?? null,
                ]);
            }
        });

        AuditLog::create([
            'empleado_id' => $empleado->id,
            'accion'      => 'pedido.confirmado',
            'descripcion' => "Confirmó pedido #{$pedido->id}",
            'ip'          => $request->ip(),
        ]);

        $pedido->refresh()->load('fichero', 'productos');

        return $this->successResponse([
            'id'             => $pedido->id,
            'estado'         => $pedido->estado,
            'fichero'        => [
                'id'  => $pedido->fichero->id,
                'url' => "/v1/ficheros/{$pedido->fichero->id}/ver",
            ],
            'nombre_cliente' => $pedido->nombre_cliente,
            'nombre_empresa' => $pedido->nombre_empresa,
            'fecha_pedido'   => $pedido->fecha_pedido?->format('Y-m-d'),
            'ia_confianza'   => $pedido->ia_confianza,
            'confirmado_at'  => $pedido->confirmado_at?->toIso8601String(),
            'productos'      => $pedido->productos->map(fn ($p) => [
                'id'              => $p->id,
                'nombre'          => $p->nombre,
                'cantidad'        => $p->cantidad,
                'precio_unitario' => $p->precio_unitario,
                'referencia'      => $p->referencia,
            ])->values()->toArray(),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $empleado = auth('empleado')->user();

        $pedido = Pedido::where('id', $id)
            ->where('empleado_id', $empleado->id)
            ->firstOrFail();

        if ($pedido->estado !== 'pendiente') {
            return $this->errorResponse(
                'Solo se pueden eliminar pedidos en estado pendiente.',
                [],
                422
            );
        }

        $fichero = $pedido->fichero;

        DB::transaction(function () use ($pedido, $fichero) {
            $pedido->delete();

            if ($fichero) {
                Storage::disk('local')->delete($fichero->ruta);
                $fichero->delete();
            }
        });

        AuditLog::create([
            'empleado_id' => $empleado->id,
            'accion'      => 'pedido.descartado',
            'descripcion' => "Descartó pedido #{$id}",
            'ip'          => $request->ip(),
        ]);

        return $this->successResponse(null);
    }
}
