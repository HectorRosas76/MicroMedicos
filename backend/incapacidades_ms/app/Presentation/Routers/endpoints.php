<?php

use App\Presentation\Repositories\DisabilitiesRepository;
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

    $app->group('/incapacidades', function (RouteCollectorProxy $group) {
        $group->get('', [DisabilitiesRepository::class, 'get_all_disabilities']);
        $group->get('/{id:[0-9]+}', [DisabilitiesRepository::class, 'get_disability']);
        $group->post('', [DisabilitiesRepository::class, 'create_disability']);
        $group->put('/{id:[0-9]+}', [DisabilitiesRepository::class, 'update_disability']);
        // PUT (y no PATCH) porque el CORS actual solo permite GET, POST, PUT, DELETE, OPTIONS
        $group->put('/{id:[0-9]+}/estado', [DisabilitiesRepository::class, 'change_disability_status']);
        $group->put('/{id:[0-9]+}/finalizar', [DisabilitiesRepository::class, 'finalize_disability']);
    })->add($auth);
};
