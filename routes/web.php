<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Sistema\LoginController;
use App\Http\Controllers\Sistema\CertificacionController;
use App\Http\Controllers\Sistema\DashboardController;
use App\Http\Controllers\Sistema\NacimientoController;
use App\Http\Controllers\Sistema\MatrimonioController;
use App\Http\Controllers\Sistema\DefuncionController;
use App\Http\Controllers\Sistema\DivorcioController;
use App\Http\Controllers\Sistema\UsuarioController;
use App\Http\Controllers\Sistema\RolController;
use App\Http\Controllers\Sistema\PartidaMenorController;
use App\Http\Controllers\Sistema\PerfilController;
use App\Http\Controllers\Sistema\BuscadorController;

Route::middleware('guest')->group(function () {
    Route::get('/', [LoginController::class, 'vistaLoginForm'])->name('login.admin');
    Route::post('/login', [LoginController::class, 'login'])->name('login');
});

// Quien abra /login directamente va al formulario
Route::get('/login', fn () => redirect()->route('login.admin'));

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// Panel / dashboard (requiere sesión)
Route::middleware(['auth', 'activo'])->group(function () {
    Route::get('/panel', [DashboardController::class, 'index'])->name('admin.panel');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Perfil propio (cualquier usuario autenticado, sin permiso especial)
    Route::get('/perfil', [PerfilController::class, 'edit'])->name('perfil.edit');
    Route::post('/perfil', [PerfilController::class, 'update'])->name('perfil.update');

    // Buscador general (cada tipo se filtra además por su permiso)
    Route::get('/buscador', [BuscadorController::class, 'index'])->name('buscador')
        ->middleware('permission:ver.nacimientos|ver.matrimonios|ver.defunciones|ver.divorcios|ver.otras,admin');

    // Partidas de nacimiento
    Route::middleware('permission:ver.nacimientos,admin')->group(function () {
        Route::get('/partidas/nacimiento', [NacimientoController::class, 'index'])->name('nacimiento.index');
        Route::get('/partidas/nacimiento/tabla', [NacimientoController::class, 'tabla'])->name('nacimiento.tabla');
        Route::get('/partidas/nacimiento/excel', [NacimientoController::class, 'excel'])->name('nacimiento.excel');
        Route::get('/partidas/nacimiento/{id}', [NacimientoController::class, 'show'])->whereNumber('id')->name('nacimiento.show');
        Route::get('/partidas/nacimiento/{id}/pdf', [NacimientoController::class, 'pdf'])->whereNumber('id')->name('nacimiento.pdf');
        Route::get('/partidas/nacimiento/{id}/certificar', [CertificacionController::class, 'formulario'])->whereNumber('id')->defaults('tipo', 'nacimiento')->name('nacimiento.certificar');
        Route::post('/partidas/nacimiento/{id}/certificacion', [CertificacionController::class, 'pdf'])->whereNumber('id')->defaults('tipo', 'nacimiento')->name('nacimiento.certificacion');
    });

    // Partidas de matrimonio
    Route::middleware('permission:ver.matrimonios,admin')->group(function () {
        Route::get('/partidas/matrimonio', [MatrimonioController::class, 'index'])->name('matrimonio.index');
        Route::get('/partidas/matrimonio/tabla', [MatrimonioController::class, 'tabla'])->name('matrimonio.tabla');
        Route::get('/partidas/matrimonio/excel', [MatrimonioController::class, 'excel'])->name('matrimonio.excel');
        Route::get('/partidas/matrimonio/{id}', [MatrimonioController::class, 'show'])->whereNumber('id')->name('matrimonio.show');
        Route::get('/partidas/matrimonio/{id}/pdf', [MatrimonioController::class, 'pdf'])->whereNumber('id')->name('matrimonio.pdf');
        Route::get('/partidas/matrimonio/{id}/certificar', [CertificacionController::class, 'formulario'])->whereNumber('id')->defaults('tipo', 'matrimonio')->name('matrimonio.certificar');
        Route::post('/partidas/matrimonio/{id}/certificacion', [CertificacionController::class, 'pdf'])->whereNumber('id')->defaults('tipo', 'matrimonio')->name('matrimonio.certificacion');
    });

    // Partidas de defunción
    Route::middleware('permission:ver.defunciones,admin')->group(function () {
        Route::get('/partidas/defuncion', [DefuncionController::class, 'index'])->name('defuncion.index');
        Route::get('/partidas/defuncion/tabla', [DefuncionController::class, 'tabla'])->name('defuncion.tabla');
        Route::get('/partidas/defuncion/excel', [DefuncionController::class, 'excel'])->name('defuncion.excel');
        Route::get('/partidas/defuncion/{id}', [DefuncionController::class, 'show'])->whereNumber('id')->name('defuncion.show');
        Route::get('/partidas/defuncion/{id}/pdf', [DefuncionController::class, 'pdf'])->whereNumber('id')->name('defuncion.pdf');
        Route::get('/partidas/defuncion/{id}/certificar', [CertificacionController::class, 'formulario'])->whereNumber('id')->defaults('tipo', 'defuncion')->name('defuncion.certificar');
        Route::post('/partidas/defuncion/{id}/certificacion', [CertificacionController::class, 'pdf'])->whereNumber('id')->defaults('tipo', 'defuncion')->name('defuncion.certificacion');
    });

    // Partidas de divorcio
    Route::middleware('permission:ver.divorcios,admin')->group(function () {
        Route::get('/partidas/divorcio', [DivorcioController::class, 'index'])->name('divorcio.index');
        Route::get('/partidas/divorcio/tabla', [DivorcioController::class, 'tabla'])->name('divorcio.tabla');
        Route::get('/partidas/divorcio/excel', [DivorcioController::class, 'excel'])->name('divorcio.excel');
        Route::get('/partidas/divorcio/{id}', [DivorcioController::class, 'show'])->whereNumber('id')->name('divorcio.show');
        Route::get('/partidas/divorcio/{id}/pdf', [DivorcioController::class, 'pdf'])->whereNumber('id')->name('divorcio.pdf');
        Route::get('/partidas/divorcio/{id}/certificar', [CertificacionController::class, 'formulario'])->whereNumber('id')->defaults('tipo', 'divorcio')->name('divorcio.certificar');
        Route::post('/partidas/divorcio/{id}/certificacion', [CertificacionController::class, 'pdf'])->whereNumber('id')->defaults('tipo', 'divorcio')->name('divorcio.certificacion');
    });

    // Partidas menores (juicio, reposición, unión no matrimonial, modificación, adopción)
    $tiposMenores = implode('|', array_keys(PartidaMenorController::tipos()));
    Route::middleware('permission:ver.otras,admin')->group(function () use ($tiposMenores) {
        Route::get('/partidas/otras/{tipo}', [PartidaMenorController::class, 'index'])->where('tipo', $tiposMenores)->name('menor.index');
        Route::get('/partidas/otras/{tipo}/tabla', [PartidaMenorController::class, 'tabla'])->where('tipo', $tiposMenores)->name('menor.tabla');
        Route::get('/partidas/otras/{tipo}/excel', [PartidaMenorController::class, 'excel'])->where('tipo', $tiposMenores)->name('menor.excel');
        Route::get('/partidas/otras/{tipo}/{id}', [PartidaMenorController::class, 'show'])->where('tipo', $tiposMenores)->whereNumber('id')->name('menor.show');
        Route::get('/partidas/otras/{tipo}/{id}/pdf', [PartidaMenorController::class, 'pdf'])->where('tipo', $tiposMenores)->whereNumber('id')->name('menor.pdf');
    });

    // Usuarios (administradores)
    Route::middleware('permission:gestionar.usuarios,admin')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuario.index');
        Route::get('/usuarios/tabla', [UsuarioController::class, 'tabla'])->name('usuario.tabla');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuario.store');
        Route::post('/usuarios/info', [UsuarioController::class, 'info'])->name('usuario.info');
        Route::post('/usuarios/actualizar', [UsuarioController::class, 'update'])->name('usuario.update');
        Route::post('/usuarios/borrar', [UsuarioController::class, 'destroy'])->name('usuario.destroy');
    });

    // Roles y permisos
    Route::middleware('permission:gestionar.roles,admin')->group(function () {
        Route::get('/roles', [RolController::class, 'index'])->name('rol.index');
        Route::get('/roles/tabla', [RolController::class, 'tabla'])->name('rol.tabla');
        Route::post('/roles', [RolController::class, 'store'])->name('rol.store');
        Route::post('/roles/borrar', [RolController::class, 'destroy'])->name('rol.destroy');
        Route::get('/roles/{id}/permisos', [RolController::class, 'permisos'])->whereNumber('id')->name('rol.permisos');
        Route::post('/roles/{id}/permisos', [RolController::class, 'guardarPermisos'])->whereNumber('id')->name('rol.permisos.guardar');
        Route::post('/permisos', [RolController::class, 'crearPermiso'])->name('permiso.store');
        Route::post('/permisos/borrar', [RolController::class, 'borrarPermiso'])->name('permiso.destroy');
    });
});
