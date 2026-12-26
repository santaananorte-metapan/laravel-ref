<?php

namespace App\Support\Certificacion;

class Divorcio extends Certificacion
{
    public const ACTO = 'Divorcio';
    protected const LIBRO = 'libro de divorcios';
    protected const FECHA = 'FechaSentencia';
    protected const NECESARIOS = ['FechaSentencia' => 'fecha de la sentencia', 'FechaEjecutoria' => 'fecha en que quedó ejecutoriada',
        'FuncionarioNotario' => 'juez o funcionario', 'CausaDivorcio' => 'causa del divorcio'];

    /** Las partidas de divorcio hablan de cancelar la del matrimonio o una cuota, no el propio divorcio. */
    public function pareceCancelada(): bool
    {
        return false;
    }

    protected function redactar(): string
    {
        $t = 'Los señores ' . $this->conyuge('Esposo', false) . '; y ' . $this->conyuge('Esposa', true)
            . '; quienes contrajeron matrimonio ' . $this->momento('HoraMatrimonio', 'FechaMatrimonio') . $this->en($this->v('LugarMatrimonio'))
            . '; han obtenido el divorcio, según sentencia pronunciada';
        if ($x = $this->momento('HoraSentencia', 'FechaSentencia')) $t .= ' ' . $x;
        if ($this->v('FuncionarioNotario') !== '') {
            $t .= ', por ' . $this->sinPreposicion($this->v('FuncionarioNotario')) . ($this->v('Cargo') !== '' ? ', ' . $this->v('Cargo') : '');
        }
        if ($x = $this->momento('HoraEjecutoriada', 'FechaEjecutoria')) $t .= ', y ejecutoriada ' . $x;
        if ($this->v('NumeroOficio') !== '') {
            $t .= ', comunicada en oficio número ' . $this->v('NumeroOficio') . ($this->v('NumeroOficioGuion') !== '' ? '-' . $this->v('NumeroOficioGuion') : '');
            if ($f = $this->fecha('FechaOficio')) $t .= ', de fecha ' . self::fechaLetras($f);
        }

        return $this->cerrar([$t, $this->v('CausaDivorcio') !== '' ? 'Causa del divorcio: ' . $this->v('CausaDivorcio') : '']);
    }

    protected function avisosPropios(): array
    {
        $boda = $this->fecha('FechaMatrimonio');
        $sentencia = $this->fecha('FechaSentencia');
        $firme = $this->fecha('FechaEjecutoria');

        return array_filter([
            $boda && $sentencia && $boda->gt($sentencia) ? 'La fecha del matrimonio es posterior a la sentencia.' : null,
            $firme && $sentencia && $firme->startOfDay()->lt($sentencia->startOfDay()) ? 'La sentencia aparece ejecutoriada antes de pronunciarse.' : null,
        ]);
    }

    private function conyuge(string $q, bool $fem): string
    {
        $t = $this->persona([
            'nombre' => ["Nombre$q", "PrimerApellido$q", "SegundoApellido$q"], 'conocido' => "C/P_$q", 'edad' => "Edad$q",
            'profesion' => "IdProfesion$q", 'origen' => "LugarNacimiento$q", 'domicilio' => "Domicilio$q",
            'nacionalidad' => "IdNacionalidad$q", 'dui' => "DUI_$q", 'nomDoc' => "NomDoc$q", 'numDoc' => "NumDoc$q",
        ], $fem);
        $padres = array_filter([
            $this->persona(['nombre' => ["Padre$q"], 'conocido' => "C/P_Padre$q", 'profesion' => "IdProfesionPadre$q"], false),
            $this->persona(['nombre' => ["Madre$q"], 'conocido' => "C/P_Madre$q", 'profesion' => "IdProfesionMadre$q"], true),
        ]);

        return $t . ($padres ? ', ' . ($fem ? 'hija' : 'hijo') . ' de ' . implode(' y de ', $padres) : '');
    }
}
