<?php

namespace App\Infrastructure\Handler\Printing\Sections;

use App\Infrastructure\Handler\Printing\Shared\PrintText;
use Mike42\Escpos\Printer;

/**
 * Imprime el resumen compacto del Kardex por almacén.
 * Cada fila contiene nombre, stock anterior, ingresos, inicial, salidas y final.
 */
class StockSection extends AbstractSection
{
    private const int NAME_WIDTH = 24;

    public function print(Printer $printer, PrintText $text, object $data): void
    {
        if (empty($data->kardex)) {
            return;
        }

        $printer->feed();
        $printer->setFont(Printer::FONT_B);
        // $text($this->separator, false);
        $printer->setFont();
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->setDoubleStrike();
        $printer->setTextSize(2, 1);
        $text('INVENTARIO');
        $printer->setTextSize(1, 1);
        $printer->setDoubleStrike(false);
        $printer->setFont(Printer::FONT_B);
        $printer->setJustification();
        //$text('Inicial = anterior + ingresos | Final = inicial - salidas');

        foreach ($data->kardex as [$warehouse, $rows]) {
            $text($this->separator, false);
            $text('ALMACEN: ' . $warehouse);
            $text(str_pad('PRODUCTO / INSUMO', self::NAME_WIDTH)
                . sprintf('%8s%8s%8s%8s', 'Ant.', 'Ing.', 'Inic.', 'Sal.'), false);
            $printer->setEmphasis();
            $text(sprintf('%8s', 'Final'));
            $printer->setEmphasis(false);
            $text($this->separator, false);

            foreach ($rows as [$name, $previous, $entries, $initial, $exits, $final]) {
                $nameParts = $this->wrapWords((string) $name, self::NAME_WIDTH);
                $firstPart = array_shift($nameParts) ?? '';
                $nameCell = $this->padRight($firstPart, self::NAME_WIDTH);

                $text($nameCell . sprintf(
                    '%8s%8s%8s%8s',
                    $this->formatStock($previous),
                    $this->formatStock($entries),
                    $this->formatStock($initial),
                    $this->formatStock($exits),
                ), false);
                $printer->setEmphasis();
                $text(sprintf('%8s', $this->formatStock($final)));
                $printer->setEmphasis(false);

                foreach ($nameParts as $part) {
                    $text('  ' . $part);
                }
            }
        }

        $text($this->separator, false);
    }

    private function formatStock(float|int|string $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
    }

}
