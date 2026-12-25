<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RegistrarVisita
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->routeIs('loja.inicio', 'loja.catalogo', 'loja.produto')
            || ! $request->isMethod('GET') || ! $response->isOk()
            || $request->prefetch() || $request->user()?->hasRole('administrador')) {
            return $response;
        }

        try {
            DB::table('visitas_loja')->upsert([
                'dia' => today()->toDateString(),
                'pagina' => $request->route()->getName(),
                'slug' => $request->route('slug', ''),
                'visualizacoes' => 1,
            ], ['dia', 'pagina', 'slug'], [
                'visualizacoes' => DB::raw('visitas_loja.visualizacoes + 1'),
            ]);
        } catch (QueryException $exception) {
            report($exception);
        }

        return $response;
    }
}
