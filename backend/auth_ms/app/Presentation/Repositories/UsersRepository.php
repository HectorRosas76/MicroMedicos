<?php

namespace App\Presentation\Repositories;

use App\Controllers\UsersController;
use DomainException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class UsersRepository
{
    // ---------- /auth ----------

    function login(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        return $this->responder($resp, $controller->login($this->cuerpo($req)));
    }

    function logout(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        $controller->logout($req->getAttribute('usuario'));
        return $this->responder($resp, ['mensaje' => 'Sesión cerrada']);
    }

    /** Lo consumen los demas microservicios para validar al usuario. */
    function validate_session(Request $req, Response $resp, $args): Response
    {
        return $this->responder($resp, $req->getAttribute('usuario'));
    }

    // ---------- /usuarios ----------

    function get_all_users(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        return $this->responder($resp, $controller->all());
    }

    function get_user(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        return $this->responder($resp, $controller->find_user_by_id((int) $args['id']));
    }

    function create_user(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        return $this->responder($resp, $controller->create($this->cuerpo($req)), 201);
    }

    function update_user(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        return $this->responder($resp, $controller->update((int) $args['id'], $this->cuerpo($req)));
    }

    function delete_user(Request $req, Response $resp, $args): Response
    {
        $controller = new UsersController();
        $controller->delete((int) $args['id']);
        return $this->responder($resp, ['mensaje' => 'Usuario eliminado']);
    }

    // ---------- Utilidades ----------

    private function cuerpo(Request $req): array
    {
        $raw = (string) $req->getBody();
        if (trim($raw) === '') {
            return [];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new DomainException('El cuerpo debe ser un JSON válido', 400);
        }
        return $data;
    }

    private function responder(Response $resp, mixed $data, int $status = 200): Response
    {
        $resp->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $resp->withStatus($status)->withHeader('Content-Type', 'application/json');
    }
}
