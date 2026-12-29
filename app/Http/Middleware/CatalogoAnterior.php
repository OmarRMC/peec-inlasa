<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Las pantallas anteriores de programas, áreas, paquetes y ensayos están apagadas.
 * Se encienden con ?catalogo_anterior=1 en cualquier URL y se apagan con ?catalogo_anterior=0.
 * La elección se guarda en la sesión para no perderla al navegar o guardar.
 */
class CatalogoAnterior
{
    public const PARAMETRO = 'catalogo_anterior';
    public const SESION = self::PARAMETRO;

    public function handle(Request $request, Closure $next, ?string $modo = null)
    {
        if ($request->query->has(self::PARAMETRO)) {
            $request->session()->put(self::SESION, $request->boolean(self::PARAMETRO));
        }

        if ($modo === 'exigir' && !$request->session()->get(self::SESION)) {
            return redirect()->route('catalogo.index');
        }

        return $next($request);
    }
}
