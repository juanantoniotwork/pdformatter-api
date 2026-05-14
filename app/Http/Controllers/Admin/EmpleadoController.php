<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\BaseController;
use App\Http\Requests\Admin\StoreEmpleadoRequest;
use App\Http\Requests\Admin\UpdateEmpleadoRequest;
use App\Http\Resources\EmpleadoResource;
use App\Models\Empleado;
use App\Services\EmpleadoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmpleadoController extends BaseController
{
    public function __construct(private readonly EmpleadoService $empleadoService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['page', 'per_page', 'buscar', 'activo']);

        if (array_key_exists('activo', $filters)) {
            $filters['activo'] = filter_var($filters['activo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        $paginator = $this->empleadoService->index($filters);

        return response()->json([
            'success' => true,
            'data'    => EmpleadoResource::collection($paginator->getCollection()),
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    public function show(Empleado $empleado): JsonResponse
    {
        $empleado = $this->empleadoService->show($empleado->id);

        return $this->successResponse(new EmpleadoResource($empleado));
    }

    public function store(StoreEmpleadoRequest $request): JsonResponse
    {
        $empleado = $this->empleadoService->store($request->validated());

        return $this->successResponse(new EmpleadoResource($empleado), 201);
    }

    public function update(UpdateEmpleadoRequest $request, Empleado $empleado): JsonResponse
    {
        $empleado = $this->empleadoService->update($empleado, $request->validated());

        return $this->successResponse(new EmpleadoResource($empleado));
    }

    public function destroy(Empleado $empleado): JsonResponse
    {
        $this->empleadoService->destroy($empleado);

        return $this->successResponse(['message' => 'Empleado eliminado correctamente.']);
    }

    public function toggleActivo(Empleado $empleado): JsonResponse
    {
        $empleado = $this->empleadoService->toggleActivo($empleado);

        return $this->successResponse(['activo' => $empleado->activo]);
    }
}
