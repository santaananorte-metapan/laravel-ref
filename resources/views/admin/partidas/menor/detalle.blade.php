@extends('adminlte::page')

@php
    use Carbon\Carbon;
    use App\Http\Controllers\Sistema\PartidaMenorController as PM;

    $ocultar = ['id','RutaImgJui','RutaImgRep','RutaImgUNoMat','RutaImgMod','RutaImgDiv','RutaImgNac',
        'Cert_Lit','Mod_Cert_Lit','JuicioSub','FechaModPtda','Modifico','FechaDigitada','HoraDigitada'];

    $fmt = function ($col, $val) {
        if ($val === null || $val === '') return null;
        if (str_starts_with($col, 'Fecha')) { try { return Carbon::parse($val)->format('d/m/Y'); } catch (\Throwable $e) { return $val; } }
        if (str_starts_with($col, 'Hora'))  { try { return Carbon::parse($val)->format('h:i A'); } catch (\Throwable $e) { return $val; } }
        return $val;
    };

    $campos = [];
    foreach ((array) $p as $col => $val) {
        if (in_array($col, $ocultar, true)) continue;
        $v = $fmt($col, $val);
        if ($v === null) continue;
        $campos[$col] = $v;
    }

    $partes = array_filter(array_map(fn($g) => PM::concatCampos($p, $g), $cfg['partes']));
    $titulo = count($partes) ? implode(' / ', $partes) : 'Partida ' . $p->IdPartida;
@endphp

@section('title', $cfg['titulo'] . ' ' . $p->id)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="{{ $cfg['icono'] }} mr-2"></i>Partida de {{ $cfg['titulo'] }}</h1>
        <div>
            <a href="{{ route('menor.pdf', [$cfg['slug'], $p->id]) }}" target="_blank" class="btn btn-danger"><i class="fas fa-file-pdf"></i> PDF</a>
            <a href="{{ route('menor.index', $cfg['slug']) }}" class="btn btn-default"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>
    </div>
@stop

@section('content')
    <div class="callout callout-primary">
        <h4 class="mb-0">{{ $titulo }}</h4>
        <small class="text-muted">
            Partida {{ $p->IdMunicipio }}-{{ $p->IdLibro }}-{{ $p->Tomo }}-{{ $p->IdPartida }}{{ $p->Item ? '/'.$p->Item : '' }}
            @if($municipio) · {{ $municipio }} @endif
        </small>
    </div>

    <div class="card card-outline card-primary">
        <div class="card-header py-2"><h3 class="card-title">Datos de la partida</h3></div>
        <div class="card-body p-0">
            <table class="table table-sm table-striped mb-0">
                <tbody>
                @foreach($campos as $label => $val)
                    <tr><th style="width:30%">{{ $label }}</th><td>{{ $val }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@stop
