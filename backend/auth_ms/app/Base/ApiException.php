<?php

namespace App\Base;

use Exception;

/**
 * Error controlado de la API. El handler de errors.php lo convierte en JSON
 * con el código HTTP indicado.
 */
class ApiException extends Exception
{
    private int $status;
    private array $errores;

    public function __construct(string $message, int $status = 400, array $errores = [])
    {
        parent::__construct($message, $status);
        $this->status = $status;
        $this->errores = $errores;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getErrores(): array
    {
        return $this->errores;
    }
}
