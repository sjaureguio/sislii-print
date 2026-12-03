<?php

declare(strict_types=1);

namespace App\Infrastructure\Handler\Printing;

use App\Domain\Printing\Printing;
use App\Infrastructure\Handler\Printing\Sections\StockBalanceSection;
use App\Infrastructure\Handler\Printing\Shared\Connector;
use App\Infrastructure\Handler\Printing\Shared\PrintText;
use Exception;

final class StockBalanceHandler
{
    /**
     * @throws Exception
     */
    public function print(object $data): void
    {
        $printer = (new Connector($data->printer))->getPrinter();

        try {
            $printer->initialize();
            $section = new StockBalanceSection(Printing::SEPARATOR42);
            $section->print($printer, new PrintText($printer), $data);

            $printer->feed(3);
            $printer->cut();
        } finally {
            $printer->close();
        }
    }
}
