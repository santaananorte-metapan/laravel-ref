<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Divorcio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\ExcelExport;
use Carbon\Carbon;
use Mpdf\Mpdf;

class DivorcioController extends Controller
{
    private string $tabla = 'partida de divorcio';

    public function index()
    {
        $municipios = DB::table('municipio')->orderBy('Municipio')->get(['IdMunicipio', 'Municipio']);
        $total = DB::table($this->tabla)->count();

        return view('admin.partidas.divorcio.index', compact('municipios', 'total'));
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
                    $sub->where('n.NombreEsposo', 'like', $like)
                        ->orWhere('n.PrimerApellidoEsposo', 'like', $like)
                        ->orWhere('n.SegundoApellidoEsposo', 'like', $like)
                        ->orWhere('n.NombreEsposa', 'like', $like)
                        ->orWhere('n.PrimerApellidoEsposa', 'like', $like)
                        ->orWhere('n.SegundoApellidoEsposa', 'like', $like);
                });
            }
        }
        if ($r->filled('municipio')) $q->where('n.IdMunicipio', $r->input('municipio'));
        if ($r->filled('anio'))      $q->whereYear('n.FechaSentencia', $r->input('anio'));
        if ($r->filled('partida'))   $q->where('n.IdPartida', $r->input('partida'));

        return $q;
    }

    public function tabla(Request $r)
    {
        $datos = $this->construirQuery($r)
            ->select(
                'n.id', 'n.IdMunicipio', 'n.IdLibro', 'n.Tomo', 'n.IdPartida', 'n.Item',
                'n.NombreEsposo', 'n.PrimerApellidoEsposo', 'n.SegundoApellidoEsposo',
                'n.NombreEsposa', 'n.PrimerApellidoEsposa', 'n.SegundoApellidoEsposa',
                'n.FechaSentencia', 'n.FechaInscripción as FechaInscripcion', 'm.Municipio'
            )
            ->orderByRaw('`n`.`FechaSentencia` IS NULL, `n`.`FechaSentencia` DESC')
            ->orderBy('n.id', 'desc')
            ->paginate(25)
            ->withQueryString();

        return view('admin.partidas.divorcio.tabla', compact('datos'));
    }

    public function excel(Request $r)
    {
        $f = fn($v) => $v ? Carbon::parse($v)->format('d/m/Y') : '';

        $rows = $this->construirQuery($r)
            ->select(
                'n.IdMunicipio', 'n.IdLibro', 'n.Tomo', 'n.IdPartida', 'n.Item',
                'n.NombreEsposo', 'n.PrimerApellidoEsposo', 'n.SegundoApellidoEsposo',
                'n.NombreEsposa', 'n.PrimerApellidoEsposa', 'n.SegundoApellidoEsposa',
                'n.FechaMatrimonio', 'n.FechaSentencia',
                'n.FechaInscripción as FechaInscripcion', 'm.Municipio'
            )
            ->orderByRaw('`n`.`FechaSentencia` IS NULL, `n`.`FechaSentencia` DESC')
            ->orderBy('n.id', 'desc')
            ->limit(ExcelExport::MAX_FILAS)
            ->get()
            ->map(fn($d) => [
                "{$d->IdMunicipio}-{$d->IdLibro}-{$d->Tomo}-{$d->IdPartida}" . ($d->Item ? "/{$d->Item}" : ''),
                trim("{$d->NombreEsposo} {$d->PrimerApellidoEsposo} {$d->SegundoApellidoEsposo}"),
                trim("{$d->NombreEsposa} {$d->PrimerApellidoEsposa} {$d->SegundoApellidoEsposa}"),
                $f($d->FechaMatrimonio), $f($d->FechaSentencia), $d->Municipio, $f($d->FechaInscripcion),
            ]);

        $headers = ['Partida', 'Esposo', 'Esposa', 'Fecha matrimonio', 'Fecha sentencia', 'Municipio', 'Fecha inscripción'];

        return ExcelExport::fromRows($headers, $rows, 'Divorcios', 'divorcios.xlsx');
    }

    public function show($id)
    {
        $p = Divorcio::findOrFail($id);
        $municipio = DB::table('municipio')->where('IdMunicipio', $p->IdMunicipio)->value('Municipio');

        return view('admin.partidas.divorcio.detalle', compact('p', 'municipio'));
    }

    public function pdf($id)
    {
        $p = Divorcio::findOrFail($id);
        $municipio = DB::table('municipio')->where('IdMunicipio', $p->IdMunicipio)->value('Municipio');

        $html = view('admin.partidas.divorcio.pdf', compact('p', 'municipio'))->render();

        $mpdf = new Mpdf([
            'format' => 'Letter', 'margin_top' => 16, 'margin_bottom' => 16,
            'margin_left' => 16, 'margin_right' => 16,
        ]);
        $mpdf->SetTitle('Partida de Divorcio ' . $id);
        $mpdf->WriteHTML($html);

        $nombre = 'partida-divorcio-' . $id . '.pdf';

        return response($mpdf->Output($nombre, 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nombre . '"',
        ]);
    }
}
