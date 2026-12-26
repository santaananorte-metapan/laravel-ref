<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Defuncion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\ExcelExport;
use Carbon\Carbon;
use Mpdf\Mpdf;

class DefuncionController extends Controller
{
    private string $tabla = 'partida de defuncion';

    public function index()
    {
        $municipios = DB::table('municipio')->orderBy('Municipio')->get(['IdMunicipio', 'Municipio']);
        $total = DB::table($this->tabla)->count();

        return view('admin.partidas.defuncion.index', compact('municipios', 'total'));
    }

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
                    $sub->where('n.Nombre', 'like', $like)
                        ->orWhere('n.PrimerApellido', 'like', $like)
                        ->orWhere('n.SegundoApellido', 'like', $like);
                });
            }
        }
        if ($r->filled('municipio')) $q->where('n.IdMunicipio', $r->input('municipio'));
        if ($r->filled('anio'))      $q->whereYear('n.FechaFallecimiento', $r->input('anio'));
        if ($r->filled('sexo')) {
            $map = ['masc' => ['V', 'M'], 'fem' => ['H', 'F']];
            $q->whereIn('n.Sexo', $map[$r->input('sexo')] ?? [$r->input('sexo')]);
        }
        if ($r->filled('partida'))   $q->where('n.IdPartida', $r->input('partida'));

        return $q;
    }

    public function tabla(Request $r)
    {
        $datos = $this->construirQuery($r)
            ->select(
                'n.id', 'n.IdMunicipio', 'n.IdLibro', 'n.Tomo', 'n.IdPartida', 'n.Item',
                'n.Nombre', 'n.PrimerApellido', 'n.SegundoApellido', 'n.Sexo', 'n.Edad',
                'n.FechaFallecimiento', 'n.FechaInscripción as FechaInscripcion', 'm.Municipio'
            )
            ->orderByRaw('`n`.`FechaFallecimiento` IS NULL, `n`.`FechaFallecimiento` DESC')
            ->orderBy('n.id', 'desc')
            ->paginate(25)
            ->withQueryString();

        return view('admin.partidas.defuncion.tabla', compact('datos'));
    }

    public function excel(Request $r)
    {
        $f = fn($v) => $v ? Carbon::parse($v)->format('d/m/Y') : '';

        $rows = $this->construirQuery($r)
            ->select(
                'n.IdMunicipio', 'n.IdLibro', 'n.Tomo', 'n.IdPartida', 'n.Item',
                'n.Nombre', 'n.PrimerApellido', 'n.SegundoApellido', 'n.Sexo', 'n.Edad',
                'n.FechaFallecimiento', 'n.LugarFallecimiento', 'n.Motivo',
                'n.FechaInscripción as FechaInscripcion', 'm.Municipio'
            )
            ->orderByRaw('`n`.`FechaFallecimiento` IS NULL, `n`.`FechaFallecimiento` DESC')
            ->orderBy('n.id', 'desc')
            ->limit(ExcelExport::MAX_FILAS)
            ->get()
            ->map(fn($d) => [
                "{$d->IdMunicipio}-{$d->IdLibro}-{$d->Tomo}-{$d->IdPartida}" . ($d->Item ? "/{$d->Item}" : ''),
                trim("{$d->Nombre} {$d->PrimerApellido} {$d->SegundoApellido}"),
                $d->Sexo, $d->Edad, $f($d->FechaFallecimiento), $d->LugarFallecimiento,
                $d->Motivo, $d->Municipio, $f($d->FechaInscripcion),
            ]);

        $headers = ['Partida', 'Nombre del fallecido', 'Sexo', 'Edad', 'Fecha defunción',
            'Lugar defunción', 'Motivo', 'Municipio', 'Fecha inscripción'];

        return ExcelExport::fromRows($headers, $rows, 'Defunciones', 'defunciones.xlsx');
    }

    public function show($id)
    {
        $p = Defuncion::findOrFail($id);
        $municipio = DB::table('municipio')->where('IdMunicipio', $p->IdMunicipio)->value('Municipio');

        return view('admin.partidas.defuncion.detalle', compact('p', 'municipio'));
    }

    public function pdf($id)
    {
        $p = Defuncion::findOrFail($id);
        $municipio = DB::table('municipio')->where('IdMunicipio', $p->IdMunicipio)->value('Municipio');

        $html = view('admin.partidas.defuncion.pdf', compact('p', 'municipio'))->render();

        $mpdf = new Mpdf([
            'format' => 'Letter', 'margin_top' => 16, 'margin_bottom' => 16,
            'margin_left' => 16, 'margin_right' => 16,
        ]);
        $mpdf->SetTitle('Partida de Defunción ' . $id);
        $mpdf->WriteHTML($html);

        $nombre = 'partida-defuncion-' . $id . '.pdf';

        return response($mpdf->Output($nombre, 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nombre . '"',
        ]);
    }
}
