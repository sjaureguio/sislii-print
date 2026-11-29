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
        $buffer = '';
        $emphasized = false;
        $boldFragments = [];
        $titleSizes = [];
        $printer = $this->getMockBuilder(Printer::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['text', 'feed', 'setFont', 'setDoubleStrike', 'setJustification', 'setTextSize', 'setEmphasis'])
            ->getMock();
        $printer->method('setEmphasis')->willReturnCallback(function (bool $on = true) use (&$emphasized): void {
            $emphasized = $on;
        });
        $printer->method('setTextSize')->willReturnCallback(function (int $width, int $height) use (&$titleSizes): void {
            $titleSizes[] = [$width, $height];
        });
        $printer->method('text')->willReturnCallback(function (string $chunk) use (&$lines, &$buffer, &$emphasized, &$boldFragments): void {
            if ($emphasized) {
                $boldFragments[] = $chunk;
            }
            $buffer .= $chunk;
            while (($end = strpos($buffer, "\n")) !== false) {
                $lines[] = substr($buffer, 0, $end);
                $buffer = substr($buffer, $end + 1);
            }
        });

        $data = (object) [
            'kardex' => [
                ['Almacén principal', [
                    ['Café molido', 10, 2.5, 12.5, 1.25, 11.25],
                    ['GASEOSA INCA KOLA 1.5L VIDRIO', 25, 0, 25, 6, 19],
                ]],
                ['Barra', [['Agua', 0, 3, 3, 1, 2]]],
            ],
        ];

        (new StockSection(str_repeat('=', 64) . "\n"))->print($printer, new PrintText($printer), $data);

        self::assertContains('MOVIMIENTOS DE KARDEX', $lines);
        self::assertContains('ALMACEN: Almacén principal', $lines);
        self::assertContains('ALMACEN: Barra', $lines);
        self::assertContains('  VIDRIO', $lines);
        self::assertContains(
            str_pad('PRODUCTO / INSUMO', 24) . sprintf('%8s%8s%8s%8s%8s', 'Ant.', 'Ing.', 'Inic.', 'Sal.', 'Final'),
            $lines,
        );
        self::assertContains([2, 1], $titleSizes);
        self::assertContains(
            'Café molido' . str_repeat(' ', 24 - mb_strlen('Café molido'))
                . sprintf('%8s%8s%8s%8s%8s', '10', '2.5', '12.5', '1.25', '11.25'),
            $lines,
        );
        self::assertContains(
            str_pad('Agua', 24) . sprintf('%8s%8s%8s%8s%8s', '0', '3', '3', '1', '2'),
            $lines,
        );
        self::assertContains(sprintf('%8s', '11.25') . "\n", $boldFragments);
        self::assertContains(sprintf('%8s', '2') . "\n", $boldFragments);
        self::assertCount(5, $boldFragments);
        self::assertContains(str_repeat('=', 64), $lines);
        foreach ($lines as $line) {
            self::assertLessThanOrEqual(64, mb_strlen($line));
        }
    }
}
