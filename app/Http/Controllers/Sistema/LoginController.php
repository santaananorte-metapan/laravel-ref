<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    /** Intentos fallidos permitidos por usuario e IP antes de bloquear un minuto. */
    private const MAX_INTENTOS = 5;

    /** Muestra el formulario de inicio de sesión. */
    public function vistaLoginForm()
    {
        return view('auth.login');
    }

    /** Procesa el inicio de sesión (por usuario, no email). */
    public function login(Request $request)
    {
        $credenciales = $request->validate([
            'usuario'  => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [], [
            'usuario'  => 'usuario',
            'password' => 'contraseña',
        ]);

        $clave = 'login:' . sha1(Str::lower(trim($credenciales['usuario'])) . '|' . $request->ip());
        if (RateLimiter::tooManyAttempts($clave, self::MAX_INTENTOS)) {
            return back()
                ->withInput($request->only('usuario', 'remember'))
                ->withErrors(['usuario' => 'Demasiados intentos. Espere ' . RateLimiter::availableIn($clave) . ' segundos.']);
        }

        $credenciales['activo'] = 1; // un usuario desactivado no puede entrar

        if (Auth::guard('admin')->attempt($credenciales, $request->boolean('remember'))) {
            RateLimiter::clear($clave);
            $request->session()->regenerate();
            return redirect()->intended(route('admin.panel'));
        }

        RateLimiter::hit($clave, 60);

        return back()
            ->withInput($request->only('usuario', 'remember'))
            ->withErrors(['usuario' => 'Usuario o contraseña incorrectos, o la cuenta está desactivada.']);
    }

    /** Cierra la sesión. */
    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login.admin');
    }
}
