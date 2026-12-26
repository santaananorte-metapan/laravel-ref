@extends('adminlte::page')

@php
    use Carbon\Carbon;
    $g   = fn($k) => $p->{$k} ?? null;
    $v   = fn($val) => ($val === null || $val === '') ? '—' : $val;
    $fec = function ($val) { if (!$val) return '—'; try { return Carbon::parse($val)->format('d/m/Y'); } catch (\Throwable $e) { return $val; } };
    $hora = function ($val) { if (!$val) return '—'; try { return Carbon::parse($val)->format('h:i A'); } catch (\Throwable $e) { return $val; } };
    $nombre = trim(($g('Nombre') ?? '') . ' ' . ($g('PrimerApellido') ?? '') . ' ' . ($g('SegundoApellido') ?? '')) ?: 'Sin nombre';

    $edad = $g('Edad');
    $edadTxt = ($edad !== null && $edad !== '') ? ($edad . ' años') : (($g('EdadMeses')) ? $g('EdadMeses') . ' meses' : (($g('Edaddias')) ? $g('Edaddias') . ' días' : '—'));

    $grupos = [
        'Datos de la partida' => [
            'Municipio'             => $municipio ? ($municipio . ' (' . $g('IdMunicipio') . ')') : $g('IdMunicipio'),
            'Libro'                 => $g('IdLibro'),
            'Tomo'                  => $g('Tomo'),
            'N° Partida'            => $g('IdPartida') . ($g('Item') ? ' / ' . $g('Item') : ''),
            'Folio'                 => $g('Folio'),
            'Fecha de inscripción'  => $fec($g('FechaInscripción')),
            'Estado de la partida'  => $g('Estado de la Partida'),
        ],
        'Datos del fallecido' => [
            'Nombre'              => $g('Nombre'),
            'Primer apellido'     => $g('PrimerApellido'),
            'Segundo apellido'    => $g('SegundoApellido'),
            'Sexo'                => $g('Sexo'),
            'Edad'                => $edadTxt,
            'DUI'                 => $g('DUI'),
            'Lugar de nacimiento' => $g('LugarNacimiento'),
            'Domicilio'           => $g('Domicilio'),
        ],
        'Fallecimiento' => [
            'Fecha de fallecimiento' => $fec($g('FechaFallecimiento')),
            'Hora de fallecimiento'  => $hora($g('HoraFallecimiento')),
            'Lugar de fallecimiento' => $g('LugarFallecimiento'),
            'Motivo / causa'         => $g('Motivo') ?: $g('CausasMuerte'),
            'Médico'                 => $g('NombreDelMedico'),
            'Sentencia judicial'     => $g('SentenciaJudicial'),
        ],
        'Padres' => [
            'Padre'     => trim(($g('Padre') ?? '').' '.($g('PrimerApellidodelPadre') ?? '').' '.($g('SegundoApellidodelPadre') ?? '')),
            'Madre'     => trim(($g('Madre') ?? '').' '.($g('PrimerApellidodelaMadre') ?? '').' '.($g('SegundoApellidodelaMadre') ?? '')),
            'Domicilio padres' => $g('DomicilioPadres'),
            'Cónyuge'   => $g('Cónyuge'),
        ],
        'Informante' => [
            'Nombre'     => $g('Informante'),
            'DUI'        => $g('DUI_Informante'),
            'Parentesco' => $g('ParentescoInformante'),
        ],
        'Observaciones y legal' => [
            'Observaciones'   => $g('Observaciones'),
            'Marginaciones'   => $g('Marginaciones'),
            'Jefe Depto. REF' => $g('JefeDeptoREF'),
            'Validada por'    => $g('ValidadaPor'),
        ],
    ];
@endphp

@section('title', 'Partida de Defunción ' . $p->id)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-cross mr-2"></i>Partida de Defunción</h1>
        <div>
            <a href="{{ route('defuncion.certificar', $p->id) }}" class="btn btn-success"><i class="fas fa-stamp"></i> Certificar</a>
            <a href="{{ route('defuncion.pdf', $p->id) }}" target="_blank" class="btn btn-danger"><i class="fas fa-file-pdf"></i> PDF</a>
            <a href="{{ route('defuncion.index') }}" class="btn btn-default"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>
    </div>
@stop

@section('content')
    <div class="callout callout-primary">
        <h4 class="mb-0">{{ $nombre }}</h4>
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
