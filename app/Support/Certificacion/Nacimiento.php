<?php

namespace App\Support\Certificacion;

class Nacimiento extends Certificacion
{
    public const ACTO = 'Nacimiento';
    protected const LIBRO = 'libro de nacimientos';
    protected const TRANSCRIPCION = '/^(.*?)(\p{L}[\p{L} ]{1,79},?\s*(?:var[oó]n|hembra)\b.*naci[oó].*)$/isu';
    protected const FECHA = 'FechaNacimiento';
    protected const NECESARIOS = ['FechaNacimiento' => 'fecha de nacimiento', 'HoraNacimiento' => 'hora de nacimiento',
        'LugarNacimiento' => 'lugar de nacimiento', 'Madre' => 'nombre de la madre', 'Sexo' => 'sexo'];

    protected function redactar(): string
    {
        $fem = in_array($this->v('Sexo'), ['F', 'H'], true);

        $t = $this->unir('Nombre', 'PrimerApellido', 'SegundoApellido');
        if ($this->v('Sexo') !== '') $t .= ', de sexo ' . ($fem ? 'femenino' : 'masculino');
        $t .= ', nació ' . $this->momento('HoraNacimiento', 'FechaNacimiento') . $this->en($this->v('LugarNacimiento'));

        $madre = $this->persona($this->progenitor('Madre', 'dela', 'OrigenDeLaMadre'), true);
        $padre = $this->persona($this->progenitor('Padre', 'del', 'OrigenDeLPadre'), false);
        if ($madre || $padre) {
            $t .= '; siendo ' . ($fem ? 'hija' : 'hijo') . ' de ' . implode(', y de ', array_filter([$madre, $padre]));
        }
        $partes = [$t];

        if ($this->v('Informante') !== '') {
            $dio = 'Dio estos datos ' . $this->v('Informante');
            if ($x = $this->v('C/P_Informante')) $dio .= ', quien es también conocido por ' . $x;
            $dio .= $this->documento($this->v('DUI_Informante'), $this->v('NomDocInformante'), $this->v('NumDocInformante'));
            if (! $this->p->InformanteFirma && $this->v('FirmaSustituto') !== '') $dio .= ', ' . $this->v('FirmaSustituto');
            $partes[] = $dio;
        }

        return $this->cerrar($partes);
    }

    private function progenitor(string $q, string $de, string $origen): array
    {
        return [
            'nombre' => [$q, "PrimerApellido$de$q", "SegundoApellido$de$q"], 'conocido' => 'C/P_' . strtoupper($q),
            'edad' => "Edad$q", 'profesion' => "IdProfesion$q", 'origen' => $origen, 'domicilio' => "Domicilio$q",
            'nacionalidad' => "IdNacionalidad$q", 'dui' => "DUI_$q", 'nomDoc' => "NomDoc$q", 'numDoc' => "NumDoc$q",
        ];
    }
}
