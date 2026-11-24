<?php

namespace App\Base;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class Json
{
    /** Lee el cuerpo de la petición como arreglo. Cuerpo vacío => []. */
    public static function body(Request $req): array
    {
        $raw = (string) $req->getBody();
        if (trim($raw) === '') {
            return [];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new ApiException('El cuerpo debe ser un JSON válido', 400);
        }
        return $data;
    }

    /** Escribe $data como JSON con el código indicado. */
    public static function send(Response $resp, mixed $data, int $status = 200): Response
    {
        $resp->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $resp
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}
