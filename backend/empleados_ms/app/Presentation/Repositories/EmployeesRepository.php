<?php

namespace App\Presentation\Repositories;

use App\Base\Json;
use App\Controllers\EmployeesController;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class EmployeesRepository
{
    function get_all_employees(Request $req, Response $resp, $args): Response
    {
        $controller = new EmployeesController();
        return Json::send($resp, $controller->all($req->getQueryParams()));
    }

    function get_employee(Request $req, Response $resp, $args): Response
    {
        $controller = new EmployeesController();
        return Json::send($resp, $controller->find_employee_by_id((int) $args['id']));
    }

    function create_employee(Request $req, Response $resp, $args): Response
    {
        $controller = new EmployeesController();
        return Json::send($resp, $controller->create(Json::body($req)), 201);
    }

    function update_employee(Request $req, Response $resp, $args): Response
    {
        $controller = new EmployeesController();
        return Json::send($resp, $controller->update((int) $args['id'], Json::body($req)));
    }

    function change_employee_status(Request $req, Response $resp, $args): Response
    {
        $controller = new EmployeesController();
        return Json::send($resp, $controller->change_status((int) $args['id'], Json::body($req)));
    }
}
