<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (!$request->user()) {
            return response()->json(['error' => 'No estás autenticado'], 401);
        }

        //Comprobamos si su rol coincide con el que requiere la ruta
        if ($request->user()->rol !== $role) {
            return response()->json(['error' => 'Acceso denegado. No tienes permisos de ' . $role], 403);
        }

        return $next($request);
    }
}
