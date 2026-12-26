@php use Carbon\Carbon; @endphp

<div id="infoResultados" data-total="{{ $datos->total() }}" class="d-flex justify-content-between align-items-center mb-2">
    <small class="text-muted">
        Mostrando {{ number_format($datos->firstItem() ?? 0) }}–{{ number_format($datos->lastItem() ?? 0) }}
        de {{ number_format($datos->total()) }} resultados
    </small>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-striped table-hover table-sm">
        <thead class="thead-light">
        <tr>
            <th>Partida</th>
            <th>Nombre completo</th>
            <th class="text-center">Sexo</th>
            <th>Fecha nac.</th>
            <th>Municipio</th>
            <th>Inscripción</th>
            <th class="text-center" style="width:130px">Opciones</th>
        </tr>
        </thead>
        <tbody>
        @forelse($datos as $d)
            <tr>
                <td>
                    <span class="badge badge-secondary">
                        {{ $d->IdMunicipio }}-{{ $d->IdLibro }}-{{ $d->Tomo }}-{{ $d->IdPartida }}{{ $d->Item ? '/'.$d->Item : '' }}
                    </span>
                </td>
                <td>
                    {{ trim(($d->Nombre ?? '').' '.($d->PrimerApellido ?? '').' '.($d->SegundoApellido ?? '')) ?: '—' }}
                </td>
                <td class="text-center">{{ $d->Sexo ?: '—' }}</td>
                <td>{{ $d->FechaNacimiento ? Carbon::parse($d->FechaNacimiento)->format('d/m/Y') : '—' }}</td>
                <td>{{ $d->Municipio ?: $d->IdMunicipio }}</td>
                <td>{{ $d->FechaInscripcion ? Carbon::parse($d->FechaInscripcion)->format('d/m/Y') : '—' }}</td>
                <td class="text-center">
                    <a href="{{ route('nacimiento.show', $d->id) }}" class="btn btn-info btn-xs" title="Ver detalle">
                        <i class="fas fa-eye"></i>
                    </a>
                    <a href="{{ route('nacimiento.certificar', $d->id) }}" class="btn btn-success btn-xs" title="Certificar">
                        <i class="fas fa-stamp"></i>
                    </a>
                    <a href="{{ route('nacimiento.pdf', $d->id) }}" target="_blank" class="btn btn-danger btn-xs" title="PDF">
                        <i class="fas fa-file-pdf"></i>
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="text-center text-muted p-4">
                    <i class="fas fa-inbox"></i> No se encontraron partidas con esos criterios.
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-2">
    {{ $datos->links('pagination::bootstrap-4') }}
</div>
