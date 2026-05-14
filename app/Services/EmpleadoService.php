<?php

namespace App\Services;

use App\Models\Empleado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class EmpleadoService
{
    private function baseQuery(): Builder
    {
        return Empleado::withCount([
            'pedidos as pedidos_procesados' => fn($q) => $q->where('estado', 'procesado'),
        ]);
    }

    public function index(array $filters): LengthAwarePaginator
    {
        $query = $this->baseQuery();

        if (!empty($filters['buscar'])) {
            $buscar = $filters['buscar'];
            $query->where(fn($q) => $q
                ->where('nombre', 'LIKE', "%{$buscar}%")
                ->orWhere('email', 'LIKE', "%{$buscar}%")
            );
        }

        if (isset($filters['activo'])) {
            $query->where('activo', $filters['activo']);
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        return $query->paginate($perPage);
    }

    public function show(int $id): Empleado
    {
        return $this->baseQuery()
            ->with(['pedidos' => fn($q) => $q->latest()->limit(5)])
            ->findOrFail($id);
    }

    public function store(array $data): Empleado
    {
        return Empleado::create([
            'nombre'   => $data['nombre'],
            'email'    => $data['email'],
            'password' => $data['password'],
            'activo'   => $data['activo'] ?? true,
        ]);
    }

    public function update(Empleado $empleado, array $data): Empleado
    {
        $fields = array_intersect_key($data, array_flip(['nombre', 'email', 'activo']));

        if (!empty($data['password'])) {
            $fields['password'] = $data['password'];
        }

        $empleado->update($fields);

        return $empleado->fresh();
    }

    public function destroy(Empleado $empleado): void
    {
        $empleado->delete();
    }

    public function toggleActivo(Empleado $empleado): Empleado
    {
        $empleado->update(['activo' => !$empleado->activo]);

        return $empleado->fresh();
    }
}
