<div class="table-responsive">
    <table class="table table-bordered table-striped table-hover table-sm">
        <thead class="thead-light">
        <tr>
            <th style="width:60px">#</th>
            <th>Nombre</th>
            <th>Usuario</th>
            <th>Correo</th>
            <th>Rol</th>
            <th class="text-center">Estado</th>
            <th class="text-center" style="width:130px">Opciones</th>
        </tr>
        </thead>
        <tbody>
        @forelse($usuarios as $u)
            <tr>
                <td>{{ $u->id }}</td>
                <td>{{ $u->nombre }} @if($u->esActual)<span class="badge badge-info">tú</span>@endif</td>
                <td>{{ $u->usuario }}</td>
                <td>{{ $u->email ?: '—' }}</td>
                <td>
                    @forelse($u->roles as $rol)
                        <span class="badge badge-secondary">{{ $rol->name }}</span>
                    @empty
                        <span class="text-muted">—</span>
                    @endforelse
                </td>
                <td class="text-center">
                    @if($u->activo)
                        <span class="badge badge-success">Activo</span>
                    @else
                        <span class="badge badge-danger">Inactivo</span>
                    @endif
                </td>
                <td class="text-center">
                    <button class="btn btn-info btn-xs" title="Editar" onclick="editar({{ $u->id }})"><i class="fas fa-edit"></i></button>
                    @unless($u->esActual)
                        <button class="btn btn-danger btn-xs" title="Eliminar" onclick="borrar({{ $u->id }}, '{{ addslashes($u->nombre) }}')"><i class="fas fa-trash"></i></button>
                    @endunless
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted p-4">No hay usuarios.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
