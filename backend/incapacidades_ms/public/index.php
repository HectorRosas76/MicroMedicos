<?php
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/Base/database.php';

$app = AppFactory::create();

$disabilities_endpoints = require __DIR__ . '/../app/Presentation/Routers/endpoints.php';

$errors = require __DIR__ . '/../app/Base/errors.php';

// errors.php va ANTES del CORS para que los errores tambien lleven cabeceras CORS
$errors($app);

$cors = require __DIR__ . '/../app/Base/cors.php';

$cors($app);

$app->get('/', function (Request $request, Response $response, $args) {
    $response->getBody()->write("Hello world!");
    return $response;
});

$disabilities_endpoints($app);

$app->run();
