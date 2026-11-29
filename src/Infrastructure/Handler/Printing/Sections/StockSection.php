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
    private const int PAPER_WIDTH = 48;

    public function print(Printer $printer, PrintText $text, object $data): void
    {
        if (empty($data->kardex)) {
            return;
        }

        $printer->feed();
        $text($this->separator, false);
        $this->printTitle($printer, $text, 'MOVIMIENTO DE STOCK');
        $text('Inicial = anterior + ingresos');
        $text('Final = inicial - salidas');

        foreach ($data->kardex as [$warehouse, $rows]) {
            $text($this->separator, false);
            $text('ALMACEN: ' . $warehouse);
            $text(sprintf(
                '%9s%9s%9s%9s%9s',
                'Anterior',
                'Ingresos',
                'Inicial',
                'Salidas',
                'Final'
            ));
            $text($this->separator, false);

            foreach ($rows as [$name, $previous, $entries, $initial, $exits, $final]) {
                foreach (mb_str_split(trim((string) $name), self::PAPER_WIDTH, 'UTF-8') as $line) {
                    $text($line);
                }

                $text(sprintf(
                    '%9s%9s%9s%9s%9s',
                    $this->formatStock($previous),
                    $this->formatStock($entries),
                    $this->formatStock($initial),
                    $this->formatStock($exits),
                    $this->formatStock($final),
                ));
            }
        }

        $text($this->separator, false);
    }

    private function formatStock(float|int|string $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
    }
}
