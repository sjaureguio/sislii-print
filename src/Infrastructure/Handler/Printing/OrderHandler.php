<?php

namespace App\Infrastructure\Handler\Printing;

use App\Infrastructure\Handler\Printing\Shared\Connector;
use App\Infrastructure\Handler\Printing\Shared\PrintText;
use Exception;
use Mike42\Escpos\Printer;
use Throwable;

class OrderHandler
{
    protected Printer $printer;
    protected string $separator;
    protected PrintText $text;

    public function __construct()
    {
         $this->separator = "------------------------------------------------\n";
    }

    public function printCommand(object $data): array
    {
        $prodArea = $data->area;

        try {
            $connector = new Connector($prodArea->printer);
            $this->getHeader($connector);
            $this->text->new('PEDIDO');
            $this->text->new('N° ' . $data->order_number);

            $this->printer->feed();

            if (isset($data->desk_name) && isset($data->salon_name)) {
                $this->text->new(join(' - ', [$data->salon_name, $data->desk_name]));
            }
            if ($data->sale_channel_id === '01' || $data->sale_channel_id === '04') {
                $this->text->new('PARA LLEVAR');
            }
            if ($data->sale_channel_id === '03') {
                $this->text->new('DELIVERY');
            }
            $this->printGeneralData($data);
            if (isset($data->note)) {
                $this->text->new("NOTA: " . $data->note);
            }
            $this->text->new($this->separator, false);
            $this->printer->setDoubleStrike();
            $this->text->new("CANT. PRODUCTO                                  ");
            $this->printer->setDoubleStrike(false);
            $this->text->new($this->separator, false);


            $this->printer->setTextSize(1, 1);
            $this->printer -> setFont();
            foreach ($prodArea->items as $item) {
                $product = mb_substr($item->name, 0, 58);
                $quantity = str_pad((string) $item->quantity, 6);
                $this->text->new($quantity . $product);
                $this->printItemNotes($item);
                if ($item->to_take_away && $data->sale_channel_id === '02') {
                    $this->text->new('      PARA LLEVAR');
                }
            }
            $this->printer->setTextSize(1, 1);
            $this->printer -> setFont();
            $this->text->new($this->separator, false);
            $this->printer->feed();
            $this->printer->cut();

            $this->printer->getPrintConnector()->write(PRINTER::ESC . "B" . chr(4) . chr(2));

            $this->printer->close();

            return [
                'success' => true,
                'message' => 'Pedido impreso con éxito.'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function printCommandThenPreaccount(object $command, object $preaccount): array
    {
        if (empty($command->areas)) {
            return ['success' => false, 'message' => 'El pedido no tiene comandas para imprimir.'];
        }

        if (!$this->printCommands($command)) {
            return [
                'success' => false,
                'message' => 'No se confirmaron todas las comandas. La precuenta no se imprimió.'
            ];
        }

        try {
            if ($this->printPreAccount($preaccount)['success']) {
                return ['success' => true, 'message' => 'Comandas y precuenta impresas.'];
            }
        } catch (Throwable) {
            // The commands already printed, so the caller must not repeat the batch.
        }

        return [
            'success' => false,
            'message' => 'Las comandas se imprimieron. No se confirmó la impresión de la precuenta.'
        ];
    }

    public function printOrderWithCancellation(object $data): array
    {
        $cancellation = $data->cancellation;
        $allNoticesPrinted = true;
        foreach ($cancellation->areas as $area) {
            try {
                $this->printCancellationNotice($data, $area, $cancellation->kind);
            } catch (Throwable) {
                $allNoticesPrinted = false;
            }
        }

        if (isset($data->preaccount)) {
            $commandResult = $this->printCommandThenPreaccount($data, $data->preaccount);
        } else {
            $commandResult = $this->printCommands($data)
                ? ['success' => true]
                : ['success' => false, 'message' => 'No se pudieron confirmar todas las comandas nuevas.'];
        }

        if ($allNoticesPrinted) {
            return $commandResult;
        }

        $message = 'No se pudieron confirmar todos los avisos de anulación o reducción.';
        if (!$commandResult['success']) {
            $message .= ' ' . $commandResult['message'];
        }

        return ['success' => false, 'message' => $message];
    }

    private function printCommands(object $command): bool
    {
        $allCommandsPrinted = true;
        foreach ($command->areas as $area) {
            $command->area = $area;
            try {
                if (!$this->printCommand($command)['success']) {
                    $allCommandsPrinted = false;
                }
            } catch (Throwable) {
                $allCommandsPrinted = false;
            }
        }

        return $allCommandsPrinted;
    }

    private function printCancellationNotice(object $order, object $area, string $kind): void
    {
        $title = match ($kind) {
            'full' => 'PEDIDO ANULADO',
            'item' => 'PRODUCTO ANULADO',
            'reduction' => 'CANTIDAD REDUCIDA',
        };
        $channel = match ($order->sale_channel_id) {
            '01' => 'VENTA RÁPIDA',
            '02' => 'SALÓN',
            '03' => 'DELIVERY',
            '04' => 'PARA LLEVAR',
            default => '',
        };

        $this->getHeader(new Connector($area->printer));
        try {
            $this->printer->setTextSize(1, 2);
            $this->printer->setEmphasis();
            $this->text->new($title);
            $this->text->new('PEDIDO #' . $order->order_number);
            $this->printer->setEmphasis(false);
            $this->printer->setTextSize(1, 1);

            $this->text->new($area->area_name);
            if (isset($order->desk_name, $order->salon_name)) {
                $this->text->new($order->salon_name . ' / Mesa ' . $order->desk_name);
            } elseif ($channel !== '') {
                $this->text->new($channel);
            }

            $this->printGeneralData($order);
            foreach ($area->items as $item) {
                $this->text->new($this->separator, false);
                $this->printer->setEmphasis();
                $this->text->new($item->name);
                $quantity = 'RETIRAR: ' . $item->quantity;
                if ($kind === 'reduction') {
                    $quantity .= '   RESTAN: ' . $item->remaining;
                }
                $this->text->new($quantity);
                $this->printer->setEmphasis(false);

                if ($item->to_take_away && $order->sale_channel_id === '02') {
                    $this->text->new('PARA LLEVAR');
                }
                $this->printItemNotes($item, 'Nota del producto: ');
                if (!empty($item->reason) && $item->reason !== 'No especificado') {
                    $this->text->new('Motivo: ' . $item->reason);
                }
            }

            $this->text->new($this->separator, false);
            $this->printer->feed(2);
            $this->printer->cut();
        } finally {
            $this->printer->close();
        }
    }

    private function printItemNotes(object $item, string $prefix = ''): void
    {
        $notes = $item->notes ?? null;
        if (is_string($notes)) {
            if (trim($notes) !== '') {
                $this->text->new($prefix . $notes);
            }

            return;
        }

        // The API includes printable modifiers and their quantities in the list of item notes.
        if (is_array($notes)) {
            foreach ($notes as $note) {
                if (is_string($note) && trim($note) !== '') {
                    $this->text->new(($prefix ?: '      ') . $note);
                }
            }
        }
    }

    public function printPreAccount(object $data): array
    {
        $printer = $data->printer;
        $saleChannelId = $data->sale_channel_id;

        try {
            $connector = new Connector($printer);
            $this->getHeader($connector);
            if ($saleChannelId === '03') {
                $this->text->new('TICKET DE ENVÍO');
                $this->text->new('N° ' . $data->delivery->number);
            } elseif ($saleChannelId === '04') {
                $this->text->new('TICKET DE ENVÍO');
                $this->text->new('N° ' . $data->order_number);
            } else {
                $this->text->new('PRE-CUENTA');
                $this->text->new('N° ' . $data->order_number);
            }

            $this->printer->feed();

            if (isset($data->desk_name) && isset($data->salon_name)) {
                $this->text->new(join(' - ', [$data->salon_name, $data->desk_name]));
            }

            $this->printGeneralData($data);

            $this->text->new($this->separator, false);
            $this->printer->setDoubleStrike();
            $this->text->new('CANT. PRODUCTO                      P.U. IMPORTE');
            $this->printer->setDoubleStrike(false);
            $this->text->new($this->separator, false);

            foreach ($data->items as $item) {
                $product = mb_substr($item->name, 0, 28);
                $product = $product . str_repeat(' ', 28 - mb_strlen($product));

                $quantity = str_pad((string)$item->quantity, 6);
                $unitPrice = str_pad(number_format($item->unit_price, 2), 6, ' ', STR_PAD_LEFT);
                $totalFmt = number_format($item->total, 2);
                $total = str_pad($totalFmt, 8, ' ', STR_PAD_LEFT);

                $this->text->new($quantity . $product . $unitPrice . $total);
                $this->printItemNotes($item);
                if ($item->discount && $item->discount->amount > 0) {
                    $this->text->new("      Descto: " . number_format($item->discount->amount, 2));
                }
                if ($item->is_courtesy) {
                    $this->text->new("      Cortesía");
                }
            }

            $this->text->new($this->separator);
            $this->printer->setJustification(Printer::JUSTIFY_RIGHT);
            $this->printer->setDoubleStrike();
            $this->printer->setTextSize(2, 1);
            $totalFmt = number_format($data->total, 2);
            $totalOrder = str_pad($totalFmt, 12, ' ', STR_PAD_LEFT);
            $this->text->new("Total S/ $totalOrder");

            $this->printer->feed();
            $this->printer->cut();
            $this->printer->close();

            return [
                'success' => true,
                'message' => 'Pre-Cuenta impresa con éxito.'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * @param Connector $connector
     * @return void
     * @throws Exception
     */
    public function getHeader(Connector $connector): void
    {
        $this->printer = $connector->getPrinter();
        $this->printer->initialize();

        $this->text = new PrintText($this->printer);

        $this->printer->setJustification(Printer::JUSTIFY_CENTER);
        $this->printer->setFont();
        $this->text->new($this->separator, false);
        $this->printer->setTextSize(2, 1);
    }

    /**
     * @param object $data
     * @return void
     */
    public function printGeneralData(object $data): void
    {
        $saleChannelId = $data->sale_channel_id;
        $this->printer->setTextSize(1, 1);
        $this->text->new($this->separator, false);
        $this->printer->feed();

        $this->printer->setJustification();
        $this->text->new("FECHA: " . $data->date);

        if (isset($data->user_name)) {
            $this->text->new("MOZO: " . $data->user_name);
        }

        if ($saleChannelId === '03' && isset($data->delivery)) {
            $delivery = $data->delivery;
            $this->printer->setJustification(Printer::JUSTIFY_CENTER);
            $this->text->new("DATOS DE ENVÍO");
            $this->printer->setJustification();
            if (isset($delivery->recipient_name)) {
                $this->text->new("CLIENTE: " . $delivery->recipient_name);
            }
            if (isset($delivery->recipient_phone)) {
                $this->text->new("TELÉFONO: " . $data->delivery->recipient_phone);
            }
            $this->text->new("DIRECCIÓN: " . $data->delivery->recipient_address);

            if (isset($delivery->payment_method)) {
                foreach ($delivery->payment_method as $payMethod) {
                    $this->text->new("M. PAGO: " . $payMethod->name);
                }
            }

            if (isset($delivery->note)) {
                $this->text->new("NOTAS: " . $data->delivery->note);
            }
        }

        if ($saleChannelId === '04' && isset($data->takeaway)) {
            $this->printer->setTextSize(2, 1);
            $this->text->new("CLIENTE: " . $data->takeaway->customer_name);
            $this->printer->setTextSize(1, 1);
        }
    }
}
