<?php

use App\Presentation\Repositories\FollowupsRepository;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {

    $app->group('/seguimientos', function (RouteCollectorProxy $group) {
        $group->get('', [FollowupsRepository::class, 'get_all_followups']);
        $group->get('/{id}', [FollowupsRepository::class, 'get_followup']);
        $group->post('', [FollowupsRepository::class, 'create_followup']);
        $group->put('/{id}', [FollowupsRepository::class, 'update_followup']);
        $group->delete('/{id}', [FollowupsRepository::class, 'delete_followup']);
    });
};
