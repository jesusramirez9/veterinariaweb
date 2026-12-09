<?php

namespace App\Http\Controllers;

use App\Models\Certificado;
use App\Models\Comprobante;
use App\Models\Factura;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ComprobanteController extends Controller
{
    /**
     * PDF, XML o CDR de un comprobante. El personal con acceso a SUNAT o Facturación ve todos;
     * el cliente, solo los suyos.
     */
    public function descargar(Request $request, Comprobante $comprobante, string $formato): Response
    {
        $user = $request->user();
        abort_unless($user && ($comprobante->user_id === $user->id || $user->can('ver-sunat') || $user->can('ver-facturacion')), 403);

        $nombre = config('clinica.empresa.ruc').'-'.($comprobante->tipo === 'factura' ? '01' : '03').'-'.$comprobante->folio();

        return match ($formato) {
            'xml' => response((string) $comprobante->xml, 200, ['Content-Type' => 'application/xml', 'Content-Disposition' => 'attachment; filename="'.$nombre.'.xml"']),
            'cdr' => $comprobante->cdr
                ? response($comprobante->cdr, 200, ['Content-Type' => 'application/xml', 'Content-Disposition' => 'attachment; filename="R-'.$nombre.'.xml"'])
                : abort(404, 'SUNAT aún no devuelve la constancia de recepción (CDR) de este comprobante.'),
            'pdf' => Pdf::loadView('pdf.comprobante', ['c' => $comprobante->load('items')])->download($nombre.'.pdf'),
            default => abort(404),
        };
    }

    public function factura(Factura $factura): Response
    {
        return Pdf::loadView('pdf.factura', ['f' => $factura->load('items', 'user', 'mascota')])->download($factura->codigo.'.pdf');
    }

    public function certificado(Certificado $certificado): Response
    {
        abort_unless($certificado->firmado_at !== null, 404, 'El certificado aún no está firmado.');

        return Pdf::loadView('pdf.certificado', ['cert' => $certificado->load('mascota.user', 'firmante')])->download($certificado->codigo.'.pdf');
    }
}
