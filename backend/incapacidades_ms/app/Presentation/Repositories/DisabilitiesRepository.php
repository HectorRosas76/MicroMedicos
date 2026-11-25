<?php

namespace App\Presentation\Repositories;

use App\Controllers\DisabilitiesController;
use DomainException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class DisabilitiesRepository
{
    function get_all_disabilities(Request $req, Response $resp, $args): Response
    {
        $controller = new DisabilitiesController();
        return $this->responder($resp, $controller->all($req->getQueryParams()));
    }

    function get_disability(Request $req, Response $resp, $args): Response
    {
        $controller = new DisabilitiesController();
        return $this->responder($resp, $controller->find_disabilities_by_id((int) $args['id']));
    }

    function create_disability(Request $req, Response $resp, $args): Response
    {
        $controller = new DisabilitiesController();
        $row = $controller->create($this->cuerpo($req), $req->getAttribute('identidad'));
        return $this->responder($resp, $row, 201);
    }

    function update_disability(Request $req, Response $resp, $args): Response
    {
        $controller = new DisabilitiesController();
        return $this->responder($resp, $controller->update((int) $args['id'], $this->cuerpo($req)));
    }

    function change_disability_status(Request $req, Response $resp, $args): Response
    {
        $controller = new DisabilitiesController();
        return $this->responder($resp, $controller->change_status((int) $args['id'], $this->cuerpo($req)));
    }

    function finalize_disability(Request $req, Response $resp, $args): Response
    {
        $controller = new DisabilitiesController();
        return $this->responder($resp, $controller->finalize((int) $args['id']));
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
