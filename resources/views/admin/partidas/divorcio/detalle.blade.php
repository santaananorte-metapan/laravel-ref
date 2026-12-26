@extends('adminlte::page')

@php
    use Carbon\Carbon;
    $g   = fn($k) => $p->{$k} ?? null;
    $v   = fn($val) => ($val === null || $val === '') ? '—' : $val;
    $fec = function ($val) { if (!$val) return '—'; try { return Carbon::parse($val)->format('d/m/Y'); } catch (\Throwable $e) { return $val; } };
    $esposo = trim(($g('NombreEsposo') ?? '') . ' ' . ($g('PrimerApellidoEsposo') ?? '') . ' ' . ($g('SegundoApellidoEsposo') ?? '')) ?: '—';
    $esposa = trim(($g('NombreEsposa') ?? '') . ' ' . ($g('PrimerApellidoEsposa') ?? '') . ' ' . ($g('SegundoApellidoEsposa') ?? '')) ?: '—';

    $grupos = [
        'Datos de la partida' => [
            'Municipio'            => $municipio ? ($municipio . ' (' . $g('IdMunicipio') . ')') : $g('IdMunicipio'),
            'Libro'                => $g('IdLibro'),
            'Tomo'                 => $g('Tomo'),
            'N° Partida'           => $g('IdPartida') . ($g('Item') ? ' / ' . $g('Item') : ''),
            'Folio'                => $g('Folio'),
            'Fecha de inscripción' => $fec($g('FechaInscripción')),
            'Estado de la partida' => $g('Estado de la Partida'),
        ],
        'Datos del esposo' => [
            'Nombre'           => $g('NombreEsposo'),
            'Primer apellido'  => $g('PrimerApellidoEsposo'),
            'Segundo apellido' => $g('SegundoApellidoEsposo'),
            'Edad'             => $g('EdadEsposo'),
            'DUI'              => $g('DUI_Esposo'),
            'Domicilio'        => $g('DomicilioEsposo'),
            'Lugar nacimiento' => $g('LugarNacimientoEsposo'),
        ],
        'Datos de la esposa' => [
            'Nombre'           => $g('NombreEsposa'),
            'Primer apellido'  => $g('PrimerApellidoEsposa'),
            'Segundo apellido' => $g('SegundoApellidoEsposa'),
            'Edad'             => $g('EdadEsposa'),
            'DUI'              => $g('DUI_Esposa'),
            'Domicilio'        => $g('DomicilioEsposa'),
            'Lugar nacimiento' => $g('LugarNacimientoEsposa'),
        ],
        'Matrimonio disuelto' => [
            'Fecha de matrimonio' => $fec($g('FechaMatrimonio')),
            'Lugar de matrimonio' => $g('LugarMatrimonio'),
            'N° de hijos'         => $g('NumHij'),
        ],
        'Sentencia de divorcio' => [
            'Fecha de sentencia'    => $fec($g('FechaSentencia')),
            'Fecha de ejecutoria'   => $fec($g('FechaEjecutoria')),
            'Causa del divorcio'    => $g('CausaDivorcio') ?: $g('CausalDivorcio'),
            'N° de oficio'          => $g('NumeroOficio'),
            'Fecha de oficio'       => $fec($g('FechaOficio')),
            'Sala / tribunal'       => $g('Sala'),
            'Funcionario / Notario' => $g('FuncionarioNotario'),
            'Cargo'                 => $g('Cargo'),
        ],
        'Observaciones y legal' => [
            'Observaciones'   => $g('Observaciones'),
            'Marginaciones'   => $g('Marginaciones'),
            'Jefe Depto. REF' => $g('JefeDeptoREF'),
            'Validada por'    => $g('ValidadaPor'),
        ],
    ];
@endphp

@section('title', 'Partida de Divorcio ' . $p->id)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-file-contract mr-2"></i>Partida de Divorcio</h1>
        <div>
            <a href="{{ route('divorcio.certificar', $p->id) }}" class="btn btn-success"><i class="fas fa-stamp"></i> Certificar</a>
            <a href="{{ route('divorcio.pdf', $p->id) }}" target="_blank" class="btn btn-danger"><i class="fas fa-file-pdf"></i> PDF</a>
            <a href="{{ route('divorcio.index') }}" class="btn btn-default"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>
    </div>
@stop

@section('content')
    <div class="callout callout-primary">
        <h4 class="mb-0">{{ $esposo }} &nbsp;<i class="fas fa-unlink text-muted"></i>&nbsp; {{ $esposa }}</h4>
        <small class="text-muted">
            Partida {{ $g('IdMunicipio') }}-{{ $g('IdLibro') }}-{{ $g('Tomo') }}-{{ $g('IdPartida') }}{{ $g('Item') ? '/'.$g('Item') : '' }}
        </small>
    </div>

    <div class="row">
        @foreach($grupos as $titulo => $campos)
            <div class="col-md-6">
                <div class="card card-outline card-primary">
                    <div class="card-header py-2"><h3 class="card-title">{{ $titulo }}</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <tbody>
                            @foreach($campos as $label => $val)
                                <tr><th style="width:40%">{{ $label }}</th><td>{{ $v($val) }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@stop
