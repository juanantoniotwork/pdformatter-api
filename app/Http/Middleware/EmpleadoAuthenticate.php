<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;

class EmpleadoAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $user = auth('empleado')->userOrFail();

            if (!($user instanceof \App\Models\Empleado)) {
                return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
            }

            if (!$user->activo) {
                return response()->json(['success' => false, 'message' => 'Cuenta desactivada.'], 403);
            }
        } catch (TokenExpiredException) {
            return response()->json(['success' => false, 'message' => 'Token expirado.'], 401);
        } catch (JWTException) {
            return response()->json(['success' => false, 'message' => 'Token inválido o ausente.'], 401);
        }

        return $next($request);
    }
}
