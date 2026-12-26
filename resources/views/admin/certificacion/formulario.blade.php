@extends('adminlte::page')

@section('title', 'Certificar partida')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-stamp mr-2"></i>Certificar partida de {{ mb_strtolower($c::ACTO) }}</h1>
        <a href="{{ route($tipo . '.show', $p->id) }}" class="btn btn-default"><i class="fas fa-arrow-left"></i> Volver</a>
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Texto que se certificará</h3></div>
                <div class="card-body">
                    <p><strong>Año {{ $c->anioLibro() ?: '—' }} · Libro {{ $p->IdLibro }} · Tomo {{ $p->Tomo }} · Folio {{ $p->Folio }} · Partida {{ $p->IdPartida }}</strong></p>
                    <p class="text-justify"><strong>{{ $c->titulo() }}</strong> {!! nl2br(e($c->cuerpo())) !!}</p>
                    @if($c->observaciones() !== '')
                        <p class="text-justify"><strong>OBSERVACIONES:</strong> {!! nl2br(e($c->observaciones())) !!}</p>
                    @endif
                    @if($c->marginaciones() !== '')
                        <p class="text-justify mb-0"><strong>MARGINACIONES:</strong> {!! nl2br(e($c->marginaciones())) !!}</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
            @if($avisos = $c->avisos())
                <div class="alert {{ $c->pareceCancelada() ? 'alert-danger' : 'alert-warning' }}"><strong>Revise antes de firmar</strong>
                    <ul class="mb-0 pl-3">@foreach($avisos as $a)<li>{{ $a }}</li>@endforeach</ul>
                </div>
            @endif
            <div class="card card-primary card-outline">
                <form action="{{ route($tipo . '.certificacion', $p->id) }}" method="POST" target="_blank" autocomplete="off">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label for="firmante">Nombre de quien firma</label>
                            <input id="firmante" name="firmante" class="form-control" maxlength="100" autocomplete="off" value="{{ old('firmante', $firma['firmante']) }}">
                        </div>
                        <div class="form-row">
                            <div class="col-sm-5 form-group">
                                <label for="tratamiento">Encabezado</label>
                                <select id="tratamiento" name="tratamiento" class="form-control">
                                    @foreach($tratamientos as $t)<option @selected(old('tratamiento', $firma['tratamiento']) === $t)>{{ $t }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-sm-7 form-group">
                                <label for="cargo">Cargo</label>
                                <input id="cargo" name="cargo" class="form-control" maxlength="100" required autocomplete="off" value="{{ old('cargo', $firma['cargo']) }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="confronto">Confrontó</label>
                            <input id="confronto" name="confronto" class="form-control" maxlength="100" autocomplete="off" value="{{ old('confronto', $confronto) }}">
                        </div>
                        @if($c->observaciones() !== '' && ! $c->mencionaCancelacion())
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" class="custom-control-input" id="observaciones" name="observaciones" value="1" checked>
                                <label class="custom-control-label" for="observaciones">Incluir las observaciones</label>
                            </div>
                        @endif
                        @if($c->pareceCancelada())
                            <p class="text-danger mb-0"><i class="fas fa-ban"></i> Parece cancelada: el PDF saldrá como «Borrador sin validez».</p>
                        @else
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="cotejada" name="cotejada" value="1" @checked(old('cotejada'))>
                            <label class="custom-control-label" for="cotejada">Cotejé esta partida y sus marginaciones con el libro</label>
                        </div>
                        <small class="text-muted">Sin marcar esta casilla, el PDF sale como «Borrador sin validez».</small>
                        @endif
                    </div>
                    <div class="card-footer"><button class="btn btn-primary"><i class="fas fa-file-pdf"></i> {{ $c->pareceCancelada() ? 'Generar borrador' : 'Generar certificación' }}</button></div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        // sin cotejo no hace falta el nombre: así el navegador avisa antes de abrir la otra pestaña
        $('#cotejada').on('change', function () { $('#firmante, #confronto').prop('required', this.checked); }).trigger('change');
    </script>
@stop
