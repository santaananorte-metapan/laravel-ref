@extends('adminlte::page')

@php
    use Carbon\Carbon;

    $g   = fn($k) => $p->{$k} ?? null;
    $v   = fn($val) => ($val === null || $val === '') ? '—' : $val;
    $fec = function ($val) {
        if (!$val) return '—';
        try { return Carbon::parse($val)->format('d/m/Y'); } catch (\Throwable $e) { return $val; }
    };
    $hora = function ($val) {
        if (!$val) return '—';
        try { return Carbon::parse($val)->format('h:i A'); } catch (\Throwable $e) { return $val; }
    };

    $nombreCompleto = trim(($g('Nombre') ?? '') . ' ' . ($g('PrimerApellido') ?? '') . ' ' . ($g('SegundoApellido') ?? '')) ?: 'Sin nombre';

    // Grupos: [ etiqueta => valor ]
    $grupos = [
        'Datos de la partida' => [
            'Municipio'            => $municipio ? ($municipio . ' (' . $g('IdMunicipio') . ')') : $g('IdMunicipio'),
            'Libro'               => $g('IdLibro'),
            'Tomo'                => $g('Tomo'),
            'N° Partida'          => $g('IdPartida') . ($g('Item') ? ' / ' . $g('Item') : ''),
            'Folio'               => $g('Folio'),
            'Fecha de inscripción'=> $fec($g('FechaInscripción')),
            'Estado de la partida'=> $g('Estado de la Partida'),
            'Fecha digitada'      => $fec($g('FechaDigitada')),
        ],
        'Datos del inscrito' => [
            'Nombre'            => $g('Nombre'),
            'Primer apellido'   => $g('PrimerApellido'),
            'Segundo apellido'  => $g('SegundoApellido'),
            'Sexo'              => $g('Sexo'),
            'Fecha de nacimiento' => $fec($g('FechaNacimiento')),
            'Hora de nacimiento'  => $hora($g('HoraNacimiento')),
            'Lugar de nacimiento' => $g('LugarNacimiento'),
            'Área'              => $g('Area'),
            'DUI'               => $g('DUI'),
            'Peso al nacer'     => $g('PesoNac'),
            'Talla al nacer'    => $g('TallaNac'),
        ],
        'Datos de la madre' => [
            'Nombre'           => $g('Madre'),
            'Primer apellido'  => $g('PrimerApellidodelaMadre'),
            'Segundo apellido' => $g('SegundoApellidodelaMadre'),
            'DUI'              => $g('DUI_Madre'),
            'Edad'             => $g('EdadMadre'),
            'Origen'           => $g('OrigenDeLaMadre'),
            'Domicilio'        => $g('DomicilioMadre'),
        ],
        'Datos del padre' => [
            'Nombre'           => $g('Padre'),
            'Primer apellido'  => $g('PrimerApellidodelPadre'),
            'Segundo apellido' => $g('SegundoApellidodelPadre'),
            'DUI'              => $g('DUI_Padre'),
            'Edad'             => $g('EdadPadre'),
            'Origen'           => $g('OrigenDeLPadre'),
            'Domicilio'        => $g('DomicilioPadre'),
        ],
        'Informante' => [
            'Nombre'      => $g('Informante'),
            'DUI'         => $g('DUI_Informante'),
            'Parentesco'  => $g('ParentescoInformante'),
            'Edad'        => $g('EdadInformante'),
            'Expedida en' => $g('ExpedidaEn'),
        ],
        'Observaciones y legal' => [
            'Observaciones'   => $g('Observaciones'),
            'Marginaciones'   => $g('Marginaciones'),
            'Enmendado'       => $g('Enmendado'),
            'Jefe Depto. REF' => $g('JefeDeptoREF'),
            'Confrontada por' => $g('ConfrontadaPor'),
            'Validada por'    => $g('ValidadaPor'),
        ],
    ];
@endphp

@section('title', 'Partida de Nacimiento ' . $p->id)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-baby mr-2"></i>Partida de Nacimiento</h1>
        <div>
            <a href="{{ route('nacimiento.certificar', $p->id) }}" class="btn btn-success">
                <i class="fas fa-stamp"></i> Certificar
            </a>
            <a href="{{ route('nacimiento.pdf', $p->id) }}" target="_blank" class="btn btn-danger">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
            <a href="{{ route('nacimiento.index') }}" class="btn btn-default">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="callout callout-primary">
        <h4 class="mb-0">{{ $nombreCompleto }}</h4>
        <small class="text-muted">
            Partida {{ $g('IdMunicipio') }}-{{ $g('IdLibro') }}-{{ $g('Tomo') }}-{{ $g('IdPartida') }}{{ $g('Item') ? '/'.$g('Item') : '' }}
        </small>
    </div>

    <div class="row">
        @foreach($grupos as $titulo => $campos)
            <div class="col-md-6">
                <div class="card card-outline card-primary">
                    <div class="card-header py-2">
                        <h3 class="card-title">{{ $titulo }}</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <tbody>
                            @foreach($campos as $label => $val)
                                <tr>
                                    <th style="width:40%">{{ $label }}</th>
                                    <td>{{ $v($val) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@stop
