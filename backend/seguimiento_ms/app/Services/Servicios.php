<?php

namespace App\Services;

use DomainException;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Llamadas HTTP a otros microservicios (cURL nativo, sin dependencias nuevas).
 */
class Servicios
{
    const AUTH = 'http://127.0.0.1:8091';
    const INCAPACIDADES = 'http://127.0.0.1:8071';

    /**
     * Verifica al usuario de la cabecera  Authorization: Usuario <usuario o correo>
     * preguntandole a ms-auth. Devuelve los datos del usuario y la identidad enviada.
     */
    public static function autenticar(Request $request): array
    {
        if (!preg_match('/^Usuario\s+(\S+)$/i', $request->getHeaderLine('Authorization'), $m)) {
            throw new DomainException('Debe enviar la cabecera Authorization: Usuario <usuario o correo>', 401);
        }
        $r = self::llamar('GET', self::AUTH . '/auth/validar', $m[1]);
        if ($r['status'] !== 200) {
            throw new DomainException('Usuario no autenticado o sesión inactiva', 401);
        }
        return ['usuario' => $r['data'], 'identidad' => $m[1]];
    }

    /** La incapacidad debe existir en ms-incapacidades. Devuelve sus datos. */
    public static function consultarIncapacidad(int $id, string $identidad): array
    {
        $r = self::llamar('GET', self::INCAPACIDADES . "/incapacidades/$id", $identidad);
        if ($r['status'] === 404) {
            throw new DomainException('incapacidad_id: la incapacidad no existe', 422);
        }
        if ($r['status'] === 401) {
            throw new DomainException('Usuario no autenticado o sesión inactiva', 401);
        }
        if ($r['status'] !== 200 || !is_array($r['data'])) {
            throw new DomainException('No fue posible validar la incapacidad en ms-incapacidades', 502);
        }
        return $r['data'];
    }

    /** Cambia el estado de la incapacidad en ms-incapacidades. */
    public static function actualizarEstadoIncapacidad(int $id, string $estado, string $identidad): void
    {
        $r = self::llamar('PUT', self::INCAPACIDADES . "/incapacidades/$id/estado", $identidad, ['estado' => $estado]);
        if ($r['status'] !== 200) {
            throw new DomainException('No fue posible actualizar el estado en ms-incapacidades', 502);
        }
    }

    /** @return array{status:int, data:mixed} */
    private static function llamar(string $metodo, string $url, string $identidad, ?array $body = null): array
    {
        $headers = ['Accept: application/json', 'Authorization: Usuario ' . $identidad];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $metodo);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $raw = curl_exec($ch);
        if ($raw === false) {
            throw new DomainException('Microservicio no disponible: ' . $url, 503);
        }
        return ['status' => (int) curl_getinfo($ch, CURLINFO_HTTP_CODE), 'data' => json_decode($raw, true)];
    }
}
