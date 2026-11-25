<?php

namespace App\Controllers;

use App\Models\Seguimientos;
use App\Services\Servicios;
use DateTime;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

class FollowupsController
{
    const ESTADOS = ['registrada', 'en_revision', 'aprobada', 'rechazada', 'finalizada'];

    /** Filtros opcionales: incapacidad_id, estado, usuario_responsable, fecha. */
    function all(array $f = []): Collection
    {
        $q = Seguimientos::query();
        if (!empty($f['incapacidad_id'])) {
            $q->where('incapacidad_id', $this->entero('incapacidad_id', $f['incapacidad_id']));
        }
        if (!empty($f['estado'])) {
            $this->enum('estado', $f['estado'], self::ESTADOS);
            $q->where('estado', $f['estado']);
        }
        if (!empty($f['usuario_responsable'])) {
            $q->where('usuario_responsable', $f['usuario_responsable']);
        }
        if (!empty($f['fecha'])) {
            $q->where('fecha', $this->fecha('fecha', $f['fecha'])->format('Y-m-d'));
        }
        return $q->orderBy('id')->get();
    }

    function find_followup_by_id(int $id): Seguimientos
    {
        $followup = Seguimientos::find($id);
        if (empty($followup)) {
            throw new DomainException("El seguimiento $id no existe", 404);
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
        $this->requeridos($data, ['incapacidad_id', 'comentario', 'estado']); // no seguimientos vacios
        $incapacidadId = $this->entero('incapacidad_id', $data['incapacidad_id']);
        $this->enum('estado', $data['estado'], self::ESTADOS);

        $fecha = !empty($data['fecha'])
            ? $this->fecha('fecha', $data['fecha'])->format('Y-m-d')
            : date('Y-m-d');

        // El responsable es el usuario autenticado (existe y tiene sesion activa)
        $responsable = $data['usuario_responsable'] ?? $usuarioAutenticado;
        if ($responsable !== $usuarioAutenticado) {
            throw new DomainException("usuario_responsable debe ser el usuario autenticado ($usuarioAutenticado)", 422);
        }

        $incapacidad = Servicios::consultarIncapacidad($incapacidadId, $identidad);
        if (($incapacidad['estado'] ?? null) !== $data['estado']) {
            Servicios::actualizarEstadoIncapacidad($incapacidadId, $data['estado'], $identidad);
        }

        return Seguimientos::create([
            'incapacidad_id' => $incapacidadId,
            'fecha' => $fecha,
            'comentario' => trim((string) $data['comentario']),
            'estado' => $data['estado'],
            'usuario_responsable' => $responsable,
        ]);
    }

    /** Actualizar estado de una incapacidad: deja registro en el historial. */
    function change_status(int $incapacidadId, array $data, string $identidad, string $usuarioAutenticado): Seguimientos
    {
        $this->requeridos($data, ['estado']);
        $data['incapacidad_id'] = $incapacidadId;
        if (empty($data['comentario']) || trim((string) $data['comentario']) === '') {
            $data['comentario'] = 'Cambio de estado a ' . $data['estado'];
        }
        return $this->create($data, $identidad, $usuarioAutenticado);
    }

    // ---------- Validaciones ----------

    private function requeridos(array $data, array $campos): void
    {
        $faltan = [];
        foreach ($campos as $c) {
            if (!isset($data[$c]) || is_array($data[$c]) || trim((string) $data[$c]) === '') {
                $faltan[] = $c;
            }
        }
        if ($faltan) {
            throw new DomainException('Campos obligatorios o inválidos: ' . implode(', ', $faltan), 422);
        }
    }

    private function enum(string $campo, mixed $valor, array $permitidos): void
    {
        if (!in_array($valor, $permitidos, true)) {
            throw new DomainException("$campo debe ser uno de: " . implode(', ', $permitidos), 422);
        }
    }

    private function entero(string $campo, mixed $valor): int
    {
        if (filter_var($valor, FILTER_VALIDATE_INT) === false || (int) $valor < 1) {
            throw new DomainException("$campo debe ser un entero positivo", 422);
        }
        return (int) $valor;
    }

    private function fecha(string $campo, mixed $valor): DateTime
    {
        $d = is_string($valor) ? DateTime::createFromFormat('!Y-m-d', $valor) : false;
        $err = DateTime::getLastErrors();
        if (!$d || ($err && ($err['warning_count'] > 0 || $err['error_count'] > 0))) {
            throw new DomainException("$campo debe tener formato YYYY-MM-DD y ser una fecha real", 422);
        }
        return $d;
    }
}
