<?php

use App\Controllers\UsersController;
use App\Presentation\Repositories\UsersRepository;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {

    // Verificacion por usuario o correo: Authorization: Usuario <usuario o correo>
    // (en auth se valida contra la BD; los demas microservicios le preguntan a /auth/validar)
    $auth = function (Request $request, RequestHandler $handler) {
        $identidad = null;
        if (preg_match('/^Usuario\s+(\S+)$/i', $request->getHeaderLine('Authorization'), $m)) {
            $identidad = $m[1];
        }
        $usuario = (new UsersController())->usuario_con_sesion($identidad);
        if (!$usuario) {
            throw new DomainException('Usuario no autenticado o sesión inactiva', 401);
        }
        return $handler->handle($request->withAttribute('usuario', $usuario));
    };

    // Login: publico
    $app->post('/auth/login', [UsersRepository::class, 'login']);

    // Logout y validacion de sesion: requieren sesion abierta
    $app->group('/auth', function (RouteCollectorProxy $group) {
        $group->post('/logout', [UsersRepository::class, 'logout']);
        $group->get('/validar', [UsersRepository::class, 'validate_session']);
    })->add($auth);

    // Gestion de usuarios: requiere sesion abierta
    $app->group('/usuarios', function (RouteCollectorProxy $group) {
        $group->get('', [UsersRepository::class, 'get_all_users']);
        $group->get('/{id:[0-9]+}', [UsersRepository::class, 'get_user']);
        $group->post('', [UsersRepository::class, 'create_user']);
        $group->put('/{id:[0-9]+}', [UsersRepository::class, 'update_user']);
        $group->delete('/{id:[0-9]+}', [UsersRepository::class, 'delete_user']);
    })->add($auth);
};
