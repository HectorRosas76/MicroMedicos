<?php

use App\Base\AuthMiddleware;
use App\Presentation\Repositories\EmployeesRepository;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {

    $app->group('/empleados', function (RouteCollectorProxy $group) {
        $group->get('', [EmployeesRepository::class, 'get_all_employees']);
        $group->get('/{id:[0-9]+}', [EmployeesRepository::class, 'get_employee']);
        $group->post('', [EmployeesRepository::class, 'create_employee']);
        $group->put('/{id:[0-9]+}', [EmployeesRepository::class, 'update_employee']);
        // PUT (y no PATCH) porque el CORS actual solo permite GET, POST, PUT, DELETE, OPTIONS
        $group->put('/{id:[0-9]+}/estado', [EmployeesRepository::class, 'change_employee_status']);
    })->add(new AuthMiddleware());
};
