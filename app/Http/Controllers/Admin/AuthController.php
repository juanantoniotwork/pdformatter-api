<?php

namespace App\Http\Controllers\Admin;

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

        $token = Auth::guard('admin')->attempt($credentials);

        if (!$token) {
            return $this->errorResponse('Credenciales incorrectas.', [], 401);
        }

        return $this->successResponse([
            'token' => $token,
            'user'  => Auth::guard('admin')->user(),
        ]);
    }

    public function logout(): JsonResponse
    {
        Auth::guard('admin')->logout();

        return $this->successResponse(['message' => 'Sesión cerrada correctamente.']);
    }

    public function me(): JsonResponse
    {
        return $this->successResponse(Auth::guard('admin')->user());
    }
}
