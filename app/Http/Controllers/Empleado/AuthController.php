<?php

namespace App\Http\Controllers\Empleado;

use App\Http\Controllers\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends BaseController
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $token = Auth::guard('empleado')->attempt($credentials);

        if (!$token) {
            return $this->errorResponse('Credenciales incorrectas.', [], 401);
        }

        $empleado = Auth::guard('empleado')->user();

        if (!$empleado->activo) {
            Auth::guard('empleado')->logout();
            return $this->errorResponse('Cuenta desactivada. Contacta con un administrador.', [], 403);
        }

        return $this->successResponse([
            'token' => $token,
            'user'  => $empleado,
        ]);
    }

    public function logout(): JsonResponse
    {
        Auth::guard('empleado')->logout();

        return $this->successResponse(['message' => 'Sesión cerrada correctamente.']);
    }

    public function me(): JsonResponse
    {
        return $this->successResponse(Auth::guard('empleado')->user());
    }
}
