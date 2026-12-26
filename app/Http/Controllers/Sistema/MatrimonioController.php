<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Matrimonio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\ExcelExport;
use Carbon\Carbon;
use Mpdf\Mpdf;

class MatrimonioController extends Controller
{
    private string $tabla = 'partida de matrimonio';

    /** Pantalla principal: filtros + contenedor de la tabla (AJAX). */
    public function index()
    {
        $municipios = DB::table('municipio')->orderBy('Municipio')->get(['IdMunicipio', 'Municipio']);
        $total = DB::table($this->tabla)->count();

        return view('admin.partidas.matrimonio.index', compact('municipios', 'total'));
    }

    /** Construye el query con los filtros recibidos. */
    private function construirQuery(Request $r)
    {
        $q = DB::table($this->tabla . ' as n')
            ->leftJoin('municipio as m', 'n.IdMunicipio', '=', 'm.IdMunicipio');

        if ($r->filled('q')) {
            $palabras = preg_split('/\s+/', trim($r->input('q')));
            foreach ($palabras as $w) {
                if ($w === '') continue;
                $like = '%' . $w . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('n.NombreNovio', 'like', $like)
                        ->orWhere('n.PrimerApellidoNovio', 'like', $like)
                        ->orWhere('n.SegundoApellidoNovio', 'like', $like)
                        ->orWhere('n.NombreNovia', 'like', $like)
                        ->orWhere('n.PrimerApellidoNovia', 'like', $like)
                        ->orWhere('n.SegundoApellidoNovia', 'like', $like);
                });
            }
        }
        if ($r->filled('municipio')) $q->where('n.IdMunicipio', $r->input('municipio'));
        if ($r->filled('anio'))      $q->whereYear('n.FechaMatrimonio', $r->input('anio'));
        if ($r->filled('partida'))   $q->where('n.IdPartida', $r->input('partida'));

        return $q;
    }

    /** Parcial de la tabla paginada (cargada por AJAX). */
    public function tabla(Request $r)
    {
        $datos = $this->construirQuery($r)
            ->select(
                'n.id', 'n.IdMunicipio', 'n.IdLibro', 'n.Tomo', 'n.IdPartida', 'n.Item',
                'n.NombreNovio', 'n.PrimerApellidoNovio', 'n.SegundoApellidoNovio',
                'n.NombreNovia', 'n.PrimerApellidoNovia', 'n.SegundoApellidoNovia',
                'n.FechaMatrimonio', 'n.FechaInscripción as FechaInscripcion', 'm.Municipio'
            )
            ->orderByRaw('`n`.`FechaMatrimonio` IS NULL, `n`.`FechaMatrimonio` DESC')
            ->orderBy('n.id', 'desc')
            ->paginate(25)
            ->withQueryString();

        return view('admin.partidas.matrimonio.tabla', compact('datos'));
    }

    /** Exporta el listado filtrado a Excel. */
    public function excel(Request $r)
    {
        $f = fn($v) => $v ? Carbon::parse($v)->format('d/m/Y') : '';

        $rows = $this->construirQuery($r)
            ->select(
                'n.IdMunicipio', 'n.IdLibro', 'n.Tomo', 'n.IdPartida', 'n.Item',
                'n.NombreNovio', 'n.PrimerApellidoNovio', 'n.SegundoApellidoNovio',
                'n.NombreNovia', 'n.PrimerApellidoNovia', 'n.SegundoApellidoNovia',
                'n.FechaMatrimonio', 'n.LugarMatrimonio',
                'n.FechaInscripción as FechaInscripcion', 'm.Municipio'
            )
            ->orderByRaw('`n`.`FechaMatrimonio` IS NULL, `n`.`FechaMatrimonio` DESC')
            ->orderBy('n.id', 'desc')
            ->limit(ExcelExport::MAX_FILAS)
            ->get()
            ->map(fn($d) => [
                "{$d->IdMunicipio}-{$d->IdLibro}-{$d->Tomo}-{$d->IdPartida}" . ($d->Item ? "/{$d->Item}" : ''),
                trim("{$d->NombreNovio} {$d->PrimerApellidoNovio} {$d->SegundoApellidoNovio}"),
                trim("{$d->NombreNovia} {$d->PrimerApellidoNovia} {$d->SegundoApellidoNovia}"),
                $f($d->FechaMatrimonio), $d->LugarMatrimonio, $d->Municipio, $f($d->FechaInscripcion),
            ]);

        $headers = ['Partida', 'Novio', 'Novia', 'Fecha matrimonio', 'Lugar matrimonio', 'Municipio', 'Fecha inscripción'];

        return ExcelExport::fromRows($headers, $rows, 'Matrimonios', 'matrimonios.xlsx');
    }

    /** Detalle completo de una partida. */
    public function show($id)
    {
        $p = Matrimonio::findOrFail($id);
        $municipio = DB::table('municipio')->where('IdMunicipio', $p->IdMunicipio)->value('Municipio');

        return view('admin.partidas.matrimonio.detalle', compact('p', 'municipio'));
    }

    /** PDF del detalle (mpdf). */
    public function pdf($id)
    {
        $p = Matrimonio::findOrFail($id);
        $municipio = DB::table('municipio')->where('IdMunicipio', $p->IdMunicipio)->value('Municipio');

        $html = view('admin.partidas.matrimonio.pdf', compact('p', 'municipio'))->render();

        $mpdf = new Mpdf([
            'format'        => 'Letter',
            'margin_top'    => 16,
            'margin_bottom' => 16,
            'margin_left'   => 16,
            'margin_right'  => 16,
        ]);
        $mpdf->SetTitle('Partida de Matrimonio ' . $id);
        $mpdf->WriteHTML($html);

        $nombre = 'partida-matrimonio-' . $id . '.pdf';

        return response($mpdf->Output($nombre, 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nombre . '"',
        ]);
    }
}
