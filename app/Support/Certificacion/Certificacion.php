<?php

namespace App\Support\Certificacion;

use App\Models;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use NumberFormatter;

/** Arma los textos de la certificación de una partida. Todo lo que devuelve es texto sin escapar. */
abstract class Certificacion
{
    /** tipo => [modelo, clase] */
    public const TIPOS = [
        'nacimiento' => [Models\Nacimiento::class, Nacimiento::class],
        'matrimonio' => [Models\Matrimonio::class, Matrimonio::class],
        'defuncion'  => [Models\Defuncion::class, Defuncion::class],
        'divorcio'   => [Models\Divorcio::class, Divorcio::class],
    ];

    /** Nombre del acto ("Nacimiento") y tabla de sus libros. */
    public const ACTO = '';
    protected const LIBRO = '';

    /** Reconoce una transcripción del libro guardada en Observaciones: grupo 1 lo previo, grupo 2 el texto. */
    protected const TRANSCRIPCION = null;

    /** Datos que no deberían faltar, y fecha del hecho. */
    protected const NECESARIOS = [];
    protected const FECHA = '';

    private const MESES = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto',
        'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /** Cancelaciones y anulaciones, con los errores de digitación que hay en la base (candelada, cancalada). */
    private const CANCELADA = '/cancel|canc[a-z]{2,4}ad|cand?elad|canselad|\banul[aeo]|\bnulidad/';

    private const ESTADOS = ['S' => 'solter', 'C' => 'casad', 'D' => 'divorciad', 'V' => 'viud', 'A' => 'acompañad'];

    /** Transcripción del libro, o vacío. */
    private string $literal = '';

    /** Observaciones, sin la transcripción que a veces guardaron en ese mismo campo. */
    private string $observaciones;

    public function __construct(protected Model $p)
    {
        if (mb_strlen($this->v('Cert_Lit')) >= 60) $this->literal = trim((string) $p->Cert_Lit);
        $this->observaciones = $this->v('Observaciones');

        if (static::TRANSCRIPCION && $this->literal === '' && mb_strlen($this->observaciones) >= 250
            && preg_match(static::TRANSCRIPCION, $this->observaciones, $m)) {
            [$this->observaciones, $this->literal] = [$m[1], trim($m[2])];
        }
        $this->observaciones = preg_match('/[\p{L}\p{N}]/u', $this->observaciones) ? trim($this->observaciones, " -\t\n\r") : '';
    }

    public static function de(string $tipo, $id): static
    {
        [$modelo, $clase] = self::TIPOS[$tipo];

        return new $clase($modelo::findOrFail($id));
    }

    public function partida(): Model
    {
        return $this->p;
    }

    abstract protected function redactar(): string;

    /** Hay transcripción del libro: se copia tal cual en vez de redactar con los datos. */
    public function esLiteral(): bool
    {
        return $this->literal !== '';
    }

    public function anioLibro(): ?string
    {
        return DB::table(static::LIBRO)->where('IdMunicipio', $this->p->IdMunicipio)
            ->where('IdLibro', $this->p->IdLibro)->where('Tomo', $this->p->Tomo)->value('Año');
    }

    /** "Partida Número Ciento Tres.-", o vacío si la transcripción ya lo trae. */
    public function titulo(): string
    {
        if ($this->esLiteral() && preg_match('/^\W*(P\.?\s*N|partida\s+n)/iu', $this->literal)) return '';

        $n = mb_convert_case(self::letras($this->p->IdPartida), MB_CASE_TITLE);

        return 'Partida Número ' . str_replace(' Y ', ' y ', $n) . '.-';
    }

    public function cuerpo(): string
    {
        return $this->esLiteral() ? $this->literal : $this->redactar();
    }

    /** Marginaciones, salvo que la transcripción ya las tenga completas. */
    public function marginaciones(): string
    {
        $m = $this->v('Marginaciones');
        $llano = fn ($s) => preg_replace('/[^\p{L}\p{N}]+|[ºª]/u', '', mb_strtolower($s));

        return $m !== '' && $this->esLiteral() && str_contains($llano($this->literal), $llano($m)) ? '' : $m;
    }

    public function observaciones(): string
    {
        return $this->observaciones;
    }

    /** Alguna anotación habla de cancelación: hay que mostrarla siempre. */
    public function mencionaCancelacion(): bool
    {
        return (bool) preg_match(self::CANCELADA, $this->anotaciones());
    }

    /**
     * Parece cancelada o anulada la partida misma: solo puede salir como borrador.
     * No cuentan una multa cancelada, ni la cancelación o nulidad de una marginación o (salvo en matrimonios) de un matrimonio.
     */
    public function pareceCancelada(): bool
    {
        $ajenas = static::ACTO === 'Matrimonio' ? 'multa|marginacion' : 'multa|marginacion|matrimonio';
        $t = preg_replace("/\\b(?:cancel\\w*|anul\\w*|nulidad(?:\\s+(?:absoluta|relativas?))?)\\s+(?:de\\s+)?(?:la|el|del|dicha|dicho)\\s+(?:$ajenas)\\b/", '', $this->anotaciones());

        return (bool) preg_match(self::CANCELADA, $t);
    }

    /** Todo lo anotado en la partida, en minúsculas y sin tildes ("Cancélese" => "cancelese"). */
    private function anotaciones(): string
    {
        $t = implode(' ', array_map(fn ($c) => (string) $this->p->{$c}, ['Observaciones', 'Marginaciones', 'Cert_Lit', 'Enmendado']));

        return Str::lower(Str::ascii($t));
    }

    public function tieneMarginacion(): bool
    {
        return $this->v('Marginaciones') !== '' || preg_match('/\bMARG/iu', $this->literal);
    }

    /** Lo que conviene revisar en el libro antes de firmar. */
    public function avisos(): array
    {
        $a = [];
        if ($this->pareceCancelada()) {
            $a[] = 'ESTA PARTIDA PARECE CANCELADA O ANULADA: solo se puede generar como borrador.';
        } elseif ($this->mencionaCancelacion()) {
            $a[] = 'El texto menciona una cancelación o nulidad, pero no parece ser de esta partida. Revíselo antes de certificar.';
        }
        if (! $this->esLiteral()) {
            $a[] = 'No hay transcripción literal: el texto se redacta con los datos digitados y puede diferir del libro.';
            foreach (static::NECESARIOS as $campo => $nombre) {
                if ($this->v($campo) === '') $a[] = "Falta el dato: $nombre.";
            }
            if ($this->v('Cert_Lit') !== '') $a[] = 'Nota guardada en la partida: «' . $this->v('Cert_Lit') . '»';
            foreach ($this->avisosPropios() as $x) $a[] = $x;
        }
        $hecho = $this->fecha(static::FECHA);
        $inscrita = $this->fecha('FechaInscripción');
        if ($hecho && ($hecho->year < 1800 || $hecho->isFuture() || ($inscrita && $hecho->gt($inscrita)))) {
            $a[] = 'La fecha del hecho no es posible o es posterior a la inscripción.';
        }
        if ($inscrita && ($inscrita->year < 1800 || $inscrita->isFuture())) $a[] = 'La fecha de inscripción no es posible.';

        return $a;
    }

    protected function avisosPropios(): array
    {
        return [];
    }

    /** Une las oraciones y cierra con fecha de inscripción y rúbricas. */
    protected function cerrar(array $partes): string
    {
        if ($e = $this->v('Enmendado')) $partes[] = 'Enmendado: ' . ltrim($e, '- ');
        if ($f = $this->fecha('FechaInscripción')) $partes[] = 'Metapán, ' . self::fechaLetras($f);
        if ($this->v('Rubricas') !== '') $partes[] = '//// ' . ltrim($this->v('Rubricas'), '/ ') . '.- RUBRICADAS';

        $t = implode(' ', array_map(fn ($x) => rtrim($x, " .,-\t\n\r") . '.-', array_filter($partes)));

        return preg_replace(['/\s*,(?:\s*,)*(?=\s|\p{L})\s*/u', '/[ \t]{2,}/'], [', ', ' '], $t);   // comas y espacios repetidos en lo digitado
    }

    /**
     * Nombre y datos de una persona. $c: columnas de cada dato (las que falten no se escriben).
     * Claves: nombre[], conocido, edad, estado, profesion, origen, domicilio, nacionalidad, dui, nomDoc, numDoc, doc
     */
    protected function persona(array $c, bool $fem): string
    {
        $t = $this->unir(...$c['nombre']);
        if ($t === '') return '';

        $o = $fem ? 'a' : 'o';
        $dato = fn ($k) => isset($c[$k]) ? $this->v($c[$k]) : '';

        if ($x = $dato('conocido')) $t .= ", conocid$o por " . $x;
        if ((int) $dato('edad') > 0) $t .= ', de ' . $this->cantidad((int) $dato('edad'), 'año') . ' de edad';
        if ($x = self::ESTADOS[strtoupper($dato('estado'))] ?? '') $t .= ', ' . $x . $o;
        if ($x = $this->catalogo('profesion', 'IdProfesion', 'Profesión', $c['profesion'] ?? '')) $t .= ', ' . $x;
        if ($x = $dato('origen')) $t .= ", originari$o de " . $this->sinPreposicion($x);
        if ($x = $dato('domicilio')) $t .= ', con domicilio en ' . $this->sinPreposicion($x);
        if ($x = $this->catalogo('nacionalidad', 'IdNacionalidad', 'Nacionalidad', $c['nacionalidad'] ?? '')) $t .= ', de nacionalidad ' . $x;

        return $t . $this->documento($dato('dui'), $dato('nomDoc'), $dato('numDoc'));
    }

    /** "en la ciudad de…" => "la ciudad de…", porque la frase ya pone la preposición. */
    protected function sinPreposicion(string $s): string
    {
        return preg_replace('/^(?:de|en)\s+(?=\S)/iu', '', $s);
    }

    protected function documento(string $dui, string $nombre = '', string $numero = ''): string
    {
        if ($x = self::dui($dui)) return ', con Documento Único de Identidad número ' . $x;

        return $nombre !== '' && $numero !== '' ? ", con $nombre número $numero" : '';
    }

    /** Código de estado familiar cuyo significado no se conoce. */
    protected function estadoDesconocido(string $campo): ?string
    {
        $e = strtoupper($this->v($campo));

        return $e !== '' && ! isset(self::ESTADOS[$e]) ? "El estado familiar tiene el código «{$e}», que no se pudo interpretar: no se incluye en el texto." : null;
    }

    protected function cantidad(int $n, string $unidad): string
    {
        $t = self::letras($n, true);
        if (str_ends_with($unidad, 'a') && $unidad !== 'día') $t = preg_replace(['/veintiún$/u', '/un$/u'], ['veintiuna', 'una'], $t);

        return $t . ' ' . $unidad . ($n === 1 ? '' : (preg_match('/[aeiouáéíóú]$/u', $unidad) ? 's' : 'es'));
    }

    /** "a las tres horas del día cinco de…", con lo que haya. */
    protected function momento(string $hora, string $fecha): string
    {
        $h = $hora !== '' ? $this->fecha($hora) : null;
        $f = $this->fecha($fecha);

        return trim(($h ? $this->hora($h) : '') . ($f ? ($h ? ' del día ' : ' el día ') . self::fechaLetras($f) : ''));
    }

    protected function en(string $lugar): string
    {
        return $lugar === '' ? '' : (preg_match('/^en\s/iu', $lugar) ? ', ' : ', en ') . $lugar;
    }

    protected function catalogo(string $tabla, string $clave, string $columna, string $campo): string
    {
        if ($this->v($campo) === '') return '';
        $x = mb_strtolower(trim((string) DB::table($tabla)->where($clave, $this->v($campo))->value($columna)));

        return ! preg_match('/\p{L}/u', $x) || str_contains($x, 'no definid') || str_contains($x, 'ignorad') ? '' : $x;
    }

    /** Valor de una columna, sin marcas internas de digitación. */
    protected function v(string $campo): string
    {
        $x = trim((string) ($this->p->{$campo} ?? ''));

        return $this->limpiar($x);
    }

    protected function unir(string ...$campos): string
    {
        return implode(' ', array_filter(array_map(fn ($c) => $this->v($c), $campos)));
    }

    protected function fecha(string $campo): ?Carbon
    {
        return $this->v($campo) === '' ? null : Carbon::parse($this->v($campo));
    }

    /** Quita las marcas internas de digitación (REVFA y las iniciales que la acompañan). */
    protected function limpiar(string $s): string
    {
        $s = preg_replace([
            '/\*+\s*PARTIDA HECHA LITERAL\s*\*+/iu',
            '/(?:\besta partida\s+)?\b(?:(?:ya )?est[aá] en|se encuentra en|traslada(?:da)?|inscrita en|registrada en|solicitada en)\s+(?:(?:al|el)\s+)?siste[mn]a\b(?:\s+tikets)?(?:\s*\(\s*\))?/iu',
        ], '', $s);
        $s = preg_replace('/[\s\/_]*(?:(?-i:\b\p{Lu}{1,3})\s+)?REVFA[\s\/_.]*/iu', ' ', $s);
        $s = preg_replace('/^[\s_*\/\-()]{6,}|[\s_*\/\-()]{6,}$/u', '', trim($s));   // relleno

        return preg_match('/[\p{L}\p{N}]/u', $s) ? trim($s) : '';
    }

    protected function hora(Carbon $h): string
    {
        $t = $h->hour === 1 ? 'a la una hora' : 'a las ' . preg_replace('/uno$/', 'una', self::letras($h->hour)) . ' horas';

        return $h->minute ? $t . ' y ' . self::letras($h->minute, true) . ' minuto' . ($h->minute === 1 ? '' : 's') : $t;
    }

    public static function fechaLetras(Carbon $f): string
    {
        return ($f->day === 1 ? 'primero' : self::letras($f->day)) . ' de ' . self::MESES[$f->month] . ' de ' . self::letras($f->year);
    }

    /** $ante: delante de un sustantivo (veintiún años). */
    public static function letras($n, bool $ante = false): string
    {
        $t = str_replace("\u{AD}", '', (new NumberFormatter('es', NumberFormatter::SPELLOUT))->format((int) $n));

        return $ante ? preg_replace(['/veintiuno$/u', '/uno$/u'], ['veintiún', 'un'], $t) : $t;
    }

    private static function dui(string $dui): string
    {
        $n = preg_replace('/\D/', '', $dui);

        return strlen($n) === 9 && (int) $n > 0 ? substr($n, 0, 8) . '-' . $n[8] : '';
    }
}
