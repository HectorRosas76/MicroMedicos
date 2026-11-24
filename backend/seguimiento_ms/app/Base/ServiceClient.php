<?php

namespace App\Base;

/**
 * Cliente HTTP mínimo (cURL nativo de PHP, sin dependencias nuevas)
 * para que un microservicio consulte a otro.
 */
class ServiceClient
{
    /**
     * @return array{status:int, data:mixed}
     */
    public static function request(string $method, string $url, ?string $usuario = null, ?array $body = null): array
    {
        $headers = ['Accept: application/json'];
        if ($usuario) {
            $headers[] = 'Authorization: Usuario ' . $usuario;
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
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
            throw new ApiException('Microservicio no disponible: ' . $url, 503);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return ['status' => $status, 'data' => json_decode($raw, true)];
    }
}
