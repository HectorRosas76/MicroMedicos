<?php

use App\Presentation\Repositories\DisabilitiesRepository;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {

    $app->group('/incapacidades', function (RouteCollectorProxy $group) {
        $group->get('', [DisabilitiesRepository::class, 'get_all_disabilities']);
        $group->get('/{id}', [DisabilitiesRepository::class, 'get_disability']);
        $group->post('', [DisabilitiesRepository::class, 'create_disability']);
        $group->put('/{id}', [DisabilitiesRepository::class, 'update_disability']);
        $group->delete('/{id}', [DisabilitiesRepository::class, 'delete_disability']);
    });
};
