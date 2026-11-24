<?php

namespace App\Base;

use DateTime;

class Validar
{
    /** Campos obligatorios: deben existir y no estar vacíos. */
    public static function requeridos(array $data, array $campos): void
    {
        $errores = [];
        foreach ($campos as $c) {
            if (!isset($data[$c])) {
                $errores[$c] = 'es obligatorio';
            } elseif (is_array($data[$c])) {
                $errores[$c] = 'debe ser un valor simple';
            } elseif (is_string($data[$c]) && trim($data[$c]) === '') {
                $errores[$c] = 'no puede estar vacío';
            }
        }
        if ($errores) {
            throw new ApiException('Faltan campos obligatorios o son inválidos', 422, $errores);
        }
    }

    /** Fecha real en formato YYYY-MM-DD. */
    public static function fecha(string $campo, mixed $valor): DateTime
    {
        $d = is_string($valor) ? DateTime::createFromFormat('!Y-m-d', $valor) : false;
        $err = DateTime::getLastErrors();
        if (!$d || ($err && ($err['warning_count'] > 0 || $err['error_count'] > 0))) {
            throw new ApiException('Fecha inválida', 422, [
                $campo => 'debe tener formato YYYY-MM-DD y ser una fecha real',
            ]);
        }
        return $d;
    }

    public static function enum(string $campo, mixed $valor, array $permitidos): void
    {
        if (!in_array($valor, $permitidos, true)) {
            throw new ApiException('Valor inválido', 422, [
                $campo => 'debe ser uno de: ' . implode(', ', $permitidos),
            ]);
        }
    }

    public static function correo(string $campo, mixed $valor): void
    {
        if (!is_string($valor) || !filter_var($valor, FILTER_VALIDATE_EMAIL)) {
            throw new ApiException('Correo inválido', 422, [$campo => 'no es un correo válido']);
        }
    }

    /** Entero positivo (ids). */
    public static function entero(string $campo, mixed $valor): int
    {
        if (filter_var($valor, FILTER_VALIDATE_INT) === false || (int) $valor < 1) {
            throw new ApiException('Valor inválido', 422, [$campo => 'debe ser un entero positivo']);
        }
        return (int) $valor;
    }
}
