<?php
use App\Base\ApiException;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpException;

/**
 * Convierte cualquier excepción en una respuesta JSON.
 * Debe registrarse ANTES que el CORS en index.php para que las respuestas
 * de error también lleven las cabeceras CORS.
 */
return function ($app) {
    $handler = function (Request $request, Throwable $e) use ($app) {
        if ($e instanceof ApiException) {
            $status = $e->getStatus();
            $body = ['error' => $e->getMessage()];
            if ($e->getErrores()) {
                $body['errores'] = $e->getErrores();
            }
        } elseif ($e instanceof HttpException) {
            $status = $e->getCode() ?: 500;
            $body = ['error' => $e->getMessage()];
        } else {
            $status = 500;
            $body = ['error' => 'Error interno del servidor', 'detalle' => $e->getMessage()];
        }

        $resp = $app->getResponseFactory()->createResponse($status);
        $resp->getBody()->write(json_encode($body, JSON_UNESCAPED_UNICODE));
        return $resp->withHeader('Content-Type', 'application/json');
    };

    $app->addErrorMiddleware(false, false, false)->setDefaultErrorHandler($handler);
};
