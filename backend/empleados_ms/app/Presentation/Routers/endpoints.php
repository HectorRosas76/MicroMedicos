<?php

use App\Presentation\Repositories\EmployeesRepository;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {

    $app->group('/empleados', function (RouteCollectorProxy $group) {
        $group->get('', [EmployeesRepository::class, 'get_all_employees']);
        $group->get('/{id}', [EmployeesRepository::class, 'get_employee']);
        $group->post('', [EmployeesRepository::class, 'create_employee']);
        $group->put('/{id}', [EmployeesRepository::class, 'update_employee']);
        $group->delete('/{id}', [EmployeesRepository::class, 'delete_employee']);
    });
};
