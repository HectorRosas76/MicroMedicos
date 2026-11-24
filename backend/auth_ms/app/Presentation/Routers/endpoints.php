<?php

use App\Base\AuthMiddleware;
use App\Presentation\Repositories\UsersRepository;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {

    // Login: publico
    $app->post('/auth/login', [UsersRepository::class, 'login']);

    // Logout y validacion de sesion: requieren sesion abierta
    $app->group('/auth', function (RouteCollectorProxy $group) {
        $group->post('/logout', [UsersRepository::class, 'logout']);
        $group->get('/validar', [UsersRepository::class, 'validate_session']);
    })->add(new AuthMiddleware());

    // Gestion de usuarios: requiere sesion abierta
    $app->group('/usuarios', function (RouteCollectorProxy $group) {
        $group->get('', [UsersRepository::class, 'get_all_users']);
        $group->get('/{id:[0-9]+}', [UsersRepository::class, 'get_user']);
        $group->post('', [UsersRepository::class, 'create_user']);
        $group->put('/{id:[0-9]+}', [UsersRepository::class, 'update_user']);
        $group->delete('/{id:[0-9]+}', [UsersRepository::class, 'delete_user']);
    })->add(new AuthMiddleware());
};
