<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\Printing\Printing;
use App\Infrastructure\Handler\Printing\Sections\StockBalanceSection;
use App\Infrastructure\Handler\Printing\Shared\PrintText;
use Mike42\Escpos\Printer;
use PHPUnit\Framework\TestCase;

final class StockBalanceSectionTest extends TestCase
{
    public function testPrintsWrappedItemsAndAlignedStockQuantities(): void
    {
        $chunks = [];
        $emphasis = false;
        $printer = $this->createMock(Printer::class);
        $printer->method('text')->willReturnCallback(function (string $text) use (&$chunks, &$emphasis): void {
            $chunks[] = [$text, $emphasis];
        });
        $printer->method('setEmphasis')->willReturnCallback(function (bool $on = true) use (&$emphasis): void {
            $emphasis = $on;
        });

        $data = (object) [
            'number' => 21,
            'warehouse' => 'Almacén principal de atención y despacho de pedidos',
            'date' => '02/12/2026 14:30',
            'items' => [
                ['Café molido tostado de especialidad', 'KILOGRAMOS', 0, 0.125, 9.875],
                ['Envases para llevar', 'UNIDADES', 9999999.999, 0, -9999999.999],
            ],
        ];

        (new StockBalanceSection(Printing::SEPARATOR42))->print($printer, new PrintText($printer), $data);

        $lines = explode("\n", implode('', array_column($chunks, 0)));
        self::assertContains('CUADRE DE STOCK', $lines);
        self::assertContains('CUADRE N°: 21', $lines);
        self::assertContains('despacho de pedidos', $lines);
        self::assertContains('FECHA Y HORA: 02/12/2026 14:30', $lines);
        self::assertContains(sprintf('%14s%14s%14s', 'INGRESO', 'SALIDA', 'STOCK FINAL'), $lines);
        self::assertContains('Café molido tostado de especialidad', $lines);
        self::assertContains('(kilogramos)', $lines);
        self::assertContains(sprintf('%14s%14s%14s', '0', '0.125', '9.875'), $lines);
        self::assertContains(sprintf('%14s%14s%14s', '9999999.999', '0', '-9999999.999'), $lines);
        self::assertContains([sprintf("%14s\n", '9.875'), true], $chunks);
        self::assertContains('ARTÍCULOS AJUSTADOS: 2', $lines);
        foreach ($lines as $line) {
            self::assertLessThanOrEqual(42, mb_strlen($line), $line);
        }
    }
}
