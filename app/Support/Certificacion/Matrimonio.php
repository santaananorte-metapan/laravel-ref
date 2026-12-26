<?php

namespace App\Support\Certificacion;

class Matrimonio extends Certificacion
{
    public const ACTO = 'Matrimonio';
    protected const LIBRO = 'libro de matrimonios';
    protected const FECHA = 'FechaMatrimonio';
    protected const NECESARIOS = ['LugarMatrimonio' => 'lugar del matrimonio', 'FuncionarioNotario' => 'funcionario o notario',
        'Régimen Patrimonial' => 'régimen patrimonial', 'NombreTestigo_1' => 'testigos'];

    /** Códigos comprobados con las sentencias de divorcio de los mismos matrimonios. */
    private const REGIMEN = ['1' => 'separación de bienes', '2' => 'participación en las ganancias', '3' => 'comunidad diferida'];

    protected function redactar(): string
    {
        $t = $this->contrayente('Novio', false) . '; y ' . $this->contrayente('Novia', true)
            . '; contrajeron matrimonio civil ' . $this->momento('HoraMatrimonio', 'FechaMatrimonio') . $this->en($this->v('LugarMatrimonio'));
        if ($this->v('FuncionarioNotario') !== '') {
            $t .= ', ante los oficios de ' . $this->sinPreposicion($this->v('FuncionarioNotario'));
            if ($x = $this->v('Cargo')) $t .= ', ' . (preg_match('/^\p{Lu}\p{Ll}/u', $x) ? mb_strtolower(mb_substr($x, 0, 1)) . mb_substr($x, 1) : $x);
        }
        $testigos = array_filter([$this->testigo(1), $this->testigo(2)]);
        if ($testigos) $t .= ', con asistencia de ' . (count($testigos) > 1 ? 'los testigos ' : 'testigo: ') . implode('; y ', $testigos);

        $partes = [$t];
        if ($x = self::REGIMEN[$this->v('Régimen Patrimonial')] ?? '') $partes[] = 'Régimen patrimonial: ' . $x;
        if ($x = $this->v('ApellidoQueUsaraLaContrayente')) $partes[] = 'La contrayente usará el nombre de ' . $x;
        $partes[] = $this->v('Hijos');

        return $this->cerrar($partes);
    }

    protected function avisosPropios(): array
    {
        return array_unique(array_filter([$this->estadoDesconocido('IdEstadoFamiliarNovio'), $this->estadoDesconocido('IdEstadoFamiliarNovia')]));
    }

    private function contrayente(string $q, bool $fem): string
    {
        $t = $this->persona([
            'nombre' => ["Nombre$q", "PrimerApellido$q", "SegundoApellido$q"], 'conocido' => "C/P_$q", 'edad' => "Edad$q",
            'estado' => "IdEstadoFamiliar$q", 'profesion' => "IdProfesion$q", 'origen' => "Origen$q", 'domicilio' => "Domicilio$q",
            'nacionalidad' => "IdNacionalidad$q", 'dui' => "DUI$q", 'nomDoc' => "NomDoc$q", 'numDoc' => "NumDoc$q",
        ], $fem);
        $padres = array_filter([
            $this->persona(['nombre' => ["Padre$q"], 'conocido' => "C/P_Padre$q", 'profesion' => "IdProfesionPadre$q"], false),
            $this->persona(['nombre' => ["Madre$q"], 'conocido' => "C/P_Madre$q", 'profesion' => "IdProfesionMadre$q"], true),
        ]);

        return $t . ($padres ? ', ' . ($fem ? 'hija' : 'hijo') . ' de ' . implode(' y de ', $padres) : '');
    }

    private function testigo(int $n): string
    {
        // no consta el sexo del testigo: no se usa ningún dato que lo requiera
        return $this->persona([
            'nombre' => ["NombreTestigo_$n"], 'edad' => "EdadTestigo_$n", 'profesion' => "IdProfesionTestigo_$n",
            'domicilio' => "DomicilioTestigo_$n", 'dui' => "DUI_Testigo$n", 'nomDoc' => "NomDocTestigo$n", 'numDoc' => "NumDocTestigo$n",
        ], false);
    }
}
