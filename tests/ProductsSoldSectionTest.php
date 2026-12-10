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

    /** @dataProvider categoryPayloadVersions */
    public function testCategoryPercentagesUseTheProductSubtotal(bool $includesCategorySummary): void
    {
        $output = '';
        $printer = $this->getMockBuilder(Printer::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['text', 'feed', 'setFont', 'setDoubleStrike', 'setJustification', 'setTextSize'])
            ->getMock();
        $printer->method('text')->willReturnCallback(function (string $chunk) use (&$output): void {
            $output .= $chunk;
        });
        $products = (object) [
            'items' => [
                (object) ['category_name' => 'Pollos', 'product_name' => 'Pollo', 'quantity_sold' => 11, 'unit_price' => 20, 'total' => 208],
                (object) ['category_name' => 'Bebidas', 'product_name' => 'Gaseosa', 'quantity_sold' => 6, 'unit_price' => 8, 'total' => 64],
            ],
            'totals' => (object) ['grand_total' => 263.46],
        ];
        if ($includesCategorySummary) {
            $products->totals->subtotal = 272;
            $products->totals->global_order_discounts = 8.54;
            $products->by_category = [
                (object) ['category_name' => 'Pollos', 'quantity_sold' => 11, 'total' => 208, 'percentage' => 76.47],
                (object) ['category_name' => 'Bebidas', 'quantity_sold' => 6, 'total' => 64, 'percentage' => 23.53],
            ];
        }

        (new ProductsSoldSection(str_repeat('=', 64) . "\n"))->print(
            $printer,
            new PrintText($printer),
            (object) ['products_sold' => $products],
        );

        self::assertStringContainsString("SUBTOTAL DE PRODUCTOS: S/ 272.00\n", $output);
        self::assertStringContainsString("(-) DESCUENTOS DE PEDIDO: S/ 8.54\n", $output);
        self::assertStringContainsString("TOTAL NETO VENDIDO: S/ 263.46\n", $output);
        self::assertMatchesRegularExpression('/Pollos +11 +208\.00 +76\.47%/', $output);
        self::assertMatchesRegularExpression('/Bebidas +6 +64\.00 +23\.53%/', $output);
    }

    public static function categoryPayloadVersions(): array
    {
        return ['server-calculated categories' => [true], 'legacy ticket' => [false]];
    }
}
