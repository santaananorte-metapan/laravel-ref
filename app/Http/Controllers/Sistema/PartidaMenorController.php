<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Support\ExcelExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;

class PartidaMenorController extends Controller
{
    /** Configuración de cada tipo de partida menor. */
    public static function tipos(): array
    {
        return [
            'juicio' => [
                'tabla' => 'partida de juicio', 'titulo' => 'Juicios', 'icono' => 'fas fa-gavel',
                'buscar' => ['Nombre', 'PrimerApellido', 'SegundoApellido', 'NombreNovio', 'NombreNovia', 'NombreEsposo', 'NombreEsposa', 'NombreFallecido'],
                'fechaCol' => 'FechaSentencia', 'fechaLabel' => 'Fecha sentencia',
                'partesLabel' => 'Persona',
                'partes' => [['Nombre', 'PrimerApellido', 'SegundoApellido']],
                // Cuando no hay Nombre, usar (en orden) el fallecido, el/la cónyuge del matrimonio o del divorcio.
                'personaFallback' => [
                    ['NombreFallecido', 'PrimerApellidoFallecido', 'SegundoApellidoFallecido'],
                    ['NombreNovio', 'PrimerApellidoNovio', 'SegundoApellidoNovio'],
                    ['NombreNovia', 'PrimerApellidoNovia', 'SegundoApellidoNovia'],
                    ['NombreEsposo', 'PrimerApellidoEsposo', 'SegundoApellidoEsposo'],
                    ['NombreEsposa', 'PrimerApellidoEsposa', 'SegundoApellidoEsposa'],
                ],
                // Si aún no hay nombre, mostrar un extracto del texto de la sentencia.
                'textoFallback' => 'TextoPartida',
            ],
            'reposicion' => [
                'tabla' => 'partida de reposicion', 'titulo' => 'Reposiciones', 'icono' => 'fas fa-redo',
                'buscar' => ['Nombre', 'PrimerApellido', 'SegundoApellido', 'NombreNovio', 'NombreNovia', 'NombreEsposo', 'NombreEsposa', 'NombreFallecido'],
                'fechaCol' => 'FechaInscripcion', 'fechaLabel' => 'Inscripción',
                'partesLabel' => 'Persona',
                'partes' => [['Nombre', 'PrimerApellido', 'SegundoApellido']],
                // Cuando no hay Nombre, usar (en orden) el fallecido, el/la cónyuge del matrimonio o del divorcio.
                'personaFallback' => [
                    ['NombreFallecido', 'PrimerApellidoFallecido', 'SegundoApellidoFallecido'],
                    ['NombreNovio', 'PrimerApellidoNovio', 'SegundoApellidoNovio'],
                    ['NombreNovia', 'PrimerApellidoNovia', 'SegundoApellidoNovia'],
                    ['NombreEsposo', 'PrimerApellidoEsposo', 'SegundoApellidoEsposo'],
                    ['NombreEsposa', 'PrimerApellidoEsposa', 'SegundoApellidoEsposa'],
                ],
                // Si aún no hay nombre, mostrar un extracto del texto de la partida.
                'textoFallback' => 'TextoPartida',
            ],
            'union-no-matrimonial' => [
                'tabla' => 'partida de union no matrimonial', 'titulo' => 'Unión no matrimonial', 'icono' => 'fas fa-link',
                'buscar' => ['NombreNovio', 'PrimerApellidoNovio', 'SegundoApellidoNovio', 'NombreNovia', 'PrimerApellidoNovia', 'SegundoApellidoNovia'],
                'fechaCol' => 'FechaInicioUNoMat', 'fechaLabel' => 'Fecha inicio',
                'partesLabel' => 'Convivientes',
                'partes' => [
                    ['NombreNovio', 'PrimerApellidoNovio', 'SegundoApellidoNovio'],
                    ['NombreNovia', 'PrimerApellidoNovia', 'SegundoApellidoNovia'],
                ],
            ],
            'modificacion' => [
                'tabla' => 'partida de modificacion', 'titulo' => 'Modificaciones', 'icono' => 'fas fa-user-edit',
                'buscar' => ['Nombre', 'PrimerApellido', 'SegundoApellido'],
                'fechaCol' => 'FechaInscripcion', 'fechaLabel' => 'Inscripción',
                'partesLabel' => 'Persona',
                'partes' => [['Nombre', 'PrimerApellido', 'SegundoApellido']],
            ],
            'adopcion' => [
                'tabla' => 'partida de adopcion', 'titulo' => 'Adopciones', 'icono' => 'fas fa-child',
                'buscar' => ['Nombre', 'PrimerApellido', 'SegundoApellido'],
                'fechaCol' => 'FechaInscripción', 'fechaLabel' => 'Inscripción',
                'partesLabel' => 'Adoptado',
                'partes' => [['Nombre', 'PrimerApellido', 'SegundoApellido']],
            ],
        ];
    }

    private function cfg(string $tipo): array
    {
        $tipos = self::tipos();
        abort_unless(isset($tipos[$tipo]), 404);
        return $tipos[$tipo] + ['slug' => $tipo];
    }

    public function index(string $tipo)
    {
        $cfg = $this->cfg($tipo);
        $municipios = DB::table('municipio')->orderBy('Municipio')->get(['IdMunicipio', 'Municipio']);
        $total = DB::table($cfg['tabla'])->count();

        return view('admin.partidas.menor.index', compact('cfg', 'municipios', 'total'));
    }

    private function construirQuery(array $cfg, Request $r)
    {
        $q = DB::table($cfg['tabla'] . ' as n')
            ->leftJoin('municipio as m', 'n.IdMunicipio', '=', 'm.IdMunicipio');

        if ($r->filled('q')) {
            $palabras = preg_split('/\s+/', trim($r->input('q')));
            foreach ($palabras as $w) {
                if ($w === '') continue;
                $like = '%' . $w . '%';
                $q->where(function ($sub) use ($like, $cfg) {
                    foreach ($cfg['buscar'] as $col) {
                        $sub->orWhere("n.$col", 'like', $like);
                    }
                });
            }
        }
        if ($r->filled('municipio')) $q->where('n.IdMunicipio', $r->input('municipio'));
        if ($r->filled('anio'))      $q->whereYear('n.' . $cfg['fechaCol'], $r->input('anio'));
        if ($r->filled('partida'))   $q->where('n.IdPartida', $r->input('partida'));

        return $q;
    }

    public function tabla(string $tipo, Request $r)
    {
        $cfg = $this->cfg($tipo);
        $datos = $this->construirQuery($cfg, $r)
            ->select('n.*', 'm.Municipio as _muni')
            ->orderByRaw('`n`.`' . $cfg['fechaCol'] . '` IS NULL, `n`.`' . $cfg['fechaCol'] . '` DESC')
            ->orderBy('n.id', 'desc')
            ->paginate(25)
            ->withQueryString();

        return view('admin.partidas.menor.tabla', compact('cfg', 'datos'));
    }

    public function show(string $tipo, $id)
    {
        $cfg = $this->cfg($tipo);
        $p = DB::table($cfg['tabla'])->where('id', $id)->first();
        abort_unless($p, 404);
        $municipio = DB::table('municipio')->where('IdMunicipio', $p->IdMunicipio)->value('Municipio');

        return view('admin.partidas.menor.detalle', compact('cfg', 'p', 'municipio'));
    }

    public function pdf(string $tipo, $id)
    {
        $cfg = $this->cfg($tipo);
        $p = DB::table($cfg['tabla'])->where('id', $id)->first();
        abort_unless($p, 404);
        $municipio = DB::table('municipio')->where('IdMunicipio', $p->IdMunicipio)->value('Municipio');

        $html = view('admin.partidas.menor.pdf', compact('cfg', 'p', 'municipio'))->render();
        $mpdf = new Mpdf(['format' => 'Letter', 'margin_top' => 16, 'margin_bottom' => 16, 'margin_left' => 16, 'margin_right' => 16]);
        $mpdf->SetTitle($cfg['titulo'] . ' ' . $id);
        $mpdf->WriteHTML($html);
        $nombre = 'partida-' . $cfg['slug'] . '-' . $id . '.pdf';

        return response($mpdf->Output($nombre, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nombre . '"',
        ]);
    }

    public function excel(string $tipo, Request $r)
    {
        $cfg = $this->cfg($tipo);
        $f = fn($v) => $v ? Carbon::parse($v)->format('d/m/Y') : '';

        $datos = $this->construirQuery($cfg, $r)
            ->select('n.*', 'm.Municipio as _muni')
            ->orderByRaw('`n`.`' . $cfg['fechaCol'] . '` IS NULL, `n`.`' . $cfg['fechaCol'] . '` DESC')
            ->orderBy('n.id', 'desc')
            ->limit(ExcelExport::MAX_FILAS)
            ->get();

        $rows = $datos->map(function ($d) use ($cfg, $f) {
            return [
                "{$d->IdMunicipio}-{$d->IdLibro}-{$d->Tomo}-{$d->IdPartida}" . ($d->Item ? "/{$d->Item}" : ''),
                self::persona($d, $cfg),
                $f($d->{$cfg['fechaCol']}),
                $d->_muni ?: $d->IdMunicipio,
            ];
        });

        $headers = ['Partida', $cfg['partesLabel'], $cfg['fechaLabel'], 'Municipio'];
        return ExcelExport::fromRows($headers, $rows, $cfg['titulo'], $cfg['slug'] . '.xlsx');
    }

    /** Concatena un grupo de columnas de nombre de una fila. */
    public static function concatCampos($row, array $cols): string
    {
        $vals = array_map(fn($c) => trim((string) ($row->{$c} ?? '')), $cols);
        return trim(implode(' ', array_filter($vals)));
    }

    /**
     * Resuelve la etiqueta de la columna "Persona" de una fila:
     * 1) grupos principales (cfg.partes), unidos con " / ";
     * 2) si quedan vacíos, el primer grupo no vacío de cfg.personaFallback;
     * 3) si aún está vacío, un extracto del texto de cfg.textoFallback;
     * 4) si no hay nada, cadena vacía.
     */
    public static function persona($row, array $cfg): string
    {
        $partes = array_filter(array_map(fn($g) => self::concatCampos($row, $g), $cfg['partes']));
        if ($partes) {
            return implode(' / ', $partes);
        }

        foreach ($cfg['personaFallback'] ?? [] as $grupo) {
            $v = self::concatCampos($row, $grupo);
            if ($v !== '') {
                return $v;
            }
        }

        if (!empty($cfg['textoFallback'])) {
            $texto = trim((string) ($row->{$cfg['textoFallback']} ?? ''));
            $texto = ltrim($texto, " .-\t");          // quita el ".- " inicial
            $texto = preg_replace('/\s+/', ' ', $texto);
            if ($texto !== '') {
                return \Illuminate\Support\Str::limit($texto, 90);
            }
        }

        return '';
    }
}
