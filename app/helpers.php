<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Extrae y decodifica el payload de una request.
 * Todos los datos llegan como base64 + gzip en el query param 'data'.
 *
 * @param Request $request
 * @return mixed
 */
function validateAndDecode(Request $request): mixed
{
    return decodePrintTicket($request->getQueryParams()['data'] ?? null);
}

function decodePrintTicket(mixed $raw): object
{
    if (!is_string($raw) || $raw === '') {
        throw new InvalidArgumentException('Missing data');
    }

    $decoded = base64_decode($raw, true);
    if ($decoded === false) {
        throw new InvalidArgumentException('Invalid base64');
    }

    $decompressed = @gzinflate($decoded);
    if ($decompressed === false) {
        throw new InvalidArgumentException('Invalid gzip data');
    }

    $data = json_decode($decompressed);
    if (!is_object($data)) {
        throw new InvalidArgumentException('Invalid JSON');
    }

    return $data;
}

function closeTab(Response $response): Response
{
    $response->getBody()->write('<script>window.close()</script>');
    return $response;
}

function jsonResponse(Response $response, $data, int $status = 200): Response
{
    $response->getBody()->write(json_encode($data));
    return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
}

function printTicketReply(Response $response, array $result, int $errorStatus = 500): Response
{
    $response = $response
        ->withHeader('Content-Type', 'text/html; charset=utf-8')
        ->withHeader('Cache-Control', 'no-store')
        ->withHeader('Referrer-Policy', 'no-referrer')
        ->withHeader('Content-Security-Policy', "default-src 'none'; script-src 'unsafe-inline'; frame-ancestors 'none'");

    // Clear the ticket URL before leaving the page open.
    $response->getBody()->write('<script>history.replaceState(null, "", location.pathname)</script>');
    if ($result['success']) {
        return closeTab($response);
    }

    $message = htmlspecialchars($result['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $response->getBody()->write(
        '<meta charset="utf-8"><title>Impresión Sislii</title><h1>Impresión Sislii</h1><p>' . $message
        . '</p><button type="button" onclick="window.close()">Cerrar ventana</button>'
    );

    return $response->withStatus($errorStatus);
}
