@php
    use Carbon\Carbon;
    $g   = fn($k) => $p->{$k} ?? null;
    $v   = fn($val) => ($val === null || $val === '') ? '—' : e($val);
    $fec = function ($val) { if (!$val) return '—'; try { return Carbon::parse($val)->format('d/m/Y'); } catch (\Throwable $e) { return e($val); } };
    $hora = function ($val) { if (!$val) return '—'; try { return Carbon::parse($val)->format('h:i A'); } catch (\Throwable $e) { return e($val); } };
    $novio = trim(($g('NombreNovio') ?? '') . ' ' . ($g('PrimerApellidoNovio') ?? '') . ' ' . ($g('SegundoApellidoNovio') ?? '')) ?: '—';
    $novia = trim(($g('NombreNovia') ?? '') . ' ' . ($g('PrimerApellidoNovia') ?? '') . ' ' . ($g('SegundoApellidoNovia') ?? '')) ?: '—';

    $grupos = [
        'Datos de la partida' => [
            'Municipio'            => $municipio ? ($municipio . ' (' . $g('IdMunicipio') . ')') : $g('IdMunicipio'),
            'Libro'               => $g('IdLibro'),
            'Tomo'                => $g('Tomo'),
            'N° Partida'          => $g('IdPartida') . ($g('Item') ? ' / ' . $g('Item') : ''),
            'Fecha de matrimonio' => $fec($g('FechaMatrimonio')),
            'Hora de matrimonio'  => $hora($g('HoraMatrimonio')),
            'Lugar de matrimonio' => $g('LugarMatrimonio'),
            'Fecha de inscripción'=> $fec($g('FechaInscripción')),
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
            'Apellido que usará'=> $g('ApellidoQueUsaraLaContrayente'),
        ],
        'Padres del novio' => [
            'Padre'     => $g('PadreNovio'),
            'Madre'     => $g('MadreNovio'),
            'Domicilio' => $g('DomicilioPadresNovio'),
        ],
        'Padres de la novia' => [
            'Padre'     => $g('PadreNovia'),
            'Madre'     => $g('MadreNovia'),
            'Domicilio' => $g('DomicilioPadresNovia'),
        ],
        'Testigos' => [
            'Testigo 1'     => $g('NombreTestigo_1'),
            'DUI testigo 1' => $g('DUI_Testigo1'),
            'Testigo 2'     => $g('NombreTestigo_2'),
            'DUI testigo 2' => $g('DUI_Testigo2'),
        ],
        'Acto y legal' => [
            'Funcionario / Notario' => $g('FuncionarioNotario'),
            'Cargo'                 => $g('Cargo'),
            'Observaciones'         => $g('Observaciones'),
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
        .nombre { font-size: 13px; font-weight: bold; margin: 10px 0 2px; text-align: center; }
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
    <div class="sub">Partida de Matrimonio &middot; {{ $g('IdMunicipio') }}-{{ $g('IdLibro') }}-{{ $g('Tomo') }}-{{ $g('IdPartida') }}{{ $g('Item') ? '/'.$g('Item') : '' }}</div>

    <div class="nombre">{{ $novio }} &nbsp;&amp;&nbsp; {{ $novia }}</div>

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
