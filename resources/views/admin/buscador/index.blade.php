@extends('adminlte::page')

@section('title', 'Buscador')

@section('content_header')
    <h1><i class="fas fa-search mr-2"></i>Buscador de partidas</h1>
@stop

@section('css')
    <style>
        .buscador label { margin-bottom: .15rem; font-size: .85rem; }
        .buscador .form-group { margin-bottom: .75rem; }
        .letras .btn { min-width: 30px; padding: .15rem .3rem; margin: 0 1px 3px 0; }
        .resultados { font-size: .85rem; }
        .resultados th, .resultados td { white-space: nowrap; vertical-align: middle; }
        .resultados td.ajusta { white-space: normal; min-width: 170px; }
        .resultados td.c-anio { background: #fff3a3; font-weight: 600; }
        .resultados td.c-partida { background: #c9efc4; font-weight: 600; }
    </style>
@stop

@section('content')
    @php
        $enlace = fn(array $cambios) => route('buscador', array_filter(array_merge($f, $cambios), fn($x) => $x !== '' && $x !== null));
    @endphp

    <div class="card card-primary card-outline">
        <div class="card-body pb-2">
            <form id="form-buscador" class="buscador" action="{{ route('buscador') }}" method="GET" autocomplete="off">
                <div class="row">
                    <div class="col-lg-3 col-md-4 form-group">
                        <label for="tipo">Libro a buscar</label>
                        <select id="tipo" name="tipo" class="form-control">
                            <option value="">Todos</option>
                            @foreach($tipos as $slug => $t)<option value="{{ $slug }}" @selected($f['tipo'] === $slug)>{{ $t['titulo'] }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col form-group">
                        <label for="anio">Año</label>
                        <select id="anio" name="anio" class="form-control">
                            <option value=""></option>
                            @foreach($anios as $a)<option @selected($f['anio'] === (string) $a)>{{ $a }}</option>@endforeach
                        </select>
                    </div>
                    @foreach(['libro' => ['Libro', 3], 'tomo' => ['Tomo', 3], 'folio' => ['Folio', 4], 'partida' => ['Partida No.', 6]] as $campo => [$titulo, $max])
                        <div class="col form-group">
                            <label for="{{ $campo }}" class="text-nowrap">{{ $titulo }}</label>
                            <input type="text" id="{{ $campo }}" name="{{ $campo }}" value="{{ $f[$campo] }}" maxlength="{{ $max }}"
                                   inputmode="numeric" autocomplete="off" class="form-control">
                        </div>
                    @endforeach
                    <div class="col form-group">
                        <label for="item">Item</label>
                        <select id="item" name="item" class="form-control">
                            <option value=""></option>
                            @foreach(['A', 'B', 'C'] as $i)<option @selected($f['item'] === $i)>{{ $i }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-lg-3 col-md-4 form-group">
                        <label for="por">Buscar por</label>
                        <select id="por" name="por" class="form-control">
                            @foreach($criterios as $k => $c)<option value="{{ $k }}" @selected($f['por'] === $k)>{{ $c }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col form-group">
                        <label for="q">Nombres y apellidos <span class="text-muted font-weight-normal">(presione Enter para buscar)</span></label>
                        <input type="text" id="q" name="q" value="{{ $f['q'] }}" class="form-control text-uppercase" maxlength="100" autocomplete="off" autofocus>
                    </div>
                    <div class="col-auto form-group d-flex align-items-end">
                        <button type="submit" id="btn-buscar" class="btn btn-primary mr-1"><i class="fas fa-search"></i> Buscar</button>
                        <a href="{{ route('buscador') }}" class="btn btn-default"><i class="fas fa-eraser"></i> Limpiar</a>
                    </div>
                </div>
                <div class="letras">
                    <small class="font-weight-bold mr-1">El nombre empieza con:</small>
                    @foreach(range('A', 'Z') as $l)
                        <button type="button" data-letra="{{ $f['letra'] === $l ? '' : $l }}" class="btn btn-xs {{ $f['letra'] === $l ? 'btn-primary' : 'btn-default' }}">{{ $l }}</button>
                    @endforeach
                    <input type="hidden" id="letra" name="letra" value="{{ $f['letra'] }}">
                </div>
            </form>
            @if($errors->any())<div class="alert alert-danger mt-2">{{ $errors->first() }}</div>@endif
            @if($aviso)<div class="alert alert-warning mt-2">{{ $aviso }}</div>@endif
        </div>
    </div>

    @if($datos)
        @php
            $verTipo = $f['tipo'] === '';
            $verPadres = $datos->contains(fn($d) => $d->madre !== '' || $d->padre !== '');
            $verDui = $datos->contains(fn($d) => $d->duiMadre !== '' || $d->duiPadre !== '');
            $verSexo = $datos->contains(fn($d) => $d->sexo !== '');
        @endphp
        <div class="card">
            <div class="card-body">
                <form id="form-dentro" action="{{ route('buscador') }}" method="GET" autocomplete="off" class="mb-3">
                    @foreach($f as $campo => $valor)
                        @if($campo !== 'dentro' && $valor !== '')<input type="hidden" name="{{ $campo }}" value="{{ $valor }}">@endif
                    @endforeach
                    <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text"><i id="dentro-icono" class="fas fa-filter fa-fw"></i></span></div>
                        <input type="text" id="dentro" name="dentro" value="{{ $f['dentro'] }}" class="form-control" maxlength="100"
                               autocomplete="off" aria-label="Buscar en estos resultados">
                        <div class="input-group-append"><button type="button" id="dentro-quitar" class="btn btn-default" title="Quitar"><i class="fas fa-times"></i></button></div>
                    </div>
                    <small class="text-muted"><strong>Buscar en estos resultados:</strong> nombre, madre, padre, año, libro, tomo, folio, partida, fecha (día/mes/año) o DUI.</small>
                </form>
                <div id="resultados">
                <div class="mb-2">
                    <a href="{{ $enlace(['tipo' => '']) }}" class="btn btn-sm mb-1 {{ $verTipo ? 'btn-primary' : 'btn-outline-primary' }}">
                        Todos <span class="badge badge-light">{{ number_format(array_sum($conteos)) }}</span>
                    </a>
                    @foreach($tipos as $slug => $t)
                        @if($conteos[$slug] > 0 || $f['tipo'] === $slug)
                            <a href="{{ $enlace(['tipo' => $slug]) }}" class="btn btn-sm mb-1 {{ $f['tipo'] === $slug ? 'btn-primary' : 'btn-outline-primary' }}">
                                <i class="{{ $t['icono'] }}"></i> {{ $t['titulo'] }}
                                <span class="badge badge-light">{{ number_format($conteos[$slug]) }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm resultados">
                        <thead class="thead-light">
                        <tr>
                            @if($verTipo)<th>Tipo</th>@endif
                            <th>Año</th><th>Libro</th><th>Tomo</th><th>Folio</th><th>Partida</th><th>Item</th>
                            <th>Nombre</th>
                            @if($verSexo)<th>Sexo</th>@endif
                            <th>{{ $verTipo ? 'Fecha' : 'Fecha ' . Str::lower(Str::after($tipos[$f['tipo']]['fechaLabel'], 'Fecha ')) }}</th>
                            @if($verPadres)<th>Madre</th><th>Padre</th>@endif
                            @if($verDui)<th>DUI madre</th><th>DUI padre</th>@endif
                            <th class="text-center">Opciones</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($datos as $d)
                            <tr>
                                @if($verTipo)<td><span class="badge badge-{{ $d->cfg['color'] }}"><i class="{{ $d->cfg['icono'] }}"></i> {{ $d->cfg['titulo'] }}</span></td>@endif
                                <td class="c-anio">{{ $d->anio }}</td>
                                <td>{{ $d->libro }}</td>
                                <td>{{ $d->tomo }}</td>
                                <td>{{ $d->folio }}</td>
                                <td class="c-partida">{{ $d->partida }}</td>
                                <td>{{ $d->item }}</td>
                                <td class="ajusta">
                                    <a href="{{ $d->ver }}">{{ $d->persona }}</a>
                                    @if($d->detalle)<br><small class="text-muted">{{ $d->detalle }}</small>@endif
                                </td>
                                @if($verSexo)<td>{{ $d->sexo }}</td>@endif
                                <td>{{ $d->fecha ? \Carbon\Carbon::parse($d->fecha)->format('d/m/Y') : '—' }}</td>
                                @if($verPadres)<td class="ajusta">{{ $d->madre }}</td><td class="ajusta">{{ $d->padre }}</td>@endif
                                @if($verDui)<td>{{ $d->duiMadre }}</td><td>{{ $d->duiPadre }}</td>@endif
                                <td class="text-center">
                                    <a href="{{ $d->ver }}" class="btn btn-info btn-xs" title="Ver detalle"><i class="fas fa-eye"></i></a>
                                    @if($d->certificar)<a href="{{ $d->certificar }}" class="btn btn-success btn-xs" title="Certificar"><i class="fas fa-stamp"></i></a>@endif
                                    <a href="{{ $d->pdf }}" target="_blank" class="btn btn-danger btn-xs" title="PDF"><i class="fas fa-file-pdf"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="14" class="text-center text-muted p-4"><i class="fas fa-inbox"></i> No se encontró nada con esos datos.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between align-items-center flex-wrap mt-2">
                    <strong>{{ number_format($datos->total()) }} {{ $datos->total() === 1 ? 'partida encontrada' : 'partidas encontradas' }}</strong>
                    {{ $datos->onEachSide(1)->links('pagination::bootstrap-4') }}
                </div>
                </div>
            </div>
        </div>
    @endif
@stop

@section('js')
    <script>
        const textoBuscar = $('#btn-buscar').html();
        $('#form-buscador').on('submit', function () {
            // no enviar campos vacíos, para que la dirección quede corta
            $(this).find('input, select').filter(function () { return !this.value; }).prop('disabled', true);
            $('#btn-buscar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Buscando...');
        });
        // las letras buscan con lo que ya esté escrito; pulsar la letra activa la quita
        $('.letras [data-letra]').on('click', function () {
            $('#letra').val($(this).data('letra'));
            $('#form-buscador').trigger('submit');
        });
        // buscar dentro de los resultados mientras se escribe: consulta todas las páginas, no solo la visible
        let espera, peticion;
        function buscarDentro() {
            clearTimeout(espera);
            if (peticion) peticion.abort();
            const actual = peticion = new AbortController();
            const datos = new URLSearchParams(new FormData(document.getElementById('form-dentro')));
            if (!datos.get('dentro').trim()) datos.delete('dentro');
            const url = '{{ route('buscador') }}?' + datos;
            $('#dentro-icono').attr('class', 'fas fa-spinner fa-spin fa-fw');
            fetch(url, {signal: actual.signal}).then(r => r.ok ? r.text() : Promise.reject(r)).then(function (html) {
                const nuevo = new DOMParser().parseFromString(html, 'text/html').getElementById('resultados');
                if (!nuevo) return location.reload();   // la sesión venció
                document.getElementById('resultados').replaceWith(nuevo);
                history.replaceState(null, '', url);
                $('#dentro-icono').attr('class', 'fas fa-filter fa-fw');
            }).catch(function (e) {
                if (e.name === 'AbortError') return;
                $('#dentro-icono').attr('class', 'fas fa-exclamation-triangle text-danger fa-fw');
            });
        }
        $('#dentro').on('input', function () { clearTimeout(espera); espera = setTimeout(buscarDentro, 450); });
        $('#form-dentro').on('submit', function (e) { e.preventDefault(); buscarDentro(); });
        $('#dentro-quitar').on('click', function () { $('#dentro').val('').trigger('focus'); buscarDentro(); });
        // al volver atrás el navegador puede restaurar la página con los campos bloqueados
        window.addEventListener('pageshow', function () {
            $('#form-buscador').find('input, select').prop('disabled', false);
            $('#btn-buscar').prop('disabled', false).html(textoBuscar);
        });
    </script>
@stop
