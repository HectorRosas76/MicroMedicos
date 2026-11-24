<?php

namespace App\Base;

use App\Models\Usuarios;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

/**
 * En auth_ms la sesion se valida directamente contra la base de datos
 * (no puede llamarse a si mismo por HTTP).
 * Cada peticion debe traer:  Authorization: Usuario <usuario o correo>
 */
class AuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, RequestHandler $handler): Response
    {
        $identidad = self::identidad($request);
        $usuario = null;
        if ($identidad) {
            $usuario = Usuarios::where(function ($q) use ($identidad) {
                    $q->where('usuario', $identidad)->orWhere('correo', $identidad);
                })
                ->where('sesion_activa', 1)
                ->where('estado', 'activo')
                ->first();
        }
        if (!$usuario) {
            throw new ApiException('Usuario no autenticado o sesión inactiva', 401);
        }
        return $handler->handle(
            $request->withAttribute('usuario', $usuario)->withAttribute('identidad', $identidad)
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
