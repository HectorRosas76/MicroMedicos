<?php

namespace App\Presentation\Repositories;

use App\Controllers\FollowupsController;
use DomainException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class FollowupsRepository
{
    function get_all_followups(Request $req, Response $resp, $args): Response
    {
        $controller = new FollowupsController();
        return $this->responder($resp, $controller->all($req->getQueryParams()));
    }

    function get_followup(Request $req, Response $resp, $args): Response
    {
        $controller = new FollowupsController();
        return $this->responder($resp, $controller->find_followup_by_id((int) $args['id']));
    }

    function get_history(Request $req, Response $resp, $args): Response
    {
        $controller = new FollowupsController();
        return $this->responder($resp, $controller->history((int) $args['incapacidad_id']));
    }

    function create_followup(Request $req, Response $resp, $args): Response
    {
        $controller = new FollowupsController();
        $row = $controller->create(
            $this->cuerpo($req),
            $req->getAttribute('identidad'),
            $req->getAttribute('usuario')['usuario']
        );
        return $this->responder($resp, $row, 201);
    }

    function change_disability_status(Request $req, Response $resp, $args): Response
    {
        $controller = new FollowupsController();
        $row = $controller->change_status(
            (int) $args['incapacidad_id'],
            $this->cuerpo($req),
            $req->getAttribute('identidad'),
            $req->getAttribute('usuario')['usuario']
        );
        return $this->responder($resp, $row, 201);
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
