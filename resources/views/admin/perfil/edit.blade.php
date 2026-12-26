@extends('adminlte::page')

@section('title', 'Mi perfil')

@section('content_header')
    <h1><i class="fas fa-user-circle"></i> Mi perfil</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-md-8 col-lg-6">

            @if (session('status'))
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <i class="fas fa-check-circle"></i> {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <i class="fas fa-exclamation-triangle"></i> Revisa los datos:
                    <ul class="mb-0 mt-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Datos de la cuenta --}}
            <div class="card card-primary">
                <div class="card-header"><h3 class="card-title">Datos de la cuenta</h3></div>
                <form method="POST" action="{{ route('perfil.update') }}" autocomplete="off">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label for="nombre">Nombre</label>
                            <input autocomplete="off" type="text" name="nombre" id="nombre" class="form-control"
                                   value="{{ old('nombre', $usuario->nombre) }}" maxlength="100" required>
                        </div>
                        <div class="form-group">
                            <label for="usuario">Usuario</label>
                            <input autocomplete="off" type="text" name="usuario" id="usuario" class="form-control"
                                   value="{{ old('usuario', $usuario->usuario) }}" maxlength="100" required>
                        </div>

                        <hr>
                        <p class="text-muted mb-2">
                            <i class="fas fa-lock"></i> Cambiar contraseña
                            <small>(déjala en blanco para no cambiarla)</small>
                        </p>
                        <div class="form-group">
                            <label for="password_actual">Contraseña actual</label>
                            <input type="password" name="password_actual" id="password_actual"
                                   class="form-control" autocomplete="current-password">
                        </div>
                        <div class="form-group">
                            <label for="password">Nueva contraseña</label>
                            <input type="password" name="password" id="password"
                                   class="form-control" autocomplete="new-password" minlength="5">
                        </div>
                        <div class="form-group">
                            <label for="password_confirmation">Confirmar nueva contraseña</label>
                            <input type="password" name="password_confirmation" id="password_confirmation"
                                   class="form-control" autocomplete="new-password" minlength="5">
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar cambios</button>
                        <a href="{{ route('dashboard') }}" class="btn btn-default">Cancelar</a>
                    </div>
                </form>
            </div>

        </div>
    </div>
@stop
