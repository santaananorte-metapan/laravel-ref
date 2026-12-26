@php
    use Carbon\Carbon;
    $g   = fn($k) => $p->{$k} ?? null;
    $v   = fn($val) => ($val === null || $val === '') ? '—' : e($val);
    $fec = function ($val) { if (!$val) return '—'; try { return Carbon::parse($val)->format('d/m/Y'); } catch (\Throwable $e) { return e($val); } };
    $esposo = trim(($g('NombreEsposo') ?? '') . ' ' . ($g('PrimerApellidoEsposo') ?? '') . ' ' . ($g('SegundoApellidoEsposo') ?? '')) ?: '—';
    $esposa = trim(($g('NombreEsposa') ?? '') . ' ' . ($g('PrimerApellidoEsposa') ?? '') . ' ' . ($g('SegundoApellidoEsposa') ?? '')) ?: '—';

    $grupos = [
        'Datos de la partida' => [
            'Municipio'            => $municipio ? ($municipio . ' (' . $g('IdMunicipio') . ')') : $g('IdMunicipio'),
            'Libro'                => $g('IdLibro'),
            'Tomo'                 => $g('Tomo'),
            'N° Partida'           => $g('IdPartida') . ($g('Item') ? ' / ' . $g('Item') : ''),
            'Fecha de inscripción' => $fec($g('FechaInscripción')),
        ],
        'Datos del esposo' => [
            'Nombre'           => $g('NombreEsposo'),
            'Primer apellido'  => $g('PrimerApellidoEsposo'),
            'Segundo apellido' => $g('SegundoApellidoEsposo'),
            'Edad'             => $g('EdadEsposo'),
            'DUI'              => $g('DUI_Esposo'),
            'Domicilio'        => $g('DomicilioEsposo'),
        ],
        'Datos de la esposa' => [
            'Nombre'           => $g('NombreEsposa'),
            'Primer apellido'  => $g('PrimerApellidoEsposa'),
            'Segundo apellido' => $g('SegundoApellidoEsposa'),
            'Edad'             => $g('EdadEsposa'),
            'DUI'              => $g('DUI_Esposa'),
            'Domicilio'        => $g('DomicilioEsposa'),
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
            'Sala / tribunal'       => $g('Sala'),
            'Funcionario / Notario' => $g('FuncionarioNotario'),
            'Cargo'                 => $g('Cargo'),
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
    <div class="titulo"><h1>Registro del Estado Familiar</h1></div>
    <div class="sub">Partida de Divorcio &middot; {{ $g('IdMunicipio') }}-{{ $g('IdLibro') }}-{{ $g('Tomo') }}-{{ $g('IdPartida') }}{{ $g('Item') ? '/'.$g('Item') : '' }}</div>

    <div class="nombre">{{ $esposo }} &nbsp;|&nbsp; {{ $esposa }}</div>

    @foreach($grupos as $titulo => $campos)
        <h2>{{ $titulo }}</h2>
        <table class="datos">
            @foreach(array_chunk(array_keys($grupos[$titulo]), 2) as $par)
                <tr>
                    @foreach($par as $label)
                        <td class="lbl">{{ $label }}</td>
                        <td>{!! $v($grupos[$titulo][$label]) !!}</td>
                    @endforeach
                    @if(count($par) === 1)<td class="lbl"></td><td></td>@endif
                </tr>
            @endforeach
        </table>
    @endforeach

    <div class="pie">Documento generado por el sistema REF el {{ \Carbon\Carbon::now()->format('d/m/Y h:i A') }}. Copia de consulta sin valor legal.</div>
</body>
</html>
