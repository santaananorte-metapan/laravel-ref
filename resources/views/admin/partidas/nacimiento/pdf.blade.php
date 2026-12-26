@php
    use Carbon\Carbon;
    $g   = fn($k) => $p->{$k} ?? null;
    $v   = fn($val) => ($val === null || $val === '') ? '—' : e($val);
    $fec = function ($val) { if (!$val) return '—'; try { return Carbon::parse($val)->format('d/m/Y'); } catch (\Throwable $e) { return e($val); } };
    $hora = function ($val) { if (!$val) return '—'; try { return Carbon::parse($val)->format('h:i A'); } catch (\Throwable $e) { return e($val); } };
    $nombreCompleto = trim(($g('Nombre') ?? '') . ' ' . ($g('PrimerApellido') ?? '') . ' ' . ($g('SegundoApellido') ?? '')) ?: 'Sin nombre';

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
        'Datos del inscrito' => [
            'Nombre'              => $g('Nombre'),
            'Primer apellido'     => $g('PrimerApellido'),
            'Segundo apellido'    => $g('SegundoApellido'),
            'Sexo'                => $g('Sexo'),
            'Fecha de nacimiento' => $fec($g('FechaNacimiento')),
            'Hora de nacimiento'  => $hora($g('HoraNacimiento')),
            'Lugar de nacimiento' => $g('LugarNacimiento'),
            'DUI'                 => $g('DUI'),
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
            'Expedida en' => $g('ExpedidaEn'),
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #222; }
        .titulo { text-align: center; border-bottom: 2px solid #0a53be; padding-bottom: 6px; margin-bottom: 4px; }
        .titulo h1 { font-size: 16px; margin: 0; color: #0a53be; }
        .sub { text-align: center; color: #666; font-size: 10px; margin-bottom: 12px; }
        .nombre { font-size: 14px; font-weight: bold; margin: 10px 0 2px; }
        h2 { font-size: 12px; background: #0a53be; color: #fff; padding: 4px 6px; margin: 12px 0 0; }
        table.datos { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        table.datos td { border: 1px solid #ccc; padding: 3px 6px; vertical-align: top; }
        table.datos td.lbl { background: #f2f4f8; font-weight: bold; width: 22%; }
        .pie { margin-top: 20px; font-size: 9px; color: #888; text-align: center; border-top: 1px solid #ccc; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="titulo">
        <h1>Registro del Estado Familiar</h1>
    </div>
    <div class="sub">Partida de Nacimiento &middot; {{ $g('IdMunicipio') }}-{{ $g('IdLibro') }}-{{ $g('Tomo') }}-{{ $g('IdPartida') }}{{ $g('Item') ? '/'.$g('Item') : '' }}</div>

    <div class="nombre">{{ $nombreCompleto }}</div>

    @foreach($grupos as $titulo => $campos)
        <h2>{{ $titulo }}</h2>
        <table class="datos">
            @foreach(array_chunk(array_keys($grupos[$titulo]), 2) as $par)
                <tr>
                    @foreach($par as $label)
                        <td class="lbl">{{ $label }}</td>
                        <td>{!! $v($grupos[$titulo][$label]) !!}</td>
                    @endforeach
                    @if(count($par) === 1)
                        <td class="lbl"></td><td></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endforeach

    <div class="pie">
        Documento generado por el sistema REF el {{ \Carbon\Carbon::now()->format('d/m/Y h:i A') }}.
        Copia de consulta sin valor legal.
    </div>
</body>
</html>
