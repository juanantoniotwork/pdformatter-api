<?php

namespace App\Http\Middleware;

use App\Models\Administrador;
use App\Models\Empleado;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;

class AuthAnyGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        // Intenta autenticar como administrador
        try {
            $user = auth('admin')->userOrFail();
            if ($user instanceof Administrador) {
                return $next($request);
            }
        } catch (TokenExpiredException) {
            return response()->json(['success' => false, 'message' => 'Token expirado.'], 401);
        } catch (JWTException) {
            // No era un token de admin, prueba con empleado
        }

        // Intenta autenticar como empleado
        try {
            $user = auth('empleado')->userOrFail();
            if ($user instanceof Empleado) {
                if (!$user->activo) {
                    return response()->json(['success' => false, 'message' => 'Cuenta desactivada.'], 403);
                }
                return $next($request);
            }
        } catch (TokenExpiredException) {
            return response()->json(['success' => false, 'message' => 'Token expirado.'], 401);
        } catch (JWTException) {
            // Ningún guard pudo autenticar
        }

        return response()->json(['success' => false, 'message' => 'Token inválido o ausente.'], 401);
    }
}
