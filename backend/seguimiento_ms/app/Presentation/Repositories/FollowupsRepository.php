<?php

namespace App\Presentation\Repositories;

use App\Base\Json;
use App\Controllers\FollowupsController;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class FollowupsRepository
{
    function get_all_followups(Request $req, Response $resp, $args): Response
    {
        $controller = new FollowupsController();
        return Json::send($resp, $controller->all($req->getQueryParams()));
    }

    function get_followup(Request $req, Response $resp, $args): Response
    {
        $controller = new FollowupsController();
        return Json::send($resp, $controller->find_followup_by_id((int) $args['id']));
    }

    function get_history(Request $req, Response $resp, $args): Response
    {
        $controller = new FollowupsController();
        return Json::send($resp, $controller->history((int) $args['incapacidad_id']));
    }

    function create_followup(Request $req, Response $resp, $args): Response
    {
        $controller = new FollowupsController();
        $row = $controller->create(
            Json::body($req),
            $req->getAttribute('identidad'),
            $req->getAttribute('usuario')['usuario']
        );
        return Json::send($resp, $row, 201);
    }

    function change_disability_status(Request $req, Response $resp, $args): Response
    {
        $controller = new FollowupsController();
        $row = $controller->change_status(
            (int) $args['incapacidad_id'],
            Json::body($req),
            $req->getAttribute('identidad'),
            $req->getAttribute('usuario')['usuario']
        );
        return Json::send($resp, $row, 201);
    }
}
