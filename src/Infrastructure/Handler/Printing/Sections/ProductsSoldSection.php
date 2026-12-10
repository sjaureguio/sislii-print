<?php

namespace App\Infrastructure\Handler\Printing\Sections;

use App\Infrastructure\Handler\Printing\Shared\PrintText;
use Mike42\Escpos\Printer;

/**
 * SRP: responsable exclusivamente de la sección de productos vendidos.
 * Muestra el detalle por producto agrupado por categoría,
 * con subtotal, descuentos, cortesías y total neto vendido.
 */
class ProductsSoldSection extends AbstractSection
{
    // --- Constantes para el formato de la tabla de categorías ---
    private const int CAT_NAME_WIDTH = 34;
    private const int CAT_QTY_WIDTH = 7;
    private const int CAT_AMOUNT_WIDTH = 12;
    private const int CAT_PERCENT_WIDTH = 11;

    public function print(Printer $printer, PrintText $text, object $data): void
    {
        $productsSold = $data->products_sold;
        $totals = $productsSold->totals;
        // Los tickets anteriores solo incluyen los importes por producto y el total neto.
        $subtotal = (float) ($totals->subtotal ?? round(array_sum(array_column($productsSold->items, 'total')), 2));
        $grandTotal = (float) $totals->grand_total;
        $orderDiscounts = (float) ($totals->global_order_discounts ?? round($subtotal - $grandTotal, 2));
        $categories = $productsSold->by_category ?? $this->calculateCategorySales($productsSold->items, $subtotal);

        $printer->feed();
        $printer->setFont(Printer::FONT_B);
        $text($this->separator, false);
        $printer->setTextSize(2, 1);
        $this->printTitle($printer, $text, 'PRODUCTOS VENDIDOS');
        $printer->setTextSize(1, 1);
        $printer->setFont(Printer::FONT_B);
        $this->printProductTableHeader($printer, $text);
        $this->printProductItems($text, $productsSold->items);
        $this->printTotals($printer, $text, $subtotal, $orderDiscounts, $grandTotal);

        $this->printSalesByCategorySection($printer, $text, $categories);
    }

    private function printProductTableHeader(Printer $printer, PrintText $text): void
    {
        $printer->setJustification();
        $text($this->separator, false);
        $text(str_pad('CANT', 6) . str_pad('PRODUCTO', 40) . str_pad('P.U.', 9, ' ', STR_PAD_LEFT) . str_pad('TOTAL', 9, ' ', STR_PAD_LEFT));
        $text($this->separator, false);
        $printer->setDoubleStrike(false);
    }

    private function printProductItems(PrintText $text, array $items): void
    {
        foreach ($items as $item) {
            $qty = str_pad($item->quantity_sold, 6);
            $product = mb_substr($item->product_name, 0, 40);
            $product = $product . str_repeat(' ', 40 - mb_strlen($product));
            $unitP = str_pad(number_format((float)$item->unit_price, 2), 9, ' ', STR_PAD_LEFT);
            $total = str_pad(number_format((float)$item->total, 2), 9, ' ', STR_PAD_LEFT);
            $text($qty . $product . $unitP . $total);
        }
    }

    private function printTotals(
        Printer $printer,
        PrintText $text,
        float $subtotal,
        float $orderDiscounts,
        float $grandTotal,
    ): void {
        $text($this->separator, false);
        $printer->setJustification(Printer::JUSTIFY_RIGHT);
        $printer->setFont(Printer::FONT_B);
        $text('SUBTOTAL DE PRODUCTOS: ' . $this->formatAmount($subtotal));
        if ($orderDiscounts != 0) {
            $text('(-) DESCUENTOS DE PEDIDO: ' . $this->formatAmount($orderDiscounts));
        }
        $printer->setDoubleStrike();
        $text('TOTAL NETO VENDIDO: ' . $this->formatAmount($grandTotal));
        $printer->setDoubleStrike(false);
        $printer->setJustification();
        $printer->feed();
    }

    private function printSalesByCategorySection(Printer $printer, PrintText $text, array $categories): void
    {
        $text($this->separator, false);
        $this->printTitle($printer, $text, 'VENTAS POR CATEGORIA');
        $printer->setFont(Printer::FONT_B);

        $this->printCategoryTableHeader($text);
        foreach ($categories as $category) {
            $text($this->formatCategoryRow($category));
        }

        $text($this->separator, false);
        $printer->feed();
    }

    private function calculateCategorySales(array $items, float $subtotal): array
    {
        $categories = [];
        foreach ($items as $item) {
            $name = $item->category_name;
            $category = $categories[$name] ??= (object) [
                'category_name' => (string) $name,
                'quantity_sold' => 0,
                'total' => 0,
            ];
            $category->quantity_sold += $item->quantity_sold;
            $category->total += $item->total;
        }

        foreach ($categories as $category) {
            $category->total = round($category->total, 2);
            $category->percentage = $subtotal > 0 ? round(100 * $category->total / $subtotal, 2) : 0;
        }

        return $categories;
    }

    private function printCategoryTableHeader(PrintText $text): void
    {
        $text($this->separator, false);
        $header = str_pad('CATEGORIA', self::CAT_NAME_WIDTH)
                . str_pad('CANT.', self::CAT_QTY_WIDTH, ' ', STR_PAD_LEFT)
                . str_pad('IMPORTE', self::CAT_AMOUNT_WIDTH, ' ', STR_PAD_LEFT)
                . str_pad('% SUBTOTAL', self::CAT_PERCENT_WIDTH, ' ', STR_PAD_LEFT);
        $text($header);
        $text($this->separator, false);
    }

    private function formatCategoryRow(object $category): string
    {
        $name = $this->padRight((string) $category->category_name, self::CAT_NAME_WIDTH);
        $quantity = str_pad((string) $category->quantity_sold, self::CAT_QTY_WIDTH, ' ', STR_PAD_LEFT);
        $total = str_pad(number_format((float) $category->total, 2), self::CAT_AMOUNT_WIDTH, ' ', STR_PAD_LEFT);
        $percentage = str_pad(number_format((float) $category->percentage, 2) . '%', self::CAT_PERCENT_WIDTH, ' ', STR_PAD_LEFT);

        return $name . $quantity . $total . $percentage;
    }
}
