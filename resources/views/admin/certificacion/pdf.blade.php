@php use App\Support\Certificacion\Certificacion as C; $anio = $c->anioLibro(); $dia = $hoy->day; @endphp
<style>
    body { font-family: dejavuserif; font-size: 10.5pt; }
    p { text-align: justify; line-height: 1.55; }
    h2 { text-align: center; font-size: 13pt; }
    .s { font-size: 8.5pt; }
</style>
<table width="100%"><tr>
    <td width="18%"><img src="{{ public_path('images/cert-escudo.jpg') }}" height="70"></td>
    <td align="center"><b style="font-size:13pt">ALCALDÍA MUNICIPAL DE METAPÁN</b><br>Departamento de Santa Ana, El Salvador, C. A.<br><b>REGISTRO DEL ESTADO FAMILIAR</b></td>
    <td width="18%" align="right"><img src="{{ public_path('images/cert-metapan.jpg') }}" height="84"></td>
</tr></table>
<h2>CERTIFICACIÓN DE PARTIDA DE {{ mb_strtoupper($c::ACTO) }}</h2>
<p><b>{{ mb_strtoupper($d['tratamiento'] . ' ' . $d['cargo']) }}, CERTIFICA:</b> Que en el Libro de Partidas de {{ $c::ACTO }} número {{ $p->IdLibro }}, tomo {{ $p->Tomo }}@if($anio), que esta oficina llevó en el año {{ C::letras($anio) }} ({{ $anio }})@endif, a folio {{ $p->Folio }}, se encuentra asentada la partida número {{ $p->IdPartida }}{{ $p->Item && $p->Item !== 'A' ? '-' . $p->Item : '' }}, que {{ $c->esLiteral() ? 'literalmente dice:' : 'contiene los datos siguientes:' }}</p>
<p>«<b>{{ $c->titulo() }}</b> {!! nl2br(e($c->cuerpo())) !!}»</p>
@if($c->observaciones() !== '' && (! empty($d['observaciones']) || $c->mencionaCancelacion()))
    <p><b>OBSERVACIONES:</b> {!! nl2br(e($c->observaciones())) !!}</p>
@endif
@if($c->marginaciones() !== '')
    <p><b>MARGINACIONES:</b> {!! nl2br(e($c->marginaciones())) !!}</p>
@endif
@if($c->tieneMarginacion())
    <p class="s">Esta partida contiene marginación(es), no es válida sin ella(s).</p>
@endif
<p>{{ $c->esLiteral() ? 'Es conforme con su original, con el cual se confrontó.' : 'Los datos son conformes con el asiento original, con el cual se confrontaron.' }} Y para los usos que el interesado estime convenientes, se extiende la presente en la ciudad de Metapán, {{ $dia === 1 ? 'al primer día' : 'a los ' . C::letras($dia, true) . ' días' }} del mes de {{ explode(' de ', C::fechaLetras($hoy))[1] }} de {{ C::letras($hoy->year) }}.</p>
<table width="100%" style="margin-top:46px; page-break-inside:avoid"><tr>
    <td width="50%" class="s" valign="bottom">Confrontó: {{ $d['confronto'] ?? '' }}<br><br>Sello:</td>
    <td align="center">______________________________<br>{{ $d['firmante'] ?? '' }}<br>{{ $d['cargo'] }}</td>
</tr></table>
