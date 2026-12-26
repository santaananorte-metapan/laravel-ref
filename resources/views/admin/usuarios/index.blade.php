@extends('adminlte::page')

@section('title', 'Usuarios')

@section('plugins.Sweetalert2', true)

@section('content_header')
    <h1><i class="fas fa-users mr-2"></i>Usuarios</h1>
@stop

@section('content')
    <div class="card card-primary card-outline">
        <div class="card-header">
            <h3 class="card-title">Administradores del sistema</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-primary btn-sm" onclick="modalNuevo()">
                    <i class="fas fa-plus"></i> Nuevo usuario
                </button>
            </div>
        </div>
        <div class="card-body">
            <div id="tablaContenedor">
                <div class="text-center p-4 text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>
            </div>
        </div>
    </div>

    {{-- MODAL NUEVO --}}
    <div class="modal fade" id="modalNuevo">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h4 class="modal-title">Nuevo usuario</h4>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <form autocomplete="off" id="form-nuevo" onsubmit="return false;">
                    <div class="modal-body">
                        <div class="form-group"><label>Nombre</label><input autocomplete="off" type="text" name="nombre" class="form-control" required></div>
                        <div class="form-group"><label>Usuario</label><input autocomplete="off" type="text" name="usuario" class="form-control" required></div>
                        <div class="form-group"><label>Correo (opcional)</label><input autocomplete="off" type="email" name="email" class="form-control"></div>
                        <div class="form-group"><label>Contraseña</label><input autocomplete="new-password" type="password" name="password" class="form-control" required></div>
                        <div class="form-group"><label>Rol</label>
                            <select name="rol" class="form-control" required>
                                <option value="">Seleccione...</option>
                                @foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="form-group"><label>Estado</label>
                            <select name="activo" class="form-control"><option value="1">Activo</option><option value="0">Inactivo</option></select>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <button type="button" class="btn btn-primary" onclick="guardarNuevo()">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL EDITAR --}}
    <div class="modal fade" id="modalEditar">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info">
                    <h4 class="modal-title">Editar usuario</h4>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <form autocomplete="off" id="form-editar" onsubmit="return false;">
                    <input type="hidden" name="id" id="edit-id">
                    <div class="modal-body">
                        <div class="form-group"><label>Nombre</label><input autocomplete="off" type="text" name="nombre" id="edit-nombre" class="form-control"></div>
                        <div class="form-group"><label>Usuario</label><input autocomplete="off" type="text" name="usuario" id="edit-usuario" class="form-control"></div>
                        <div class="form-group"><label>Correo (opcional)</label><input autocomplete="off" type="email" name="email" id="edit-email" class="form-control"></div>
                        <div class="form-group"><label>Contraseña <small class="text-muted">(dejar en blanco para no cambiar)</small></label><input autocomplete="new-password" type="password" name="password" id="edit-password" class="form-control"></div>
                        <div class="form-group"><label>Rol</label>
                            <select name="rol" id="edit-rol" class="form-control">
                                @foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="form-group"><label>Estado</label>
                            <select name="activo" id="edit-activo" class="form-control"><option value="1">Activo</option><option value="0">Inactivo</option></select>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <button type="button" class="btn btn-info" onclick="actualizar()">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });
        const rutaTabla = "{{ route('usuario.tabla') }}";

        function toast(icon, msg) {
            Swal.fire({ toast: true, position: 'top-end', icon: icon, title: msg, showConfirmButton: false, timer: 2600, timerProgressBar: true });
        }
        function cargar() {
            $('#tablaContenedor').html('<div class="text-center p-4 text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>');
            $('#tablaContenedor').load(rutaTabla);
        }
        function modalNuevo() { $('#form-nuevo')[0].reset(); $('#modalNuevo').modal('show'); }

        function guardarNuevo() {
            $.post("{{ route('usuario.store') }}", $('#form-nuevo').serialize())
                .done(function (r) {
                    const m = { 0:'Datos incompletos o contraseña de menos de 5 caracteres', 1:'El usuario ya existe', 3:'No se pudo guardar', 4:'Rol inválido', 5:'El correo ya está en uso', 6:'Correo inválido', 7:'No puede asignar un rol con más permisos que el suyo' };
                    if (r.success === 2) { toast('success','Usuario creado'); $('#modalNuevo').modal('hide'); cargar(); }
                    else { toast('error', m[r.success] || 'Error'); }
                }).fail(() => toast('error','Error de conexión'));
        }

        function editar(id) {
            $.post("{{ route('usuario.info') }}", { id: id })
                .done(function (r) {
                    if (r.success !== 1) { toast('error','No encontrado'); return; }
                    $('#edit-id').val(r.info.id);
                    $('#edit-nombre').val(r.info.nombre);
                    $('#edit-usuario').val(r.info.usuario);
                    $('#edit-email').val(r.info.email || '');
                    $('#edit-password').val('');
                    $('#edit-activo').val(r.info.activo ? 1 : 0);
                    $('#edit-rol').val(r.idrol && r.idrol.length ? r.idrol[0] : '');
                    $('#modalEditar').modal('show');
                }).fail(() => toast('error','Error de conexión'));
        }

        function actualizar() {
            $.post("{{ route('usuario.update') }}", $('#form-editar').serialize())
                .done(function (r) {
                    const m = { 0:'Datos incompletos o contraseña de menos de 5 caracteres', 1:'El usuario ya existe', 3:'No encontrado', 4:'Rol inválido', 5:'El correo ya está en uso', 6:'Correo inválido', 7:'No tiene permisos suficientes sobre este usuario o rol', 8:'No puede desactivarse ni cambiar su propio rol' };
                    if (r.success === 2) { toast('success','Usuario actualizado'); $('#modalEditar').modal('hide'); cargar(); }
                    else { toast('error', m[r.success] || 'Error'); }
                }).fail(() => toast('error','Error de conexión'));
        }

        function borrar(id, nombre) {
            Swal.fire({
                title: '¿Eliminar usuario?', text: nombre, icon: 'warning',
                showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc3545'
            }).then((res) => {
                if (!res.isConfirmed) return;
                $.post("{{ route('usuario.destroy') }}", { id: id })
                    .done(function (r) {
                        const m = { 0:'No encontrado', 3:'No puedes eliminar tu propio usuario', 7:'No tiene permisos suficientes sobre este usuario' };
                        if (r.success === 1) { toast('success','Usuario eliminado'); cargar(); }
                        else { toast('error', m[r.success] || 'Error'); }
                    }).fail(() => toast('error','Error de conexión'));
            });
        }

        $(function () { cargar(); });
    </script>
@stop
