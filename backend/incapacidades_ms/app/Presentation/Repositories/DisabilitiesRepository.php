<?php

namespace App\Presentation\Repositories;

use App\Base\Json;
use App\Controllers\DisabilitiesController;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class DisabilitiesRepository
{
    function get_all_disabilities(Request $req, Response $resp, $args): Response
    {
        $controller = new DisabilitiesController();
        return Json::send($resp, $controller->all($req->getQueryParams()));
    }

    function get_disability(Request $req, Response $resp, $args): Response
    {
        $controller = new DisabilitiesController();
        return Json::send($resp, $controller->find_disabilities_by_id((int) $args['id']));
    }

    function create_disability(Request $req, Response $resp, $args): Response
    {
        $controller = new DisabilitiesController();
        $row = $controller->create(Json::body($req), $req->getAttribute('identidad'));
        return Json::send($resp, $row, 201);
    }

    function update_disability(Request $req, Response $resp, $args): Response
    {
        $controller = new DisabilitiesController();
        return Json::send($resp, $controller->update((int) $args['id'], Json::body($req)));
    }

    function change_disability_status(Request $req, Response $resp, $args): Response
    {
        $controller = new DisabilitiesController();
        return Json::send($resp, $controller->change_status((int) $args['id'], Json::body($req)));
    }

    function finalize_disability(Request $req, Response $resp, $args): Response
    {
        $controller = new DisabilitiesController();
        return Json::send($resp, $controller->finalize((int) $args['id']));
    }
}
