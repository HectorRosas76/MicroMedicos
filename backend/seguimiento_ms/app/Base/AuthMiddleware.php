<?php

namespace App\Base;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

/**
 * Valida al usuario contra ms-auth (GET /auth/validar).
 * Cada peticion debe traer:  Authorization: Usuario <usuario o correo>
 * Sin identificar, o con sesion inactiva => 401.
 */
class AuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, RequestHandler $handler): Response
    {
        $identidad = self::identidad($request);
        if (!$identidad) {
            throw new ApiException('Debe enviar la cabecera Authorization: Usuario <usuario o correo>', 401);
        }

        $r = ServiceClient::request('GET', Services::AUTH . '/auth/validar', $identidad);
        if ($r['status'] !== 200) {
            throw new ApiException('Usuario no autenticado o sesión inactiva', 401);
        }

        return $handler->handle(
            $request->withAttribute('usuario', $r['data'])->withAttribute('identidad', $identidad)
        );
    }

    /** Extrae el usuario o correo de la cabecera Authorization: Usuario <valor>. */
    public static function identidad(Request $request): ?string
    {
        if (preg_match('/^Usuario\s+(\S+)$/i', $request->getHeaderLine('Authorization'), $m)) {
            return $m[1];
        }
        return null;
    }
}
