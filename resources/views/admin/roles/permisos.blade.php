<form autocomplete="off" id="form-permisos" onsubmit="return false;">
    @if($permisos->isEmpty())
        <p class="text-muted">No hay permisos definidos. Cree permisos con el botón "Nuevo permiso".</p>
    @else
        <div class="row">
            @foreach($permisos as $perm)
                <div class="col-md-6">
                    <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" class="custom-control-input" name="permisos[]"
                               id="perm-{{ $perm->id }}" value="{{ $perm->id }}"
                               {{ in_array($perm->id, $asignados) ? 'checked' : '' }}
                               {{ $rol->name === 'admin' ? 'disabled' : '' }}>
                        <label class="custom-control-label" for="perm-{{ $perm->id }}">
                            <strong>{{ $perm->name }}</strong>
                            @if($perm->description)<br><small class="text-muted">{{ $perm->description }}</small>@endif
                        </label>
                    </div>
                </div>
            @endforeach
        </div>
        @if($rol->name === 'admin')
            <div class="alert alert-info mt-2 mb-0"><small>El rol <strong>admin</strong> solo administra usuarios, roles y permisos, y no se edita.</small></div>
        @endif
    @endif
</form>
