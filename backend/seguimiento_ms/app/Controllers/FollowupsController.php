<?php

namespace App\Controllers;

use App\Base\ApiException;
use App\Base\ServiceClient;
use App\Base\Services;
use App\Base\Validar;
use App\Models\Seguimientos;
use Illuminate\Database\Eloquent\Collection;

class FollowupsController
{
    const ESTADOS = ['registrada', 'en_revision', 'aprobada', 'rechazada', 'finalizada'];

    /** Filtros opcionales: incapacidad_id, estado, usuario_responsable, fecha. */
    function all(array $f = []): Collection
    {
        $q = Seguimientos::query();
        if (!empty($f['incapacidad_id'])) {
            $q->where('incapacidad_id', Validar::entero('incapacidad_id', $f['incapacidad_id']));
        }
        if (!empty($f['estado'])) {
            Validar::enum('estado', $f['estado'], self::ESTADOS);
            $q->where('estado', $f['estado']);
        }
        if (!empty($f['usuario_responsable'])) {
            $q->where('usuario_responsable', $f['usuario_responsable']);
        }
        if (!empty($f['fecha'])) {
            $q->where('fecha', Validar::fecha('fecha', $f['fecha'])->format('Y-m-d'));
        }
        return $q->orderBy('id')->get();
    }

    function find_followup_by_id(int $id): Seguimientos
    {
        $followup = Seguimientos::find($id);
        if (empty($followup)) {
            throw new ApiException("El seguimiento $id no existe", 404);
        }
        return $followup;
    }

    /** Historial completo de una incapacidad (comentarios y cambios de estado), en orden cronologico. */
    function history(int $incapacidadId): Collection
    {
        return Seguimientos::where('incapacidad_id', $incapacidadId)
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();
    }

    /**
     * Registra un seguimiento. Si el estado es distinto al actual de la incapacidad,
     * tambien lo actualiza en ms-incapacidades.
     */
    function create(array $data, string $identidad, string $usuarioAutenticado): Seguimientos
    {
        Validar::requeridos($data, ['incapacidad_id', 'comentario', 'estado']); // no seguimientos vacios
        $incapacidadId = Validar::entero('incapacidad_id', $data['incapacidad_id']);
        Validar::enum('estado', $data['estado'], self::ESTADOS);

        $fecha = !empty($data['fecha'])
            ? Validar::fecha('fecha', $data['fecha'])->format('Y-m-d')
            : date('Y-m-d');

        // El responsable es el usuario autenticado (existe y tiene sesion activa)
        $responsable = $data['usuario_responsable'] ?? $usuarioAutenticado;
        if ($responsable !== $usuarioAutenticado) {
            throw new ApiException('Usuario responsable inválido', 422, [
                'usuario_responsable' => "debe ser el usuario autenticado ($usuarioAutenticado)",
            ]);
        }

        $incapacidad = $this->consultar_incapacidad($incapacidadId, $identidad);
        if (($incapacidad['estado'] ?? null) !== $data['estado']) {
            $this->sincronizar_estado($incapacidadId, $data['estado'], $identidad);
        }

        return Seguimientos::create([
            'incapacidad_id' => $incapacidadId,
            'fecha' => $fecha,
            'comentario' => trim($data['comentario']),
            'estado' => $data['estado'],
            'usuario_responsable' => $responsable,
        ]);
    }

    /** Actualizar estado de una incapacidad: deja registro en el historial. */
    function change_status(int $incapacidadId, array $data, string $identidad, string $usuarioAutenticado): Seguimientos
    {
        Validar::requeridos($data, ['estado']);
        $data['incapacidad_id'] = $incapacidadId;
        if (empty($data['comentario']) || trim($data['comentario']) === '') {
            $data['comentario'] = 'Cambio de estado a ' . $data['estado'];
        }
        return $this->create($data, $identidad, $usuarioAutenticado);
    }

    // ---------- Comunicacion con ms-incapacidades ----------

    /** La incapacidad debe existir. Devuelve sus datos. */
    private function consultar_incapacidad(int $id, string $identidad): array
    {
        $r = ServiceClient::request('GET', Services::INCAPACIDADES . "/incapacidades/$id", $identidad);
        if ($r['status'] === 404) {
            throw new ApiException('La incapacidad no existe', 422, ['incapacidad_id' => 'no existe']);
        }
        if ($r['status'] === 401) {
            throw new ApiException('Usuario no autenticado o sesión inactiva', 401);
        }
        if ($r['status'] !== 200 || !is_array($r['data'])) {
            throw new ApiException('No fue posible validar la incapacidad en ms-incapacidades', 502);
        }
        return $r['data'];
    }

    private function sincronizar_estado(int $id, string $estado, string $identidad): void
    {
        $r = ServiceClient::request(
            'PUT',
            Services::INCAPACIDADES . "/incapacidades/$id/estado",
            $identidad,
            ['estado' => $estado]
        );
        if ($r['status'] !== 200) {
            throw new ApiException('No fue posible actualizar el estado en ms-incapacidades', 502);
        }
    }
}
