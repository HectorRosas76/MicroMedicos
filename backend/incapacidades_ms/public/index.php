<?php
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpException;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/Base/database.php';

$app = AppFactory::create();

$disabilities_endpoints = require __DIR__ . '/../app/Presentation/Routers/endpoints.php';

// Errores siempre en JSON. Va ANTES del CORS para que los errores tambien lleven cabeceras CORS.
// Las validaciones lanzan DomainException(mensaje, codigo_http), ej: 422, 404, 409, 401.
$app->addErrorMiddleware(false, false, false)->setDefaultErrorHandler(
    function (Request $request, Throwable $e) use ($app) {
        $http = ($e instanceof DomainException || $e instanceof HttpException)
            && is_int($e->getCode()) && $e->getCode() >= 400 && $e->getCode() < 600;
        $status = $http ? $e->getCode() : 500;
        $mensaje = $http ? $e->getMessage() : 'Error interno: ' . $e->getMessage();

        $resp = $app->getResponseFactory()->createResponse($status);
        $resp->getBody()->write(json_encode(['error' => $mensaje], JSON_UNESCAPED_UNICODE));
        return $resp->withHeader('Content-Type', 'application/json');
    }
);

$cors = require __DIR__ . '/../app/Base/cors.php';

$cors($app);

$app->get('/', function (Request $request, Response $response, $args) {
    $response->getBody()->write("Hello world!");
    return $response;
});

$disabilities_endpoints($app);

$app->run();
