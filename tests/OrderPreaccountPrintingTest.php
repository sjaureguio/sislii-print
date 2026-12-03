<?php

declare(strict_types=1);

namespace Tests;

use App\Infrastructure\Handler\Printing\OrderHandler;
use PHPUnit\Framework\TestCase;

final class OrderPreaccountPrintingTest extends TestCase
{
    /** @dataProvider commandResults */
    public function testItPrintsPreaccountOnlyAfterAllCommandsSucceed(array $results, array $expectedCalls): void
    {
        $calls = [];
        $handler = $this->createPartialMock(OrderHandler::class, ['printCommand', 'printPreAccount']);
        $handler->method('printCommand')->willReturnCallback(function (object $command) use (&$calls, $results): array {
            $calls[] = $command->area->name;

            return ['success' => $results[$command->area->name]];
        });
        $handler->method('printPreAccount')->willReturnCallback(function () use (&$calls): array {
            $calls[] = 'CAJA';

            return ['success' => true];
        });

        $command = (object) ['areas' => [(object) ['name' => 'Cocina'], (object) ['name' => 'Barra']]];
        $result = $handler->printCommandThenPreaccount($command, (object) []);

        self::assertSame($expectedCalls, $calls);
        self::assertSame(in_array('CAJA', $expectedCalls, true), $result['success']);
    }

    public static function commandResults(): array
    {
        return [
            'all commands printed first' => [['Cocina' => true, 'Barra' => true], ['Cocina', 'Barra', 'CAJA']],
            'a failed command still permits the other command' => [['Cocina' => false, 'Barra' => true], ['Cocina', 'Barra']],
        ];
    }
}
