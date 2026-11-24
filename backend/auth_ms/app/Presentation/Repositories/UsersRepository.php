<?php

namespace App\Presentation\Repositories;

use App\Base\Json;
use App\Controllers\UsersController;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class UsersRepository
{
    // ---------- /auth ----------

    function login(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        return Json::send($resp, $controller->login(Json::body($req)));
    }

    function logout(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        $controller->logout($req->getAttribute('usuario'));
        return Json::send($resp, ['mensaje' => 'Sesión cerrada']);
    }

    /** Lo consumen los demas microservicios para validar al usuario. */
    function validate_session(Request $req, Response $resp, $args): Response
    {
        return Json::send($resp, $req->getAttribute('usuario'));
    }

    // ---------- /usuarios ----------

    function get_all_users(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        return Json::send($resp, $controller->all());
    }

    function get_user(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        return Json::send($resp, $controller->find_user_by_id((int) $args['id']));
    }

    function create_user(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        return Json::send($resp, $controller->create(Json::body($req)), 201);
    }

    function update_user(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        return Json::send($resp, $controller->update((int) $args['id'], Json::body($req)));
    }

    function delete_user(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        $controller->delete((int) $args['id']);
        return Json::send($resp, ['mensaje' => 'Usuario eliminado']);
    }
}
