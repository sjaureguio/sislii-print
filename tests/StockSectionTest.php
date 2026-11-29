<?php

declare(strict_types=1);

namespace Tests;

use App\Infrastructure\Handler\Printing\Sections\StockSection;
use App\Infrastructure\Handler\Printing\Shared\PrintText;
use Mike42\Escpos\Printer;
use PHPUnit\Framework\TestCase;

class StockSectionTest extends TestCase
{
    public function testPrintsCompactBalancesGroupedByWarehouse(): void
    {
        $lines = [];
        $printer = $this->getMockBuilder(Printer::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['text', 'feed', 'setFont', 'setDoubleStrike', 'setJustification'])
            ->getMock();
        $printer->method('text')->willReturnCallback(function (string $line) use (&$lines): void {
            $lines[] = rtrim($line, "\n");
        });

        $data = (object) [
            'kardex' => [
                ['Almacén principal', [['Café molido', 10, 2.5, 12.5, 1.25, 11.25]]],
                ['Barra', [['Agua', 0, 3, 3, 1, 2]]],
            ],
        ];

        (new StockSection(str_repeat('=', 48) . "\n"))->print($printer, new PrintText($printer), $data);

        self::assertContains('MOVIMIENTO DE STOCK', $lines);
        self::assertContains('ALMACEN: Almacén principal', $lines);
        self::assertContains('ALMACEN: Barra', $lines);
        self::assertContains('Café molido', $lines);
        self::assertContains('Agua', $lines);
        self::assertContains(
            sprintf('%9s%9s%9s%9s%9s', '10', '2.5', '12.5', '1.25', '11.25'),
            $lines,
        );
        self::assertContains(
            sprintf('%9s%9s%9s%9s%9s', '0', '3', '3', '1', '2'),
            $lines,
        );
    }
}
