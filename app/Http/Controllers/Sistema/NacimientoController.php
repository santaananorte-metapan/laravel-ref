<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Nacimiento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\ExcelExport;
use Carbon\Carbon;
use Mpdf\Mpdf;

class NacimientoController extends Controller
{
    private string $tabla = 'PARTIDA DE NACIMIENTO';

    /** Pantalla principal: filtros + contenedor de la tabla (AJAX). */
    public function index()
    {
        $municipios = DB::table('MUNICIPIO')->orderBy('Municipio')->get(['IdMunicipio', 'Municipio']);
        $total = DB::table($this->tabla)->count();

        return view('admin.partidas.nacimiento.index', compact('municipios', 'total'));
    }

    /** Construye el query con los filtros recibidos. */
    private function construirQuery(Request $r)
    {
        $q = DB::table($this->tabla . ' as n')
            ->leftJoin('MUNICIPIO as m', 'n.IdMunicipio', '=', 'm.IdMunicipio');

        if ($r->filled('q')) {
            $palabras = preg_split('/\s+/', trim($r->input('q')));
            foreach ($palabras as $w) {
                if ($w === '') continue;
                $like = '%' . $w . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('n.Nombre', 'like', $like)
                        ->orWhere('n.PrimerApellido', 'like', $like)
                        ->orWhere('n.SegundoApellido', 'like', $like);
                });
            }
        }
        if ($r->filled('municipio')) $q->where('n.IdMunicipio', $r->input('municipio'));
        if ($r->filled('anio'))      $q->whereYear('n.FechaNacimiento', $r->input('anio'));
        if ($r->filled('sexo')) {
            $map = ['masc' => ['V', 'M'], 'fem' => ['H', 'F']];
            $vals = $map[$r->input('sexo')] ?? [$r->input('sexo')];
            $q->whereIn('n.Sexo', $vals);
        }
        if ($r->filled('partida'))   $q->where('n.IdPartida', $r->input('partida'));

        return $q;
    }

    /** Parcial de la tabla paginada (cargada por AJAX). */
    public function tabla(Request $r)
    {
        $datos = $this->construirQuery($r)
            ->select(
                'n.id', 'n.IdMunicipio', 'n.IdLibro', 'n.Tomo', 'n.IdPartida', 'n.Item',
                'n.Nombre', 'n.PrimerApellido', 'n.SegundoApellido', 'n.Sexo',
                'n.FechaNacimiento', 'n.FechaInscripción as FechaInscripcion', 'm.Municipio'
            )
            ->orderByRaw('`n`.`FechaNacimiento` IS NULL, `n`.`FechaNacimiento` DESC')
            ->orderBy('n.id', 'desc')
            ->paginate(25)
            ->withQueryString();

        return view('admin.partidas.nacimiento.tabla', compact('datos'));
    }

    /** Exporta el listado filtrado a Excel. */
    public function excel(Request $r)
    {
        $f = fn($v) => $v ? Carbon::parse($v)->format('d/m/Y') : '';

        $rows = $this->construirQuery($r)
            ->select(
                'n.IdMunicipio', 'n.IdLibro', 'n.Tomo', 'n.IdPartida', 'n.Item',
                'n.Nombre', 'n.PrimerApellido', 'n.SegundoApellido', 'n.Sexo',
                'n.FechaNacimiento', 'n.LugarNacimiento', 'n.Madre', 'n.Padre',
                'n.FechaInscripción as FechaInscripcion', 'm.Municipio'
            )
            ->orderByRaw('`n`.`FechaNacimiento` IS NULL, `n`.`FechaNacimiento` DESC')
            ->orderBy('n.id', 'desc')
            ->limit(ExcelExport::MAX_FILAS)
            ->get()
            ->map(fn($d) => [
                "{$d->IdMunicipio}-{$d->IdLibro}-{$d->Tomo}-{$d->IdPartida}" . ($d->Item ? "/{$d->Item}" : ''),
                $d->Nombre, $d->PrimerApellido, $d->SegundoApellido, $d->Sexo,
                $f($d->FechaNacimiento), $d->LugarNacimiento, $d->Municipio,
                $d->Madre, $d->Padre, $f($d->FechaInscripcion),
            ]);

        $headers = ['Partida', 'Nombre', 'Primer apellido', 'Segundo apellido', 'Sexo',
            'Fecha nacimiento', 'Lugar nacimiento', 'Municipio', 'Madre', 'Padre', 'Fecha inscripción'];

        return ExcelExport::fromRows($headers, $rows, 'Nacimientos', 'nacimientos.xlsx', $this->construirQuery($r)->count());
    }

    /** Detalle completo de una partida. */
    public function show($id)
    {
        $p = Nacimiento::findOrFail($id);
        $municipio = DB::table('MUNICIPIO')->where('IdMunicipio', $p->IdMunicipio)->value('Municipio');

        return view('admin.partidas.nacimiento.detalle', compact('p', 'municipio'));
    }

    /** PDF del detalle (mpdf). */
    public function pdf($id)
    {
        $p = Nacimiento::findOrFail($id);
        $municipio = DB::table('MUNICIPIO')->where('IdMunicipio', $p->IdMunicipio)->value('Municipio');

        $html = view('admin.partidas.nacimiento.pdf', compact('p', 'municipio'))->render();

        $mpdf = new Mpdf([
            'format'        => 'Letter',
            'margin_top'    => 16,
            'margin_bottom' => 16,
            'margin_left'   => 16,
            'margin_right'  => 16,
        ]);
        $mpdf->SetTitle('Partida de Nacimiento ' . $id);
        $mpdf->WriteHTML($html);

        $nombre = 'partida-nacimiento-' . $id . '.pdf';

        return response($mpdf->Output($nombre, 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nombre . '"',
        ]);
    }
}
