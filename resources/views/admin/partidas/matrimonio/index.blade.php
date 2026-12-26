@extends('adminlte::page')

@section('title', 'Partidas de Matrimonio')

@section('content_header')
    <h1><i class="fas fa-ring mr-2"></i>Partidas de Matrimonio</h1>
@stop

@section('content')
    <div class="card card-primary card-outline">
        <div class="card-header">
            <h3 class="card-title">
                Listado de partidas
                <span class="badge badge-primary ml-1">{{ number_format($total) }} registros</span>
            </h3>
            <div class="card-tools">
                <button type="button" class="btn btn-success btn-sm" onclick="exportar()">
                    <i class="fas fa-file-excel"></i> Exportar Excel
                </button>
            </div>
        </div>

        <div class="card-body">
            {{-- FILTROS --}}
            <form autocomplete="off" id="form-filtro" onsubmit="return false;">
                <div class="row">
                    <div class="col-md-5">
                        <label>Nombre o apellidos (novio o novia)</label>
                        <input autocomplete="off" type="text" name="q" class="form-control" placeholder="Ej. José Martínez o Ana López">
                    </div>
                    <div class="col-md-3">
                        <label>Municipio</label>
                        <select name="municipio" class="form-control">
                            <option value="">Todos</option>
                            @foreach($municipios as $m)
                                <option value="{{ $m->IdMunicipio }}">{{ $m->Municipio }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>Año de matrimonio</label>
                        <input autocomplete="off" type="number" name="anio" class="form-control" min="1900" max="2100" placeholder="Ej. 2022">
                    </div>
                    <div class="col-md-2">
                        <label>N° Partida</label>
                        <input autocomplete="off" type="number" name="partida" class="form-control" placeholder="IdPartida">
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                        <button type="button" id="btn-limpiar" class="btn btn-default">
                            <i class="fas fa-eraser"></i> Limpiar
                        </button>
                    </div>
                </div>
            </form>

            <hr>

            {{-- CONTENEDOR DE LA TABLA (AJAX) --}}
            <div id="tablaContenedor">
                <div class="text-center p-4 text-muted">
                    <i class="fas fa-spinner fa-spin"></i> Cargando...
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        $(function () {
            const rutaTabla = "{{ route('matrimonio.tabla') }}";
            const rutaExcel = "{{ route('matrimonio.excel') }}";

            window.exportar = function () {
                const params = $('#form-filtro').serialize();
                window.open(rutaExcel + (params ? '?' + params : ''), '_blank');
            };

            function cargarFiltro() {
                const params = $('#form-filtro').serialize();
                $('#tablaContenedor').html('<div class="text-center p-4 text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>');
                $('#tablaContenedor').load(rutaTabla + '?' + params);
            }

            function cargarUrl(url) {
                $('#tablaContenedor').html('<div class="text-center p-4 text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>');
                $('#tablaContenedor').load(url);
            }

            cargarFiltro();

            $('#form-filtro').on('submit', function (e) {
                e.preventDefault();
                cargarFiltro();
            });

            $('#btn-limpiar').on('click', function () {
                $('#form-filtro')[0].reset();
                cargarFiltro();
            });

            $(document).on('click', '#tablaContenedor .pagination a', function (e) {
                e.preventDefault();
                const url = $(this).attr('href');
                if (url) cargarUrl(url);
            });
        });
    </script>
@stop
