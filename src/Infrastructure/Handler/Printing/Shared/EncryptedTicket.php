<?php

declare(strict_types=1);

namespace App\Infrastructure\Handler\Printing\Shared;

use InvalidArgumentException;
use JsonException;
use RuntimeException;
use stdClass;

final class EncryptedTicket
{
    /**
     * @throws JsonException
     */
    public static function decode(string $payload, string $context): stdClass
    {
        $key = getenv('STOCK_BALANCE_PRINT_KEY');
        if ($key === false || strlen($key) !== 64 || !ctype_xdigit($key)) {
            throw new RuntimeException('El agente no tiene configurada la clave de impresión.');
        }

        $decoded = base64_decode($payload, true);
        if ($decoded === false || strlen($decoded) <= 28) {
            throw new InvalidArgumentException('Los datos de impresión son inválidos.');
        }

        // Formato v1: nonce (12 bytes), etiqueta GCM (16 bytes), texto cifrado.
        $compressed = openssl_decrypt(
            substr($decoded, 28),
            'aes-256-gcm',
            hex2bin($key),
            OPENSSL_RAW_DATA,
            substr($decoded, 0, 12),
            substr($decoded, 12, 16),
            $context
        );
        if ($compressed === false) {
            throw new InvalidArgumentException('El agente no pudo verificar los datos de impresión.');
        }

        $json = gzinflate($compressed);
        if ($json === false) {
            throw new InvalidArgumentException('Los datos de impresión son inválidos.');
        }

        return json_decode($json, flags: JSON_THROW_ON_ERROR);
    }
}
