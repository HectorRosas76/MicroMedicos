<?php

use App\Presentation\Repositories\UsersRepository;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {

    $app->group('/usuarios', function (RouteCollectorProxy $group) {
        $group->get('', [UsersRepository::class, 'get_all_users|    ']);
        $group->get('/{id}', [UsersRepository::class, 'get_user']);
        $group->post('', [UsersRepository::class, 'create_user']);
        $group->put('/{id}', [UsersRepository::class, 'update_user']);
        $group->delete('/{id}', [UsersRepository::class, 'delete_user']);
    });
};
