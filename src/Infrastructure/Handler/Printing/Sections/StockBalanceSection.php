<?php

declare(strict_types=1);

namespace App\Infrastructure\Handler\Printing\Sections;

use App\Infrastructure\Handler\Printing\Shared\PrintText;
use Mike42\Escpos\Printer;

final class StockBalanceSection extends AbstractSection
{
    public function print(Printer $printer, PrintText $text, object $data): void
    {
        $width = strlen(rtrim($this->separator));
        $quantityWidth = intdiv($width, 3);

        $printer->setFont(Printer::FONT_B);
        $text($this->separator, false);
        $printer->setTextSize(2, 1);
        $this->printTitle($printer, $text, 'CUADRE DE STOCK');
        $printer->setTextSize(1, 1);
        $printer->setFont(Printer::FONT_B);
        $text($this->separator, false);

        $text('CUADRE N°: ' . $data->number);
        foreach ($this->wrapWords('ALMACÉN: ' . $data->warehouse, $width) as $line) {
            $text($line);
        }
        $text('FECHA Y HORA: ' . $data->date);
        $printer->feed();

        $text($this->separator, false);
        $printer->setDoubleStrike();
        $text('PRODUCTO / INSUMO');
        $text(sprintf('%*s%*s%*s', $quantityWidth, 'INGRESO', $quantityWidth, 'SALIDA', $quantityWidth, 'STOCK FINAL'));
        $printer->setDoubleStrike(false);
        $text($this->separator, false);

        foreach ($data->items as [$name, $unit, $entered, $removed, $remaining]) {
            $label = $name . ' (' . mb_strtolower($unit) . ')';
            foreach ($this->wrapWords($label, $width) as $line) {
                $text($line);
            }
            $text(sprintf('%*s%*s', $quantityWidth, $this->formatStock($entered), $quantityWidth, $this->formatStock($removed)), false);
            $printer->setEmphasis();
            $text(sprintf('%*s', $quantityWidth, $this->formatStock($remaining)));
            $printer->setEmphasis(false);
        }

        $text($this->separator, false);
        $this->printTitle($printer, $text, 'ARTÍCULOS AJUSTADOS: ' . count($data->items));
    }
}
