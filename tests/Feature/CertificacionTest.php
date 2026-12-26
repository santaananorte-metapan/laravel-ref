<?php

namespace Tests\Feature;

use App\Models\Nacimiento;
use App\Support\Certificacion\Certificacion;
use App\Support\Certificacion\Nacimiento as CertNacimiento;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CertificacionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['profesion' => ['IdProfesion', 'Profesión'], 'nacionalidad' => ['IdNacionalidad', 'Nacionalidad']] as $tabla => $cols) {
            Schema::create($tabla, function ($t) use ($cols) { foreach ($cols as $c) $t->string($c)->nullable(); });
        }
        DB::table('nacionalidad')->insert(['IdNacionalidad' => 7, 'Nacionalidad' => 'salvadoreña']);
    }

    private function c(array $datos): Certificacion
    {
        return new CertNacimiento(new Nacimiento($datos + ['IdPartida' => 183, 'Sexo' => 'H', 'Nombre' => 'ANA', 'PrimerApellido' => 'PRUEBA',
            'FechaNacimiento' => '1981-08-01', 'HoraNacimiento' => '1899-12-30 01:21:00', 'Madre' => 'ROSA', 'EdadMadre' => 21, 'IdNacionalidadMadre' => 7]));
    }

    public function test_redacta_con_los_datos(): void
    {
        $c = $this->c(['Observaciones' => 'Nota legal./// EL REVFA', 'DUI_Madre' => '00066531 3']);
        $this->assertFalse($c->esLiteral());
        $this->assertSame('Partida Número Ciento Ochenta y Tres.-', $c->titulo());
        $this->assertSame('ANA PRUEBA, de sexo femenino, nació a la una hora y veintiún minutos del día primero de agosto de mil novecientos ochenta y uno; '
            . 'siendo hija de ROSA, de veintiún años de edad, de nacionalidad salvadoreña, con Documento Único de Identidad número 00066531-3.-', $c->cuerpo());
        $this->assertSame('Nota legal.', $c->observaciones());
    }

    public function test_la_literal_se_copia_y_nunca_pierde_marginaciones(): void
    {
        $lit = 'ANA PRUEBA, hembra, nació en el Cantón El Limo de esta jurisdicción.- VER MARG. N° 5 AÑO 2001.';
        $this->assertSame($lit, $this->c(['Cert_Lit' => $lit])->cuerpo());
        $this->assertSame('', $this->c(['Cert_Lit' => $lit, 'Marginaciones' => 'Ver Marg. Nº 5  AÑO 2001'])->marginaciones());
        $this->assertSame('VER MARG. N° 9 AÑO 2010', $this->c(['Cert_Lit' => $lit, 'Marginaciones' => 'VER MARG. N° 9 AÑO 2010'])->marginaciones());
        $this->assertSame('', $this->c(['Cert_Lit' => 'Partida Número Dos.- ANA' . str_repeat(' texto', 12)])->titulo());
    }

    public function test_transcripcion_guardada_en_observaciones(): void
    {
        $lit = 'REINA, hembra, nació a las siete horas del día dieciocho del corriente mes. ' . str_repeat('Dio estos datos su padre. ', 10) . 'Fin';
        $c = $this->c(['Observaciones' => "CANCELADA POR REPOSICION, PARTIDA 32, AÑO 2024\n\n.- $lit"]);
        $this->assertTrue($c->esLiteral());
        $this->assertSame($lit, $c->cuerpo());
        $this->assertStringStartsWith('CANCELADA POR REPOSICION, PARTIDA 32', $c->observaciones());
        $this->assertTrue($c->mencionaCancelacion());
        // con transcripción aparte, la cancelación anotada no se pierde
        $this->assertSame('CANCELADA', $this->c(['Cert_Lit' => $lit, 'Observaciones' => 'CANCELADA'])->observaciones());
    }

    public function test_avisa_cancelacion_y_faltantes(): void
    {
        $a = implode(' ', $this->c(['Marginaciones' => 'Cancélese; queda CANCELADA', 'HoraNacimiento' => null])->avisos());
        $this->assertStringContainsString('PARECE CANCELADA', $a);
        $this->assertStringContainsString('hora de nacimiento', $a);
    }

    public function test_matrimonio_defuncion_y_divorcio(): void
    {
        $m = new \App\Support\Certificacion\Matrimonio(new \App\Models\Matrimonio(['NombreNovio' => 'LUIS', 'PrimerApellidoNovio' => 'PAZ', 'EdadNovio' => 21, 'DomicilioNovio' => 'en la ciudad de Tappan',
            'IdEstadoFamiliarNovio' => 'S', 'PadreNovio' => 'JUAN PAZ', 'NombreNovia' => 'EVA', 'C/P_Novia' => 'EVITA', 'IdEstadoFamiliarNovia' => 'V',
            'FechaMatrimonio' => '2014-08-02', 'LugarMatrimonio' => 'en la ciudad de Metapán', 'Régimen Patrimonial' => 3]));
        $this->assertSame('LUIS PAZ, de veintiún años de edad, soltero, con domicilio en la ciudad de Tappan, hijo de JUAN PAZ; y EVA, conocida por EVITA, viuda; contrajeron matrimonio civil '
            . 'el día dos de agosto de dos mil catorce, en la ciudad de Metapán.- Régimen patrimonial: comunidad diferida.-', $m->cuerpo());

        $d = new \App\Support\Certificacion\Defuncion(new \App\Models\Defuncion(['Nombre' => 'ANA', 'Sexo' => 'F', 'EdadMeses' => 1, 'Edaddias' => 21, 'EdadHoras' => 1,
            'IdEstadoFamiliar' => 'I', 'FechaFallecimiento' => '2020-01-01', 'Motivo' => 'NEUMONIA', 'Marginaciones' => '////////REVFA', 'Observaciones' => 'REGISTRADA EN EL SISTEMA )))))))))']));
        $this->assertSame('ANA, de sexo femenino, de un mes, veintiún días y una hora de edad; falleció el día primero de enero de dos mil veinte, a consecuencia de NEUMONIA.-', $d->cuerpo());
        $this->assertFalse($d->tieneMarginacion());
        $this->assertSame('', $d->observaciones());
        $this->assertStringContainsString('código «I»', implode(' ', $d->avisos()));

        $v = new \App\Support\Certificacion\Divorcio(new \App\Models\Divorcio(['NombreEsposo' => 'LUIS', 'NombreEsposa' => 'EVA', 'FechaMatrimonio' => '2010-01-02',
            'FechaSentencia' => '2009-03-04', 'NumeroOficio' => '688', 'NumeroOficioGuion' => '06', 'CausaDivorcio' => 'MUTUO CONSENTIMIENTO']));
        $this->assertStringContainsString('oficio número 688-06.- Causa del divorcio: MUTUO CONSENTIMIENTO.-', $v->cuerpo());
        $this->assertStringContainsString('posterior a la sentencia', implode(' ', $v->avisos()));
    }

    public function test_solo_se_bloquean_las_partidas_canceladas(): void
    {
        foreach (['CANCELADA POR REPOSICION' => true, 'Rubricadascancelada por reconocimiento' => true, 'Cancélese el presente asiento' => true, 'CANDELADA: por' => true,
            'Anúlese la presente partida' => true, 'Cancélese la marginación 5' => false, 'declárese la nulidad del matrimonio entre' => false, 'Candelaria' => false,
            'canceló la multa respectiva' => false, 'Cancelese la marginación 5' => false, 'canceló la multa. CANCELADA por matrimonio' => true, 'Nota' => false] as $texto => $esperado) {
            $this->assertSame($esperado, $this->c(['Observaciones' => $texto])->pareceCancelada(), $texto);
            $this->assertSame($esperado, $this->c(['Marginaciones' => $texto])->pareceCancelada(), $texto);
        }
        $this->assertTrue((new \App\Support\Certificacion\Matrimonio(new \App\Models\Matrimonio(['Marginaciones' => 'Declárese la nulidad del matrimonio'])))->pareceCancelada());
        $this->assertFalse((new \App\Support\Certificacion\Divorcio(new \App\Models\Divorcio(['Observaciones' => 'la cual fue cancelada'])))->pareceCancelada());
    }

    public function test_sin_sesion_no_se_certifica(): void
    {
        foreach (array_keys(Certificacion::TIPOS) as $t) {
            $this->get("/partidas/$t/1/certificar")->assertRedirect(route('login.admin'));
            $this->post("/partidas/$t/1/certificacion")->assertRedirect(route('login.admin'));
        }
    }
}
