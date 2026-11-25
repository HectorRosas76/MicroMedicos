<?php

use App\Presentation\Repositories\EmployeesRepository;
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

    $app->group('/empleados', function (RouteCollectorProxy $group) {
        $group->get('', [EmployeesRepository::class, 'get_all_employees']);
        $group->get('/{id:[0-9]+}', [EmployeesRepository::class, 'get_employee']);
        $group->post('', [EmployeesRepository::class, 'create_employee']);
        $group->put('/{id:[0-9]+}', [EmployeesRepository::class, 'update_employee']);
        // PUT (y no PATCH) porque el CORS actual solo permite GET, POST, PUT, DELETE, OPTIONS
        $group->put('/{id:[0-9]+}/estado', [EmployeesRepository::class, 'change_employee_status']);
    })->add($auth);
};
