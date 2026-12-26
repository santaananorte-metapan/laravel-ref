<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const VER = ['ver.nacimientos', 'ver.matrimonios', 'ver.defunciones', 'ver.divorcios', 'ver.otras'];

    public function index()
    {
        // El panel es para quien consulta partidas; el admin va directo a roles y permisos.
        $usuario = Auth::user();
        if (! $usuario->canAny(self::VER)) {
            return redirect()->route(match (true) {
                $usuario->can('gestionar.roles')    => 'rol.index',
                $usuario->can('gestionar.usuarios') => 'usuario.index',
                default                             => 'perfil.edit',
            });
        }

        $totales = [
            'nacimientos' => DB::table('partida de nacimiento')->count(),
            'matrimonios' => DB::table('partida de matrimonio')->count(),
            'defunciones' => DB::table('partida de defuncion')->count(),
            'divorcios'   => DB::table('partida de divorcio')->count(),
        ];

        return view('admin.dashboard', compact('totales'));
    }
}
