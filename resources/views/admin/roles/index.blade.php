@extends('adminlte::page')

@section('title', 'Roles y permisos')

@section('plugins.Sweetalert2', true)

@section('content_header')
    <h1><i class="fas fa-user-shield mr-2"></i>Roles y permisos</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-md-7">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">Roles</h3>
                    <div class="card-tools">
                        <button class="btn btn-primary btn-sm" onclick="modalNuevoRol()"><i class="fas fa-plus"></i> Nuevo rol</button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="tablaRoles"><div class="text-center p-3 text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</div></div>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="card card-secondary card-outline">
                <div class="card-header">
                    <h3 class="card-title">Permisos del sistema</h3>
                    <div class="card-tools">
                        <button class="btn btn-secondary btn-sm" onclick="modalNuevoPermiso()"><i class="fas fa-plus"></i> Nuevo permiso</button>
                    </div>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-0"><small>Los permisos se asignan a cada rol con el botón <i class="fas fa-key"></i> de la tabla de roles.</small></p>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL NUEVO ROL --}}
    <div class="modal fade" id="modalNuevoRol">
        <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header bg-primary"><h4 class="modal-title">Nuevo rol</h4><button class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <div class="form-group"><label>Nombre del rol</label><input autocomplete="off" type="text" id="rol-nombre" class="form-control"></div>
            </div>
            <div class="modal-footer justify-content-between">
                <button class="btn btn-default" data-dismiss="modal">Cerrar</button>
                <button class="btn btn-primary" onclick="guardarRol()">Guardar</button>
            </div>
        </div></div>
    </div>

    {{-- MODAL NUEVO PERMISO --}}
    <div class="modal fade" id="modalNuevoPermiso">
        <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header bg-secondary"><h4 class="modal-title">Nuevo permiso</h4><button class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <div class="form-group"><label>Nombre (clave)</label><input autocomplete="off" type="text" id="perm-nombre" class="form-control" placeholder="ej. ver.reportes"></div>
                <div class="form-group"><label>Descripción</label><input autocomplete="off" type="text" id="perm-desc" class="form-control"></div>
            </div>
            <div class="modal-footer justify-content-between">
                <button class="btn btn-default" data-dismiss="modal">Cerrar</button>
                <button class="btn btn-secondary" onclick="guardarPermiso()">Guardar</button>
            </div>
        </div></div>
    </div>

    {{-- MODAL PERMISOS DE UN ROL --}}
    <div class="modal fade" id="modalPermisos">
        <div class="modal-dialog modal-lg"><div class="modal-content">
            <div class="modal-header bg-info"><h4 class="modal-title">Permisos del rol: <span id="perm-rol-nombre"></span></h4><button class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body" id="permisosContenedor"></div>
            <div class="modal-footer justify-content-between">
                <button class="btn btn-default" data-dismiss="modal">Cerrar</button>
                <button class="btn btn-info" onclick="guardarPermisosRol()">Guardar permisos</button>
            </div>
        </div></div>
    </div>
@stop

@section('js')
    <script>
        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });
        const rutaTablaRoles = "{{ route('rol.tabla') }}";
        let rolActual = null;

        function toast(icon, msg) {
            Swal.fire({ toast: true, position: 'top-end', icon: icon, title: msg, showConfirmButton: false, timer: 2600, timerProgressBar: true });
        }
        function cargarRoles() {
            $('#tablaRoles').html('<div class="text-center p-3 text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>');
            $('#tablaRoles').load(rutaTablaRoles);
        }

        // ---- Roles ----
        function modalNuevoRol() { $('#rol-nombre').val(''); $('#modalNuevoRol').modal('show'); }
        function guardarRol() {
            $.post("{{ route('rol.store') }}", { nombre: $('#rol-nombre').val() })
                .done(function (r) {
                    const m = { 0:'Nombre requerido', 1:'El rol ya existe' };
                    if (r.success === 2) { toast('success','Rol creado'); $('#modalNuevoRol').modal('hide'); cargarRoles(); }
                    else { toast('error', m[r.success] || 'Error'); }
                }).fail(() => toast('error','Error de conexión'));
        }
        function borrarRol(id, nombre) {
            Swal.fire({ title:'¿Eliminar rol?', text:nombre, icon:'warning', showCancelButton:true, confirmButtonText:'Sí, eliminar', cancelButtonText:'Cancelar', confirmButtonColor:'#dc3545' })
                .then((res) => {
                    if (!res.isConfirmed) return;
                    $.post("{{ route('rol.destroy') }}", { id: id })
                        .done(function (r) {
                            const m = { 0:'No encontrado', 2:'El rol tiene usuarios asignados', 3:'No se puede eliminar un rol base del sistema' };
                            if (r.success === 1) { toast('success','Rol eliminado'); cargarRoles(); }
                            else { toast('error', m[r.success] || 'Error'); }
                        }).fail(() => toast('error','Error de conexión'));
                });
        }

        // ---- Permisos de un rol ----
        function permisosRol(id, nombre) {
            rolActual = id;
            $('#perm-rol-nombre').text(nombre);
            $('#permisosContenedor').html('<div class="text-center p-3 text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>');
            $('#permisosContenedor').load("{{ url('roles') }}/" + id + "/permisos");
            $('#modalPermisos').modal('show');
        }
        function guardarPermisosRol() {
            const data = $('#form-permisos').serialize();
            $.post("{{ url('roles') }}/" + rolActual + "/permisos", data)
                .done(function (r) {
                    if (r.success === 1) { toast('success','Permisos actualizados'); $('#modalPermisos').modal('hide'); cargarRoles(); }
                    else { toast('error','Error'); }
                }).fail(() => toast('error','Error de conexión'));
        }

        // ---- Permisos globales ----
        function modalNuevoPermiso() { $('#perm-nombre').val(''); $('#perm-desc').val(''); $('#modalNuevoPermiso').modal('show'); }
        function guardarPermiso() {
            $.post("{{ route('permiso.store') }}", { nombre: $('#perm-nombre').val(), descripcion: $('#perm-desc').val() })
                .done(function (r) {
                    const m = { 0:'Nombre requerido', 1:'El permiso ya existe' };
                    if (r.success === 2) { toast('success','Permiso creado'); $('#modalNuevoPermiso').modal('hide'); }
                    else { toast('error', m[r.success] || 'Error'); }
                }).fail(() => toast('error','Error de conexión'));
        }

        $(function () { cargarRoles(); });
    </script>
@stop
