@extends('adminlte::page')

@php
    use Carbon\Carbon;

    $g   = fn($k) => $p->{$k} ?? null;
    $v   = fn($val) => ($val === null || $val === '') ? '—' : $val;
    $fec = function ($val) { if (!$val) return '—'; try { return Carbon::parse($val)->format('d/m/Y'); } catch (\Throwable $e) { return $val; } };
    $hora = function ($val) { if (!$val) return '—'; try { return Carbon::parse($val)->format('h:i A'); } catch (\Throwable $e) { return $val; } };

    $novio = trim(($g('NombreNovio') ?? '') . ' ' . ($g('PrimerApellidoNovio') ?? '') . ' ' . ($g('SegundoApellidoNovio') ?? '')) ?: '—';
    $novia = trim(($g('NombreNovia') ?? '') . ' ' . ($g('PrimerApellidoNovia') ?? '') . ' ' . ($g('SegundoApellidoNovia') ?? '')) ?: '—';

    $grupos = [
        'Datos de la partida' => [
            'Municipio'            => $municipio ? ($municipio . ' (' . $g('IdMunicipio') . ')') : $g('IdMunicipio'),
            'Libro'               => $g('IdLibro'),
            'Tomo'                => $g('Tomo'),
            'N° Partida'          => $g('IdPartida') . ($g('Item') ? ' / ' . $g('Item') : ''),
            'Folio'               => $g('Folio'),
            'Fecha de matrimonio' => $fec($g('FechaMatrimonio')),
            'Hora de matrimonio'  => $hora($g('HoraMatrimonio')),
            'Lugar de matrimonio' => $g('LugarMatrimonio'),
            'Fecha de inscripción'=> $fec($g('FechaInscripción')),
            'Estado de la partida'=> $g('Estado de la Partida'),
        ],
        'Datos del novio' => [
            'Nombre'           => $g('NombreNovio'),
            'Primer apellido'  => $g('PrimerApellidoNovio'),
            'Segundo apellido' => $g('SegundoApellidoNovio'),
            'Edad'             => $g('EdadNovio'),
            'DUI'              => $g('DUINovio'),
            'Domicilio'        => $g('DomicilioNovio'),
            'Origen'           => $g('OrigenNovio'),
        ],
        'Datos de la novia' => [
            'Nombre'           => $g('NombreNovia'),
            'Primer apellido'  => $g('PrimerApellidoNovia'),
            'Segundo apellido' => $g('SegundoApellidoNovia'),
            'Edad'             => $g('EdadNovia'),
            'DUI'              => $g('DUINovia'),
            'Domicilio'        => $g('DomicilioNovia'),
            'Origen'           => $g('OrigenNovia'),
            'Apellido que usará' => $g('ApellidoQueUsaraLaContrayente'),
        ],
        'Padres del novio' => [
            'Padre'     => $g('PadreNovio'),
            'DUI padre' => $g('DUI_PadreNovio'),
            'Madre'     => $g('MadreNovio'),
            'DUI madre' => $g('DUI_MadreNovio'),
            'Domicilio' => $g('DomicilioPadresNovio'),
        ],
        'Padres de la novia' => [
            'Padre'     => $g('PadreNovia'),
            'DUI padre' => $g('DUI_PadreNovia'),
            'Madre'     => $g('MadreNovia'),
            'DUI madre' => $g('DUI_MadreNovia'),
            'Domicilio' => $g('DomicilioPadresNovia'),
        ],
        'Testigos' => [
            'Testigo 1'      => $g('NombreTestigo_1'),
            'DUI testigo 1'  => $g('DUI_Testigo1'),
            'Testigo 2'      => $g('NombreTestigo_2'),
            'DUI testigo 2'  => $g('DUI_Testigo2'),
        ],
        'Acto y legal' => [
            'Funcionario / Notario' => $g('FuncionarioNotario'),
            'Cargo'                 => $g('Cargo'),
            'DUI funcionario'       => $g('DUI_Funcionario'),
            'Observaciones'         => $g('Observaciones'),
            'Marginaciones'         => $g('Marginaciones'),
            'Jefe Depto. REF'       => $g('JefeDeptoREF'),
            'Validada por'          => $g('ValidadaPor'),
        ],
    ];
@endphp

@section('title', 'Partida de Matrimonio ' . $p->id)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-ring mr-2"></i>Partida de Matrimonio</h1>
        <div>
            <a href="{{ route('matrimonio.certificar', $p->id) }}" class="btn btn-success"><i class="fas fa-stamp"></i> Certificar</a>
            <a href="{{ route('matrimonio.pdf', $p->id) }}" target="_blank" class="btn btn-danger">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
            <a href="{{ route('matrimonio.index') }}" class="btn btn-default">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="callout callout-primary">
        <h4 class="mb-0">{{ $novio }} &nbsp;<i class="fas fa-heart text-danger"></i>&nbsp; {{ $novia }}</h4>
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
