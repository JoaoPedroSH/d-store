<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GarantirAdministrador
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->hasRole('administrador')) {
            abort(403, 'Acesso restrito à administração da loja.');
        }

        return $next($request);
    }
}
