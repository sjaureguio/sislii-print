<?php

declare(strict_types=1);

namespace Tests;

use App\Infrastructure\Handler\Printing\OrderHandler;
use App\Infrastructure\Handler\Printing\Shared\Connector;
use App\Infrastructure\Handler\Printing\Shared\PrintText;
use Mike42\Escpos\PrintConnectors\DummyPrintConnector;
use Mike42\Escpos\Printer;
use PHPUnit\Framework\TestCase;

final class OrderModifierPrintingTest extends TestCase
{
    public function testPrintsPrintableModifiersAndNotesUnderTheCorrectProduct(): void
    {
        $output = '';
        $handler = $this->handlerRecording($output);
        $area = $this->areaWith([
            (object) ['name' => 'Pollo', 'quantity' => 2, 'notes' => ['Al punto', 'Ají amarillo ×2'], 'to_take_away' => true],
            (object) ['name' => 'Gaseosa', 'quantity' => 1, 'notes' => 'Sin hielo', 'to_take_away' => false],
            (object) ['name' => 'Agua', 'quantity' => 1, 'to_take_away' => false],
        ]);

        $result = $handler->printCommand((object) [
            'area' => $area, 'sale_channel_id' => '02', 'order_number' => 17, 'date' => '2026-12-10',
        ]);

        self::assertTrue($result['success']);
        self::assertStringContainsString(
            "2     Pollo\n      Al punto\n      Ají amarillo ×2\n      PARA LLEVAR\n1     Gaseosa\nSin hielo\n1     Agua\n",
            $output
        );
    }

    public function testKeepsPreparationVisibleInReductionNoticesAndPreaccounts(): void
    {
        $output = '';
        $handler = $this->handlerRecording($output);
        $item = (object) [
            'name' => 'Pollo', 'quantity' => 1, 'remaining' => 2, 'notes' => ['Ají amarillo ×2'], 'to_take_away' => false,
            'unit_price' => 20, 'total' => 20, 'discount' => null, 'is_courtesy' => false,
        ];
        $header = ['sale_channel_id' => '02', 'order_number' => 17, 'date' => '2026-12-10'];
        $area = $this->areaWith([$item]);

        $notice = $handler->printOrderWithCancellation((object) [
            ...$header, 'areas' => [], 'cancellation' => (object) ['kind' => 'reduction', 'areas' => [$area]],
        ]);
        $preaccount = $handler->printPreAccount((object) [
            ...$header, 'printer' => $area->printer, 'items' => [$item], 'total' => 20,
        ]);

        self::assertTrue($notice['success']);
        self::assertTrue($preaccount['success']);
        self::assertStringContainsString("RETIRAR: 1   RESTAN: 2\nNota del producto: Ají amarillo ×2\n", $output);
        self::assertStringContainsString("20.00\n      Ají amarillo ×2\n", $output);
    }

    private function handlerRecording(string &$output): OrderHandler
    {
        return new class ($output) extends OrderHandler {
            public function __construct(private string &$output)
            {
                parent::__construct();
            }

            public function getHeader(Connector $connector): void
            {
                $this->printer = new class ($this->output) extends Printer {
                    public function __construct(private string &$output)
                    {
                        parent::__construct(new DummyPrintConnector());
                    }

                    public function text(string $str): void
                    {
                        $this->output .= $str;
                    }
                };
                $this->text = new PrintText($this->printer);
            }
        };
    }

    private function areaWith(array $items): object
    {
        return (object) ['area_name' => 'Cocina', 'printer' => (object) [], 'items' => $items];
    }
}
