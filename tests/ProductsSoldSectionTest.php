<?php

declare(strict_types=1);

namespace Tests;

use App\Infrastructure\Handler\Printing\Sections\ProductsSoldSection;
use App\Infrastructure\Handler\Printing\Shared\PrintText;
use Mike42\Escpos\Printer;
use PHPUnit\Framework\TestCase;

class ProductsSoldSectionTest extends TestCase
{
    public function testItemsFillSixtyFourColumnsWithoutEmphasis(): void
    {
        $lines = [];
        $buffer = '';
        $font = Printer::FONT_A;
        $emphasized = false;
        $styledLines = [];
        $printer = $this->getMockBuilder(Printer::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['text', 'feed', 'setFont', 'setDoubleStrike', 'setJustification', 'setTextSize', 'setEmphasis'])
            ->getMock();
        $printer->method('setFont')->willReturnCallback(function (int $value = Printer::FONT_A) use (&$font): void {
            $font = $value;
        });
        $printer->method('setEmphasis')->willReturnCallback(function (bool $on = true) use (&$emphasized): void {
            $emphasized = $on;
        });
        $printer->method('text')->willReturnCallback(function (string $chunk) use (&$lines, &$buffer, &$font, &$emphasized, &$styledLines): void {
            $buffer .= $chunk;
            while (($end = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $end);
                $lines[] = $line;
                $styledLines[] = [$line, $font, $emphasized];
                $buffer = substr($buffer, $end + 1);
            }
        });

        $data = (object) [
            'products_sold' => (object) [
                'items' => [(object) [
                    'quantity_sold' => 2,
                    'product_name' => 'Café molido',
                    'unit_price' => 5,
                    'total' => 10,
                    'category_name' => 'Bebidas',
                ]],
                'totals' => (object) ['grand_total' => 10],
            ],
        ];

        (new ProductsSoldSection(str_repeat('=', 64) . "\n"))->print($printer, new PrintText($printer), $data);

        $itemLine = str_pad('2', 6) . 'Café molido' . str_repeat(' ', 40 - mb_strlen('Café molido'))
            . str_pad('5.00', 9, ' ', STR_PAD_LEFT) . str_pad('10.00', 9, ' ', STR_PAD_LEFT);
        self::assertContains($itemLine, $lines);
        self::assertContains([$itemLine, Printer::FONT_B, false], $styledLines);
        self::assertSame(64, mb_strlen($itemLine));
        self::assertContains(str_repeat('=', 64), $lines);
    }
}
