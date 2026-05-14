<?php

namespace App\Http\Controllers;

use App\Models\Fichero;
use App\Models\Pedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FicheroController extends BaseController
{
    public function descargar(int $id): BinaryFileResponse|JsonResponse
    {
        $fichero = Fichero::findOrFail($id);

        if ($error = $this->checkAcceso($fichero)) {
            return $error;
        }

        $path = Storage::disk('local')->path($fichero->ruta);

        return response()->download($path, $fichero->nombre_original, [
            'Content-Type' => $fichero->mime_type,
        ]);
    }

    public function ver(int $id): BinaryFileResponse|JsonResponse
    {
        $fichero = Fichero::findOrFail($id);

        if ($error = $this->checkAcceso($fichero)) {
            return $error;
        }

        $path = Storage::disk('local')->path($fichero->ruta);

        return response()->file($path, [
            'Content-Type' => $fichero->mime_type,
        ]);
    }

    private function checkAcceso(Fichero $fichero): ?JsonResponse
    {
        // Los administradores acceden a cualquier fichero
        if (auth('admin')->check()) {
            return null;
        }

        // El empleado solo puede acceder a ficheros de sus propios pedidos
        $empleado = auth('empleado')->user();
        $owned = Pedido::where('empleado_id', $empleado->id)
            ->where('fichero_id', $fichero->id)
            ->exists();

        if (!$owned) {
            return $this->errorResponse('No autorizado para acceder a este fichero.', [], 403);
        }

        return null;
    }
}
