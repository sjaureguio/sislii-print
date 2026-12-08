<?php

namespace App\Infrastructure\Handler\Printing\Shared;

use Mike42\Escpos\Printer;

class PrintInvoiceTotal
{
    private Printer $printer;
    private object $document;
    private PrintText $printText;

    public function __construct(Printer $printer, object $document)
    {
        $this->printer = $printer;
        $this->document = $document;
        $this->printText = new PrintText($this->printer);
    }

    /**
     * @param string|null $taxRegimeId
     * @param string $docTypeId
     * @return void
     */
    public function printTotals(string|null $taxRegimeId, string $docTypeId): void
    {
        $this->printer->setJustification(Printer::JUSTIFY_RIGHT);
        $printTaxDetails = $taxRegimeId !== null && $taxRegimeId !== '01' && $docTypeId !== '80';
        if (($printTaxDetails || ($this->document->checkout_discount_amount ?? 0) > 0) && $this->document->total_discount > 0) {
            $discount = str_pad(number_format((float) $this->document->total_discount, 2), 12, ' ', STR_PAD_LEFT);
            $this->printText->new("DSCTO. TOTAL: {$this->document->currency} $discount");
        }

        if ($printTaxDetails) {
            if ($this->document->total_exportation > 0) {
                $fmtTotalExportation = number_format(floatval($this->document->total_exportation), 2);
                $totalExportation = str_pad($fmtTotalExportation, 12, ' ', STR_PAD_LEFT);
                $this->printText->new("OP. EXPORTACIÓN: {$this->document->currency} $totalExportation");
            }

            if ($this->document->total_free > 0) {
                $fmtTotalFree = number_format(floatval($this->document->total_free), 2);
                $totalFree = str_pad($fmtTotalFree, 12, ' ', STR_PAD_LEFT);
                $this->printText->new("OP. GRATUITAS: {$this->document->currency} $totalFree");
            }

            if ($this->document->total_unaffected > 0) {
                $fmtTotalUnaffected = number_format(floatval($this->document->total_unaffected), 2);
                $totalUnaffected = str_pad($fmtTotalUnaffected, 12, ' ', STR_PAD_LEFT);
                $this->printText->new("OP. INAFECTAS: {$this->document->currency} $totalUnaffected");
            }

            if ($this->document->total_exonerated > 0) {
                $fmtTotalExonerated = number_format(floatval($this->document->total_exonerated), 2);
                $totalExonerated = str_pad($fmtTotalExonerated, 12, ' ', STR_PAD_LEFT);
                $this->printText->new("OP. EXONERADAS: S/ $totalExonerated");
            }

            if ($this->document->total_taxed > 0) {
                $fmtTotalTaxed = number_format(floatval($this->document->total_taxed), 2);
                $totalTaxed = str_pad($fmtTotalTaxed, 12, ' ', STR_PAD_LEFT);
                $this->printText->new("OP. GRAVADAS: {$this->document->currency} $totalTaxed");
            }

            if ($this->document->total_plastic_bag_taxes > 0) {
                $fmtTotalPlastic = number_format(floatval($this->document->total_plastic_bag_taxes), 2);
                $total_plastic_bag_taxes = str_pad($fmtTotalPlastic, 12, ' ', STR_PAD_LEFT);
                $this->printText->new("ICBPER: {$this->document->currency} $total_plastic_bag_taxes");
            }

            if ($this->document->total_igv > 0) {
                $fmtTotalIgv = number_format(floatval($this->document->total_igv), 2);
                $total_igv = str_pad($fmtTotalIgv, 12, ' ', STR_PAD_LEFT);
                $this->printText->new("IGV: {$this->document->currency} $total_igv");
            }
        }

        if (($this->document->delivery_fee ?? 0) > 0) {
            $delivery = number_format((float) $this->document->delivery_fee, 2);
            $label = 'Cargo por delivery';
            if (($this->document->delivery_fee_taxable ?? false) && $taxRegimeId !== null && $taxRegimeId !== '01' && $docTypeId !== '80') {
                $label .= ' (incluido)';
            }
            $this->printText->new($label);
            $this->printText->new("{$this->document->currency} $delivery");
        }

        if (($this->document->card_payment_fee ?? 0) > 0) {
            $fee = number_format((float) $this->document->card_payment_fee, 2);
            $label = 'Comisión por pago con tarjeta';
            if (($this->document->card_payment_fee_taxable ?? false) && $taxRegimeId !== null && $taxRegimeId !== '01' && $docTypeId !== '80') {
                $label .= ' (incluida)';
            }
            $this->printText->new($label);
            $this->printText->new("{$this->document->currency} $fee");
        }

        $fmtTotal = number_format(floatval($this->document->total), 2);
        $total = str_pad($fmtTotal, 12, ' ', STR_PAD_LEFT);

        $this->printer->setDoubleStrike();
        $this->printText->new("TOTAL: {$this->document->currency} $total");
    }
}
