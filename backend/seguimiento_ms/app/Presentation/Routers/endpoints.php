<?php

use App\Presentation\Repositories\FollowupsRepository;
use App\Services\Servicios;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {

    // Verificacion por usuario o correo (se le pregunta a ms-auth)
    $auth = function (Request $request, RequestHandler $handler) {
        $datos = Servicios::autenticar($request);
        return $handler->handle(
            $request->withAttribute('usuario', $datos['usuario'])
                    ->withAttribute('identidad', $datos['identidad'])
        );
    };

    $app->group('/seguimientos', function (RouteCollectorProxy $group) {
        $group->get('', [FollowupsRepository::class, 'get_all_followups']);
        $group->get('/{id:[0-9]+}', [FollowupsRepository::class, 'get_followup']);
        // Historial completo de una incapacidad
        $group->get('/incapacidad/{incapacidad_id:[0-9]+}', [FollowupsRepository::class, 'get_history']);
        $group->post('', [FollowupsRepository::class, 'create_followup']);
        // Actualizar estado (PUT y no PATCH: el CORS actual solo permite GET, POST, PUT, DELETE, OPTIONS)
        $group->put('/incapacidad/{incapacidad_id:[0-9]+}/estado', [FollowupsRepository::class, 'change_disability_status']);
    })->add($auth);
};
