<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Busca en todas las partidas a la vez, con los mismos criterios del sistema REF anterior. */
class BuscadorController extends Controller
{
    private const POR_PAGINA = 25;

    /** En qué dato se busca el texto escrito. */
    public const CRITERIOS = [
        'inscrito' => 'Nombre del inscrito',
        'madre'    => 'Nombre de la madre',
        'padre'    => 'Nombre del padre',
        'dui'      => 'N° de DUI',
    ];

    /** Tipos de partida que el usuario puede ver, con sus columnas de búsqueda. */
    private function tipos(): array
    {
        $persona = fn (string $s = '') => ["Nombre$s", "PrimerApellido$s", "SegundoApellido$s"];
        $madre = ['Madre', 'PrimerApellidodelaMadre', 'SegundoApellidodelaMadre'];
        $padre = ['Padre', 'PrimerApellidodelPadre', 'SegundoApellidodelPadre'];

        $tipos = [
            'nacimiento' => ['tabla' => 'partida de nacimiento', 'titulo' => 'Nacimientos', 'icono' => 'fas fa-baby', 'color' => 'info',
                'fechaCol' => 'FechaNacimiento', 'fechaLabel' => 'Nacimiento', 'partes' => [$persona()], 'permiso' => 'ver.nacimientos'],
            'matrimonio' => ['tabla' => 'partida de matrimonio', 'titulo' => 'Matrimonios', 'icono' => 'fas fa-ring', 'color' => 'success',
                'fechaCol' => 'FechaMatrimonio', 'fechaLabel' => 'Matrimonio', 'partes' => [$persona('Novio'), $persona('Novia')], 'permiso' => 'ver.matrimonios'],
            'defuncion' => ['tabla' => 'partida de defuncion', 'titulo' => 'Defunciones', 'icono' => 'fas fa-cross', 'color' => 'warning',
                'fechaCol' => 'FechaFallecimiento', 'fechaLabel' => 'Fallecimiento', 'partes' => [$persona()], 'permiso' => 'ver.defunciones'],
            'divorcio' => ['tabla' => 'partida de divorcio', 'titulo' => 'Divorcios', 'icono' => 'fas fa-file-contract', 'color' => 'danger',
                'fechaCol' => 'FechaSentencia', 'fechaLabel' => 'Sentencia', 'partes' => [$persona('Esposo'), $persona('Esposa')], 'permiso' => 'ver.divorcios'],
        ];
        foreach (PartidaMenorController::tipos() as $slug => $cfg) {
            $tipos[$slug] = $cfg + ['color' => 'secondary', 'permiso' => 'ver.otras', 'menor' => true];
        }

        // Libro de cada tipo, y grupos de columnas de los padres y del DUI (los que no tienen, no se consultan).
        $extra = [
            'nacimiento'   => ['libro de nacimientos', [$madre], [$padre], ['DUI', 'DUI_Madre', 'DUI_Padre']],
            'matrimonio'   => ['libro de matrimonios', [['MadreNovio'], ['MadreNovia']], [['PadreNovio'], ['PadreNovia']],
                ['DUINovio', 'DUINovia', 'DUI_MadreNovio', 'DUI_MadreNovia', 'DUI_PadreNovio', 'DUI_PadreNovia']],
            'defuncion'    => ['libro de defunciones', [$madre], [$padre], ['DUI', 'DUI_Madre', 'DUI_Padre', 'DUI_Conyuge']],
            'divorcio'     => ['libro de divorcios', [['MadreEsposo'], ['MadreEsposa']], [['PadreEsposo'], ['PadreEsposa']],
                ['DUI_Esposo', 'DUI_Esposa', 'DUI_MadreEsposo', 'DUI_MadreEsposa', 'DUI_PadreEsposo', 'DUI_PadreEsposa']],
            'juicio'       => ['libro de juicios', [], [], ['DUI']],
            'reposicion'   => ['libro de reposiciones', [$madre], [$padre], []],
            'union-no-matrimonial' => ['libro de union no matrimonial', [], [], ['DUINovio', 'DUINovia']],
            'modificacion' => ['libro de modificaciones', [$madre], [$padre], ['DUI', 'DUI_Madre', 'DUI_Padre']],
            'adopcion'     => ['libro de adopciones', [$madre], [$padre], ['DUI', 'DUI_Madre', 'DUI_Padre']],
        ];
        foreach ($extra as $slug => [$libro, $m, $p, $dui]) {
            $tipos[$slug] += ['libro' => $libro, 'madre' => $m, 'padre' => $p, 'dui' => $dui];
        }

        return array_filter($tipos, fn ($t) => Auth::user()->can($t['permiso']));
    }

    public function index(Request $request)
    {
        $v = $request->validate([
            'q'       => ['nullable', 'string', 'max:100'],
            'por'     => ['nullable', Rule::in(array_keys(self::CRITERIOS))],
            'letra'   => ['nullable', 'string', 'regex:/^[A-Z]$/'],
            'anio'    => ['nullable', 'integer', 'between:1800,2100'],
            'libro'   => ['nullable', 'string', 'max:3'],
            'tomo'    => ['nullable', 'string', 'max:3'],
            'folio'   => ['nullable', 'string', 'max:4'],
            'partida' => ['nullable', 'integer', 'min:0'],
            'item'    => ['nullable', 'string', 'max:1'],
            'tipo'    => ['nullable', 'string', 'max:40'],
            'dentro'  => ['nullable', 'string', 'max:100'],
        ], [], ['q' => 'nombre', 'anio' => 'año', 'partida' => 'partida No.']);

        $f = [];
        foreach (['q', 'por', 'letra', 'anio', 'libro', 'tomo', 'folio', 'partida', 'item', 'tipo', 'dentro'] as $campo) {
            $f[$campo] = trim((string) ($v[$campo] ?? ''));
        }
        $f['por'] = $f['por'] ?: 'inscrito';

        $tipos = $this->tipos();
        if (! isset($tipos[$f['tipo']])) $f['tipo'] = '';

        $aviso = null;
        $datos = null;
        $conteos = [];
        $hayCriterio = collect($f)->except(['por', 'tipo', 'dentro'])->contains(fn ($x) => $x !== '');

        if (! $hayCriterio) {
            if ($f['tipo'] !== '') $aviso = 'Escriba un nombre o llene al menos un criterio.';
        } elseif ($f['q'] !== '' && $f['por'] === 'dui' && strlen(preg_replace('/\D/', '', $f['q'])) < 4) {
            $aviso = 'Escriba al menos 4 números del DUI.';
        } elseif ($f['q'] !== '' && mb_strlen($f['q']) < 2) {
            $aviso = 'Escriba al menos 2 letras.';
        } else {
            $consultas = [];
            foreach ($tipos as $slug => $cfg) {
                $consultas[$slug] = $this->consulta($slug, $cfg, $f);
                $conteos[$slug] = $consultas[$slug] ? (clone $consultas[$slug])->count() : 0;
            }
            $elegidas = array_filter($consultas, fn ($s) => $conteos[$s] > 0 && in_array($f['tipo'], ['', $s], true), ARRAY_FILTER_USE_KEY);
            $total = $f['tipo'] !== '' ? $conteos[$f['tipo']] : array_sum($conteos);
            $datos = $this->pagina($elegidas, $tipos, $f, $total, $request);
        }

        return view('admin.buscador.index', compact('f', 'tipos', 'conteos', 'datos', 'aviso') + [
            'criterios' => self::CRITERIOS,
            'anios'     => $this->anios($tipos),
        ]);
    }

    /** Años que tienen libro, del más reciente al más antiguo. */
    private function anios(array $tipos): Collection
    {
        return collect($tipos)->flatMap(fn ($t) => DB::table($t['libro'])->distinct()->pluck('Año'))
            ->filter()->unique()->sortDesc()->values();
    }

    private function palabras(string $q): array
    {
        return preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY);
    }

    private function columnasNombre(array $cfg): array
    {
        return array_merge(...$cfg['partes'], ...($cfg['personaFallback'] ?? []));
    }

    /** Partidas de un tipo que cumplen todos los criterios; null si ese tipo no guarda el dato buscado. */
    private function consulta(string $slug, array $cfg, array $f): ?Builder
    {
        [$nombre, $apellido] = $cfg['partes'][0];

        $q = DB::table($cfg['tabla'] . ' as n')->selectRaw(
            "'$slug' as tipo, n.id, n.`$nombre` as nombre, n.`$apellido` as apellido, n.IdLibro as libro, n.Tomo as tomo, n.IdPartida as partida"
        );

        if ($f['q'] !== '') {
            if ($f['por'] === 'dui') {
                if (! $cfg['dui']) return null;
                $like = preg_replace('/\D/', '', $f['q']) . '%';   // en la base hay DUI con espacio, con guion y sin nada
                $q->where(function ($sub) use ($cfg, $like) {
                    foreach ($cfg['dui'] as $c) {
                        $sub->orWhereRaw("REPLACE(REPLACE(n.`$c`, ' ', ''), '-', '') LIKE ?", [$like]);
                    }
                });
            } else {
                if ($f['por'] === 'inscrito') {
                    $columnas = $this->columnasNombre($cfg);
                    if (isset($cfg['textoFallback'])) $columnas[] = $cfg['textoFallback'];
                } else {
                    $columnas = array_merge(...$cfg[$f['por']]);
                }
                if (! $columnas) return null;

                // Cada palabra debe aparecer en alguna de las columnas.
                foreach ($this->palabras($f['q']) as $palabra) {
                    $like = '%' . addcslashes($palabra, '\\%_') . '%';
                    $q->where(function ($sub) use ($columnas, $like) {
                        foreach ($columnas as $c) $sub->orWhere("n.$c", 'like', $like);
                    });
                }
            }
        }

        if ($f['letra'] !== '')   $q->where("n.$nombre", 'like', $f['letra'] . '%');
        if ($f['libro'] !== '')   $q->where('n.IdLibro', $f['libro']);
        if ($f['tomo'] !== '')    $q->where('n.Tomo', $f['tomo']);
        if ($f['folio'] !== '')   $q->where('n.Folio', $f['folio']);
        if ($f['partida'] !== '') $q->where('n.IdPartida', (int) $f['partida']);
        if ($f['item'] !== '')    $q->where('n.Item', $f['item']);
        if ($f['anio'] !== '') {
            // El año es el del libro, no el del hecho (un nacido en diciembre puede estar en el libro siguiente).
            $q->whereExists(fn ($s) => $s->from($cfg['libro'] . ' as l')->selectRaw('1')
                ->whereColumn('l.IdMunicipio', 'n.IdMunicipio')->whereColumn('l.IdLibro', 'n.IdLibro')
                ->whereColumn('l.Tomo', 'n.Tomo')->where('l.Año', $f['anio']));
        }

        $this->filtrarDentro($q, $cfg, $f['dentro']);

        return $q;
    }

    /** Busca dentro de los resultados: cada palabra debe estar en alguna columna de la tabla (los números, completos). */
    private function filtrarDentro(Builder $q, array $cfg, string $texto): void
    {
        $columnas = array_merge($this->columnasNombre($cfg), ...$cfg['madre'], ...$cfg['padre']);
        if (isset($cfg['textoFallback'])) $columnas[] = $cfg['textoFallback'];

        foreach ($this->palabras($texto) as $palabra) {
            $fecha = preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $palabra, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])
                ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]) : null;
            $digitos = preg_match('/^[\d-]+$/', $palabra) ? str_replace('-', '', $palabra) : '';

            $q->where(function ($sub) use ($cfg, $columnas, $palabra, $fecha, $digitos) {
                if ($fecha) {
                    $sub->whereDate("n.{$cfg['fechaCol']}", $fecha);
                } elseif ($digitos !== '') {
                    foreach (['IdLibro', 'Tomo', 'Folio', 'IdPartida'] as $c) $sub->orWhere("n.$c", $digitos);
                    if (strlen($digitos) === 4) {
                        $sub->orWhereYear("n.{$cfg['fechaCol']}", $digitos);
                        // Los libros de ese año se leen aparte: con una subconsulta dentro del OR tardaba 13 segundos.
                        foreach (DB::table($cfg['libro'])->where('Año', $digitos)->distinct()->get(['IdMunicipio', 'IdLibro', 'Tomo']) as $l) {
                            $sub->orWhere(fn ($s) => $s->where('n.IdMunicipio', $l->IdMunicipio)->where('n.IdLibro', $l->IdLibro)->where('n.Tomo', $l->Tomo));
                        }
                    }
                    if (strlen($digitos) >= 5) {
                        foreach ($cfg['dui'] as $c) $sub->orWhereRaw("REPLACE(REPLACE(n.`$c`, ' ', ''), '-', '') LIKE ?", [$digitos . '%']);
                    }
                } else {
                    $like = '%' . addcslashes($palabra, '\\%_') . '%';
                    foreach ($columnas as $c) $sub->orWhere("n.$c", 'like', $like);
                }
            });
        }
    }

    /** Une los tipos, toma una página y carga solo esas partidas completas. */
    private function pagina(array $consultas, array $tipos, array $f, int $total, Request $request): LengthAwarePaginator
    {
        $pagina = max(1, min((int) $request->input('page', 1), max(1, (int) ceil($total / self::POR_PAGINA))));
        $filas = collect();

        if ($consultas) {
            $union = array_shift($consultas);
            foreach ($consultas as $c) $union->unionAll($c);
            $claves = DB::query()->fromSub($union, 'x');

            if ($f['q'] !== '' || $f['letra'] !== '') {
                $claves->orderByRaw('nombre IS NULL, nombre, apellido');       // alfabético, como el sistema anterior
            } else {
                $claves->orderBy('tipo')->orderByRaw('libro + 0, tomo + 0, partida');  // en el orden del libro
            }
            $claves = $claves->orderBy('tipo')->orderBy('id')->forPage($pagina, self::POR_PAGINA)->get();

            $partidas = $anios = [];
            foreach ($claves->groupBy('tipo') as $slug => $grupo) {
                $partidas[$slug] = DB::table($tipos[$slug]['tabla'])->whereIn('id', $grupo->pluck('id'))->get()->keyBy('id');
                $anios[$slug] = DB::table($tipos[$slug]['libro'])->whereIn('IdLibro', $grupo->pluck('libro')->unique())
                    ->get(['IdMunicipio', 'IdLibro', 'Tomo', 'Año as anio'])
                    ->mapWithKeys(fn ($l) => ["{$l->IdMunicipio}|{$l->IdLibro}|{$l->Tomo}" => $l->anio]);
            }
            $filas = $claves->map(fn ($c) => $this->fila($c, $partidas[$c->tipo][$c->id], $anios[$c->tipo], $tipos[$c->tipo], $f));
        }

        return (new LengthAwarePaginator($filas, $total, self::POR_PAGINA, $pagina, ['path' => $request->url()]))
            ->appends(array_filter($f, fn ($x) => $x !== ''));
    }

    private function fila(object $clave, object $p, Collection $anios, array $cfg, array $f): object
    {
        $unir = fn (array $grupos) => implode(' / ', array_filter(array_map(
            fn ($g) => PartidaMenorController::concatCampos($p, $g), $grupos)));

        $menor = $cfg['menor'] ?? false;
        $ruta = fn (string $accion) => $menor
            ? route("menor.$accion", [$clave->tipo, $clave->id])
            : route("{$clave->tipo}.$accion", $clave->id);

        return (object) [
            'cfg'      => $cfg,
            'anio'     => $anios["{$p->IdMunicipio}|{$p->IdLibro}|{$p->Tomo}"] ?? '—',
            'libro'    => $p->IdLibro,
            'tomo'     => $p->Tomo,
            'folio'    => $p->Folio,
            'partida'  => $p->IdPartida,
            'item'     => $p->Item,
            'persona'  => PartidaMenorController::persona($p, $cfg) ?: '—',
            'detalle'  => $this->extracto($p, $cfg, $f),
            'sexo'     => $p->Sexo ?? '',
            'fecha'    => $p->{$cfg['fechaCol']},
            'madre'    => $unir($cfg['madre']),
            'padre'    => $unir($cfg['padre']),
            'duiMadre' => self::dui($p->DUI_Madre ?? null),
            'duiPadre' => self::dui($p->DUI_Padre ?? null),
            'ver'      => $ruta('show'),
            'pdf'      => $ruta('pdf'),
            'certificar' => $menor ? null : $ruta('certificar'),
        ];
    }

    /** Si el nombre solo está dentro del texto de la partida, el trozo donde aparece. */
    private function extracto(object $p, array $cfg, array $f): ?string
    {
        if (! isset($cfg['textoFallback'])) return null;

        $llano = fn ($s) => Str::lower(Str::ascii($s));
        $nombres = $llano(PartidaMenorController::concatCampos($p, $this->columnasNombre($cfg)));
        $padres = $llano(PartidaMenorController::concatCampos($p, array_merge(...$cfg['madre'], ...$cfg['padre'])));

        $palabras = $f['por'] === 'inscrito' ? $this->palabras($f['q']) : [];
        if (Str::containsAll($nombres, array_map($llano, $palabras))) $palabras = [];
        if (! $palabras) {
            $palabras = array_values(array_filter($this->palabras($f['dentro']),
                fn ($x) => ! preg_match('#^[\d/-]+$#', $x) && ! str_contains("$nombres $padres", $llano($x))));
        }
        if (! $palabras) return null;

        $texto = preg_replace('/\s+/', ' ', (string) $p->{$cfg['textoFallback']});

        return Str::excerpt($texto, implode(' ', $palabras), ['radius' => 70])
            ?? Str::excerpt($texto, $palabras[0], ['radius' => 70]);
    }

    /** 000665313 o "00066531 3" => 00066531-3 */
    private static function dui(?string $dui): string
    {
        $n = preg_replace('/\D/', '', (string) $dui);

        return strlen($n) === 9 ? substr($n, 0, 8) . '-' . $n[8] : trim((string) $dui);
    }
}
