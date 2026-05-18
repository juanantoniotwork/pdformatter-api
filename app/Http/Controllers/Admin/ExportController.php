<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\BaseController;
use App\Models\ExportLog;
use App\Models\Pedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends BaseController
{
    public function pedidos(Request $request): JsonResponse|StreamedResponse
    {
        $request->validate([
            'desde'   => ['required', 'date_format:Y-m-d'],
            'hasta'   => ['required', 'date_format:Y-m-d'],
            'formato' => ['nullable', 'in:csv,json'],
            'estado'  => ['nullable', 'in:procesado,todos'],
        ]);

        $formato = $request->get('formato', 'json');
        $estado  = $request->get('estado', 'procesado');

        $pedidos = $this->buildQuery($request->desde, $request->hasta, $estado)
            ->with(['empleado', 'productos'])
            ->get();

        ExportLog::create([
            'administrador_id' => auth('admin')->id(),
            'num_pedidos'      => $pedidos->count(),
            'formato'          => $formato,
        ]);

        $payload = $pedidos->map(fn ($p) => $this->erpPayload($p))->values();

        if ($formato === 'csv') {
            return $this->csvResponse($payload->toArray(), "pedidos_{$request->desde}_{$request->hasta}.csv");
        }

        return $this->successResponse($payload);
    }

    public function preview(Request $request): JsonResponse
    {
        $request->validate([
            'desde'  => ['required', 'date_format:Y-m-d'],
            'hasta'  => ['required', 'date_format:Y-m-d'],
            'estado' => ['nullable', 'in:procesado,todos'],
        ]);

        $estado  = $request->get('estado', 'procesado');

        $pedidos = $this->buildQuery($request->desde, $request->hasta, $estado)
            ->with(['empleado', 'productos'])
            ->limit(3)
            ->get();

        return $this->successResponse(
            $pedidos->map(fn ($p) => $this->erpPayload($p))->values()
        );
    }

    public function historial(): JsonResponse
    {
        $logs = ExportLog::with('administrador')->latest()->get();

        return $this->successResponse(
            $logs->map(fn ($log) => [
                'id'          => $log->id,
                'num_pedidos' => $log->num_pedidos,
                'formato'     => $log->formato,
                'usuario'     => $log->administrador?->email,
                'fecha'       => $log->created_at->toIso8601String(),
            ])->values()
        );
    }

    private function buildQuery(string $desde, string $hasta, string $estado)
    {
        $query = Pedido::whereDate('created_at', '>=', $desde)
            ->whereDate('created_at', '<=', $hasta);

        if ($estado !== 'todos') {
            $query->where('estado', 'procesado');
        }

        return $query;
    }

    private function erpPayload(Pedido $pedido): array
    {
        return [
            'id'              => $pedido->id,
            'nombre_cliente'  => $pedido->nombre_cliente,
            'nombre_empresa'  => $pedido->nombre_empresa,
            'fecha_pedido'    => $pedido->fecha_pedido?->format('Y-m-d'),
            'procesado_por'   => $pedido->empleado?->email,
            'confirmado_at'   => $pedido->confirmado_at?->toIso8601String(),
            'productos'       => $pedido->productos->map(fn ($p) => [
                'nombre'          => $p->nombre,
                'cantidad'        => (float) $p->cantidad,
                'precio_unitario' => $p->precio_unitario !== null ? (float) $p->precio_unitario : null,
                'referencia'      => $p->referencia,
            ])->values()->toArray(),
        ];
    }

    private function csvResponse(array $pedidos, string $filename): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $columns = [
            'id', 'nombre_cliente', 'nombre_empresa', 'fecha_pedido',
            'procesado_por', 'confirmado_at',
            'producto_nombre', 'producto_cantidad', 'producto_precio_unitario', 'producto_referencia',
        ];

        $stream = fopen('php://output', 'w');

        return response()->stream(function () use ($pedidos, $columns, $stream) {
            // UTF-8 BOM for Excel compatibility
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, $columns);

            foreach ($pedidos as $pedido) {
                $base = [
                    $pedido['id'],
                    $pedido['nombre_cliente'],
                    $pedido['nombre_empresa'],
                    $pedido['fecha_pedido'],
                    $pedido['procesado_por'],
                    $pedido['confirmado_at'],
                ];

                if (empty($pedido['productos'])) {
                    fputcsv($stream, array_merge($base, ['', '', '', '']));
                    continue;
                }

                foreach ($pedido['productos'] as $producto) {
                    fputcsv($stream, array_merge($base, [
                        $producto['nombre'],
                        $producto['cantidad'],
                        $producto['precio_unitario'],
                        $producto['referencia'],
                    ]));
                }
            }

            fclose($stream);
        }, 200, $headers);
    }
}
