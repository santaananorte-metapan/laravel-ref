<?php

namespace App\Support\Certificacion;

class Defuncion extends Certificacion
{
    public const ACTO = 'Defunción';
    protected const LIBRO = 'LIBRO DE DEFUNCIONES';
    protected const FECHA = 'FechaFallecimiento';
    protected const NECESARIOS = ['Nombre' => 'nombre', 'FechaFallecimiento' => 'fecha de fallecimiento', 'HoraFallecimiento' => 'hora de fallecimiento',
        'LugarFallecimiento' => 'lugar de fallecimiento', 'Motivo' => 'causa de la muerte'];

    /** Desde esta fecha el sistema anterior dejó de escribir "sin asistencia médica". */
    private const SIN_ASISTENCIA_HASTA = '2016-04-19';

    protected function redactar(): string
    {
        $fem = in_array($this->v('Sexo'), ['F', 'H'], true);
        $edad = $this->edad();

        $t = $this->unir('Nombre', 'PrimerApellido', 'SegundoApellido');
        if ($x = $this->v('C/P_Fallecido')) $t .= ', conocid' . ($fem ? 'a' : 'o') . ' por ' . $x;
        $t .= ', de sexo ' . ($fem ? 'femenino' : 'masculino') . ($edad ? ", de $edad de edad" : '');

        // el resto de datos personales, sin repetir el nombre
        $nombre = $this->unir('Nombre', 'PrimerApellido', 'SegundoApellido');
        $t .= mb_substr($this->persona([
            'nombre' => ['Nombre', 'PrimerApellido', 'SegundoApellido'], 'estado' => 'IdEstadoFamiliar', 'profesion' => 'IdProfesionFallecido',
            'origen' => 'LugarNacimiento', 'domicilio' => 'Domicilio', 'nacionalidad' => 'IdNacionalidad', 'dui' => 'DUI',
            'nomDoc' => 'NomDocFallecido', 'numDoc' => 'NumDocFallecido',
        ], $fem), mb_strlen($nombre));

        $padres = array_filter([$this->progenitor('Padre', 'del', false), $this->progenitor('Madre', 'dela', true)]);
        if ($padres) $t .= '; ' . ($fem ? 'hija' : 'hijo') . ' de ' . implode(' y de ', $padres);
        if ($x = $this->persona(['nombre' => ['Cónyuge'], 'dui' => 'DUI_Conyuge', 'nomDoc' => 'NomDocConyuge', 'numDoc' => 'NumDocConyuge'], ! $fem)) {
            if ($y = $this->v('C/P_Conyuge')) $x .= ', también conocido como ' . $y;
            $t .= '; ' . ($this->v('IdEstadoFamiliar') === 'A' ? 'conviviente: ' : 'cónyuge: ') . $x;
        }
        $t .= '; falleció ' . $this->momento('HoraFallecimiento', 'FechaFallecimiento') . $this->en($this->v('LugarFallecimiento'));
        if ($x = $this->v('Motivo')) $t .= ', a consecuencia de ' . $x;
        if ($this->p->AsistenciaMedica) {
            $t .= ', con asistencia médica';
        } elseif ($this->v('NombreDelMedico') === '' && $this->fecha('FechaInscripción')?->lt(self::SIN_ASISTENCIA_HASTA)) {
            $t .= ', sin asistencia médica';
        }

        $partes = [$t];
        if ($x = $this->v('NombreDelMedico')) $partes[] = 'Médico: ' . $x;
        $partes[] = $this->v('SentenciaJudicial');
        if ($this->v('Informante') !== '') {
            $dio = 'Dio estos datos ' . $this->v('Informante');
            if ($x = $this->v('C/P_Informante')) $dio .= ', también conocido como ' . $x;
            if ($x = $this->catalogo('parentesco', 'IdParentesco', 'Parentesco', 'ParentescoInformante')) {
                $dio .= str_contains($x, 'parentesco') ? ', sin ningún parentesco' : ", parentesco: $x";
            }
            $dio .= $this->documento($this->v('DUI_Informante'), $this->v('NomDocInformante'), $this->v('NumDocInformante'));
            if (! $this->p->InformanteFirma && $this->v('FirmaSustituto') !== '') $dio .= ', ' . $this->v('FirmaSustituto');
            $partes[] = $dio;
        }
        if ($x = $this->v('Testigos')) $partes[] = 'Testigos: ' . $x;

        return $this->cerrar($partes);
    }

    protected function avisosPropios(): array
    {
        return array_filter([$this->estadoDesconocido('IdEstadoFamiliar'), $this->edad() === '' ? 'Falta el dato: edad.' : null]);
    }

    private function progenitor(string $q, string $de, bool $fem): string
    {
        return $this->persona(['nombre' => [$q, "PrimerApellido$de$q", "SegundoApellido$de$q"], 'conocido' => "C/P_$q",
            'profesion' => "IdProfesion$q", 'dui' => "DUI_$q"], $fem);
    }

    /** Años, o meses, días, horas y minutos en los recién nacidos. */
    private function edad(): string
    {
        $n = fn (string ...$c) => max(array_map(fn ($x) => (int) $this->v($x), $c));
        $partes = [];
        foreach (['año' => $n('Edad'), 'mes' => $n('EdadMeses'), 'día' => $n('Edaddias'), 'hora' => $n('EdadHoras', 'EdadH'), 'minuto' => $n('EdadMinutos', 'EdadM')] as $u => $x) {
            if ($x > 0) $partes[] = $this->cantidad($x, $u);
        }

        return implode(' y ', array_filter([implode(', ', array_slice($partes, 0, -1)), end($partes) ?: '']));
    }
}
