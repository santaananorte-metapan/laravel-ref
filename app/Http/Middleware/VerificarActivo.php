<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Cierra la sesión de un usuario que fue desactivado mientras estaba conectado. */
class VerificarActivo
{
    public function handle(Request $request, Closure $next)
    {
        $usuario = Auth::guard('admin')->user();

        if ($usuario && ! $usuario->activo) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login.admin')
                ->withErrors(['usuario' => 'Su cuenta está desactivada.']);
        }

        return $next($request);
    }
}
