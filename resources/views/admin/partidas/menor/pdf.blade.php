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
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVuSans, sans-serif; font-size: 11px; color: #222; }
        h1 { color: #0a53be; font-size: 16px; margin: 0 0 2px; }
        .sub { color: #666; font-size: 10px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cfd8e3; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #eef3fb; color: #0a53be; width: 32%; font-weight: bold; }
        .foot { margin-top: 18px; font-size: 9px; color: #999; text-align: center; }
    </style>
</head>
<body>
    <h1>Partida de {{ $cfg['titulo'] }}</h1>
    <div class="sub">
        {{ $titulo }} · Partida {{ $p->IdMunicipio }}-{{ $p->IdLibro }}-{{ $p->Tomo }}-{{ $p->IdPartida }}{{ $p->Item ? '/'.$p->Item : '' }}
        @if($municipio) · {{ $municipio }} @endif
    </div>

    <table>
        <tbody>
        @foreach($campos as $label => $val)
            <tr><th>{{ $label }}</th><td>{{ $val }}</td></tr>
        @endforeach
        </tbody>
    </table>

    <div class="foot">Copia de consulta sin valor legal · Generado el {{ now()->format('d/m/Y H:i') }}</div>
</body>
</html>
