<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Support\Certificacion\Certificacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Mpdf\Mpdf;

class CertificacionController extends Controller
{
    private const TRATAMIENTOS = ['La Infrascrita', 'El Infrascrito'];

    /** Pantalla previa: texto que se certificará, avisos y quién firma. */
    public function formulario(Request $request, $id, string $tipo)
    {
        $c = Certificacion::de($tipo, $id);
        // Quien firma se recuerda en este equipo para no escribirlo cada vez.
        $firma = json_decode((string) $request->cookie('cert_firma'), true) ?: [];

        return view('admin.certificacion.formulario', [
            'tipo'         => $tipo,
            'p'            => $c->partida(),
            'c'            => $c,
            'tratamientos' => self::TRATAMIENTOS,
            'firma'        => $firma + [
                'tratamiento' => self::TRATAMIENTOS[0],
                'firmante'    => '',
                'cargo'       => DB::table('PARAMETROS')->value('TextoCargoJefeRef') ?: 'Jefa del Registro del Estado Familiar',
            ],
            'confronto'    => Auth::user()->nombre,
        ]);
    }

    /** PDF. Sin confirmar el cotejo con el libro sale marcado como borrador. */
    public function pdf(Request $request, $id, string $tipo)
    {
        $c = Certificacion::de($tipo, $id);
        $d = $request->validate([
            'cotejada'    => ['nullable', 'boolean', Rule::prohibitedIf($c->pareceCancelada())],
            'observaciones' => ['nullable', 'boolean'],
            'tratamiento' => ['required', Rule::in(self::TRATAMIENTOS)],
            'firmante'    => ['nullable', 'required_if_accepted:cotejada', 'string', 'max:100'],
            'cargo'       => ['required', 'string', 'max:100'],
            'confronto'   => ['nullable', 'required_if_accepted:cotejada', 'string', 'max:100'],
        ], [
            'cotejada.prohibited'            => 'Esta partida parece cancelada: solo se puede generar como borrador.',
            'firmante.required_if_accepted'  => 'Escriba el nombre de quien firma.',
            'confronto.required_if_accepted' => 'Escriba quién confrontó la partida con el libro.',
        ], ['cargo' => 'cargo']);

        $html = view('admin.certificacion.pdf', [
            'p' => $c->partida(), 'c' => $c, 'd' => $d, 'hoy' => now('America/El_Salvador'),
        ])->render();

        $mpdf = new Mpdf(['format' => 'Letter', 'margin_top' => 15, 'margin_bottom' => 18, 'margin_left' => 20, 'margin_right' => 20]);
        $mpdf->SetTitle('Certificación de partida de ' . mb_strtolower($c::ACTO));
        $mpdf->SetHTMLFooter('<table width="100%" style="font-size:8pt"><tr><td><i>Cualquier alteración anula la presente certificación.</i></td><td align="right">Página {PAGENO} de {nbpg}</td></tr></table>');
        if (empty($d['cotejada'])) {
            $mpdf->SetWatermarkText('BORRADOR SIN VALIDEZ', 0.1);
            $mpdf->showWatermarkText = true;
        }
        $mpdf->WriteHTML($html);

        $firma = json_encode(['tratamiento' => $d['tratamiento'], 'firmante' => $d['firmante'] ?? '', 'cargo' => $d['cargo']]);

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="certificacion-' . $tipo . '-' . $id . '.pdf"',
            'Cache-Control'       => 'no-store, private',
        ])->cookie('cert_firma', $firma, 60 * 24 * 365);
    }
}
