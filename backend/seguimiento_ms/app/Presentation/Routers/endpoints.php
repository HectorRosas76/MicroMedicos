<?php

use App\Base\AuthMiddleware;
use App\Presentation\Repositories\FollowupsRepository;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {

    $app->group('/seguimientos', function (RouteCollectorProxy $group) {
        $group->get('', [FollowupsRepository::class, 'get_all_followups']);
        $group->get('/{id:[0-9]+}', [FollowupsRepository::class, 'get_followup']);
        // Historial completo de una incapacidad
        $group->get('/incapacidad/{incapacidad_id:[0-9]+}', [FollowupsRepository::class, 'get_history']);
        $group->post('', [FollowupsRepository::class, 'create_followup']);
        // Actualizar estado (PUT y no PATCH: el CORS actual solo permite GET, POST, PUT, DELETE, OPTIONS)
        $group->put('/incapacidad/{incapacidad_id:[0-9]+}/estado', [FollowupsRepository::class, 'change_disability_status']);
    })->add(new AuthMiddleware());
};
