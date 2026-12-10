<?php

declare(strict_types=1);

namespace Tests;

use App\Infrastructure\Handler\Printing\Sections\IncomeSection;
use App\Infrastructure\Handler\Printing\Shared\PrintInvoiceTotal;
use App\Infrastructure\Handler\Printing\Shared\PrintText;
use Mike42\Escpos\Printer;
use PHPUnit\Framework\TestCase;

class CardPaymentFeePrintingTest extends TestCase
{
    public function testInvoicePrintsCommissionAndTotal(): void
    {
        $lines = [];
        $printer = $this->mockPrinter($lines);
        $document = (object) [
            'currency' => 'S/', 'delivery_fee' => 8.25, 'card_payment_fee' => 3.5, 'total' => 106.75,
            'checkout_discount_amount' => 5.00, 'total_discount' => 5.00,
        ];

        (new PrintInvoiceTotal($printer, $document))->printTotals('01', '80');

        self::assertContains("Comisión por pago con tarjeta\n", $lines);
        self::assertContains("S/ 3.50\n", $lines);
        self::assertContains("Cargo por delivery\n", $lines);
        self::assertContains("S/ 8.25\n", $lines);
        self::assertMatchesRegularExpression('/DSCTO\. TOTAL: S\/ +5\.00/', implode('', $lines));
        self::assertStringContainsString('106.75', implode('', $lines));
    }

    public function testClosurePrintsCollectedCommissionsWithoutAddingThemToSales(): void
    {
        $lines = [];
        $printer = $this->mockPrinter($lines);
        $data = (object) [
            'income' => (object) [
                'sales' => (object) [
                    'by_payment_method' => [], 'total_sales' => 111.75, 'delivery_fees' => 8.25, 'card_payment_fees' => 3.5,
                ],
                'movements' => (object) ['details' => []],
            ],
        ];

        (new IncomeSection(''))->print($printer, new PrintText($printer), $data);

        self::assertContains("Comisiones por pago con tarjeta\n", $lines);
        self::assertContains("S/ 3.50\n", $lines);
        self::assertContains("Cargos por delivery\n", $lines);
        self::assertContains("S/ 8.25\n", $lines);
        self::assertContains("TOTAL COBRADO: S/ 111.75\n", $lines);
    }

    private function mockPrinter(array &$lines): Printer
    {
        $printer = $this->getMockBuilder(Printer::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['text', 'feed', 'setFont', 'setDoubleStrike', 'setJustification', 'setTextSize'])
            ->getMock();
        $printer->method('text')->willReturnCallback(function (string $line) use (&$lines): void {
            $lines[] = $line;
        });

        return $printer;
    }
}
