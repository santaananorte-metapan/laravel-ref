@php
    use Carbon\Carbon;
    use App\Http\Controllers\Sistema\PartidaMenorController as PM;
    $fecha = fn($v) => $v ? Carbon::parse($v)->format('d/m/Y') : '—';
@endphp

<div class="d-flex justify-content-between align-items-center mb-2">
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
            <th>{{ $cfg['partesLabel'] }}</th>
            <th>{{ $cfg['fechaLabel'] }}</th>
            <th>Municipio</th>
            <th class="text-center" style="width:130px">Opciones</th>
        </tr>
        </thead>
        <tbody>
        @forelse($datos as $d)
            @php
                $persona = PM::persona($d, $cfg);
            @endphp
            <tr>
                <td>
                    <span class="badge badge-secondary">
                        {{ $d->IdMunicipio }}-{{ $d->IdLibro }}-{{ $d->Tomo }}-{{ $d->IdPartida }}{{ $d->Item ? '/'.$d->Item : '' }}
                    </span>
                </td>
                <td>{{ $persona !== '' ? $persona : '—' }}</td>
                <td>{{ $fecha($d->{$cfg['fechaCol']}) }}</td>
                <td>{{ $d->_muni ?: $d->IdMunicipio }}</td>
                <td class="text-center">
                    <a href="{{ route('menor.show', [$cfg['slug'], $d->id]) }}" class="btn btn-info btn-xs" title="Ver detalle"><i class="fas fa-eye"></i></a>
                    <a href="{{ route('menor.pdf', [$cfg['slug'], $d->id]) }}" target="_blank" class="btn btn-danger btn-xs" title="PDF"><i class="fas fa-file-pdf"></i></a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted p-4"><i class="fas fa-inbox"></i> No se encontraron partidas.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-2">{{ $datos->links('pagination::bootstrap-4') }}</div>
