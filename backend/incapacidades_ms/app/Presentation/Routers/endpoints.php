<?php

use App\Base\AuthMiddleware;
use App\Presentation\Repositories\DisabilitiesRepository;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {

    $app->group('/incapacidades', function (RouteCollectorProxy $group) {
        $group->get('', [DisabilitiesRepository::class, 'get_all_disabilities']);
        $group->get('/{id:[0-9]+}', [DisabilitiesRepository::class, 'get_disability']);
        $group->post('', [DisabilitiesRepository::class, 'create_disability']);
        $group->put('/{id:[0-9]+}', [DisabilitiesRepository::class, 'update_disability']);
        // PUT (y no PATCH) porque el CORS actual solo permite GET, POST, PUT, DELETE, OPTIONS
        $group->put('/{id:[0-9]+}/estado', [DisabilitiesRepository::class, 'change_disability_status']);
        $group->put('/{id:[0-9]+}/finalizar', [DisabilitiesRepository::class, 'finalize_disability']);
    })->add(new AuthMiddleware());
};
