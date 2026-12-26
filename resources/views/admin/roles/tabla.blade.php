<div class="table-responsive">
    <table class="table table-bordered table-striped table-hover table-sm">
        <thead class="thead-light">
        <tr>
            <th style="width:50px">#</th>
            <th>Rol</th>
            <th class="text-center">Permisos</th>
            <th class="text-center">Usuarios</th>
            <th class="text-center" style="width:150px">Opciones</th>
        </tr>
        </thead>
        <tbody>
        @forelse($roles as $rol)
            <tr>
                <td>{{ $rol->id }}</td>
                <td>{{ $rol->name }}</td>
                <td class="text-center"><span class="badge badge-info">{{ $rol->permissions_count }}</span></td>
                <td class="text-center"><span class="badge badge-secondary">{{ $rol->users_count }}</span></td>
                <td class="text-center">
                    <button class="btn btn-info btn-xs" title="Permisos" onclick="permisosRol({{ $rol->id }}, '{{ addslashes($rol->name) }}')">
                        <i class="fas fa-key"></i> Permisos
                    </button>
                    @if(!in_array($rol->name, ['admin', 'asistente'], true))
                        <button class="btn btn-danger btn-xs" title="Eliminar" onclick="borrarRol({{ $rol->id }}, '{{ addslashes($rol->name) }}')">
                            <i class="fas fa-trash"></i>
                        </button>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted p-4">No hay roles.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
