<?php

namespace App\Support;

use App\Models\Comprobante;

/**
 * XML UBL 2.1 simplificado del comprobante. TODO: el OSE/PSE real exige el XML firmado
 * con el certificado digital de la empresa; aquí se genera sin firma, solo para la demo.
 */
class XmlComprobante
{
    public static function generar(Comprobante $c): string
    {
        $e = fn (string $v) => htmlspecialchars($v, ENT_XML1);
        $tipoDoc = $c->tipo === 'factura' ? '01' : '03';
        $empresa = config('clinica.empresa');
        $lineas = '';

        foreach ($c->items as $i => $item) {
            $n = $i + 1;
            $lineas .= <<<XML

              <cac:InvoiceLine>
                <cbc:ID>{$n}</cbc:ID>
                <cbc:InvoicedQuantity unitCode="NIU">{$item->cantidad}</cbc:InvoicedQuantity>
                <cbc:LineExtensionAmount currencyID="PEN">{$item->total}</cbc:LineExtensionAmount>
                <cac:Item><cbc:Description>{$e($item->descripcion)}</cbc:Description></cac:Item>
                <cac:Price><cbc:PriceAmount currencyID="PEN">{$item->precio_unitario}</cbc:PriceAmount></cac:Price>
              </cac:InvoiceLine>
            XML;
        }

        return <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
          <cbc:UBLVersionID>2.1</cbc:UBLVersionID>
          <cbc:ID>{$c->folio()}</cbc:ID>
          <cbc:IssueDate>{$c->created_at?->toDateString()}</cbc:IssueDate>
          <cbc:InvoiceTypeCode>{$tipoDoc}</cbc:InvoiceTypeCode>
          <cbc:DocumentCurrencyCode>PEN</cbc:DocumentCurrencyCode>
          <cac:AccountingSupplierParty><cbc:CustomerAssignedAccountID>{$empresa['ruc']}</cbc:CustomerAssignedAccountID><cbc:RegistrationName>{$e($empresa['razon_social'])}</cbc:RegistrationName></cac:AccountingSupplierParty>
          <cac:AccountingCustomerParty><cbc:CustomerAssignedAccountID>{$e($c->cliente_documento)}</cbc:CustomerAssignedAccountID><cbc:RegistrationName>{$e($c->cliente_nombre)}</cbc:RegistrationName></cac:AccountingCustomerParty>
          <cac:TaxTotal><cbc:TaxAmount currencyID="PEN">{$c->igv}</cbc:TaxAmount></cac:TaxTotal>
          <cac:LegalMonetaryTotal><cbc:LineExtensionAmount currencyID="PEN">{$c->subtotal}</cbc:LineExtensionAmount><cbc:PayableAmount currencyID="PEN">{$c->total}</cbc:PayableAmount></cac:LegalMonetaryTotal>{$lineas}
        </Invoice>
        XML;
    }
}
