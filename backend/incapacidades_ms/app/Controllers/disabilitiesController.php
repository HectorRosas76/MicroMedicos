<?php

namespace App\Controllers;

use App\Models\Incapacidades;
use App\Services\Servicios;
use DateTime;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

class DisabilitiesController
{
    const TIPOS = ['enfermedad_general', 'accidente_laboral', 'licencia_medica', 'incapacidad_temporal'];
    const ESTADOS = ['registrada', 'en_revision', 'aprobada', 'rechazada', 'finalizada'];

    /**
     * Lista incapacidades. Filtros opcionales:
     * empleado_id, estado, tipo,
     * fecha (incapacidades vigentes ese dia) o desde/hasta (que se crucen con ese rango).
     */
    function all(array $f = []): Collection
    {
        $q = Incapacidades::query();

        if (!empty($f['empleado_id'])) {
            $q->where('empleado_id', $this->entero('empleado_id', $f['empleado_id']));
        }
        if (!empty($f['estado'])) {
            $this->enum('estado', $f['estado'], self::ESTADOS);
            $q->where('estado', $f['estado']);
        }
        if (!empty($f['tipo'])) {
            $this->enum('tipo', $f['tipo'], self::TIPOS);
            $q->where('tipo', $f['tipo']);
        }
        if (!empty($f['fecha'])) {
            $dia = $this->fecha('fecha', $f['fecha'])->format('Y-m-d');
            $q->where('fecha_inicio', '<=', $dia)->where('fecha_fin', '>=', $dia);
        }
        if (!empty($f['desde'])) {
            $q->where('fecha_fin', '>=', $this->fecha('desde', $f['desde'])->format('Y-m-d'));
        }
        if (!empty($f['hasta'])) {
            $q->where('fecha_inicio', '<=', $this->fecha('hasta', $f['hasta'])->format('Y-m-d'));
        }

        return $q->orderBy('id')->get();
    }

    function find_disabilities_by_id(int $id): Incapacidades
    {
        $disability = Incapacidades::find($id);
        if (empty($disability)) {
            throw new DomainException("La incapacidad $id no existe", 404);
        }
        return $disability;
    }

    function create(array $data, string $identidad): Incapacidades
    {
        $this->requeridos($data, [
            'empleado_id', 'fecha_inicio', 'fecha_fin', 'tipo',
            'diagnostico_general', 'entidad_medica',
        ]);
        $empleadoId = $this->entero('empleado_id', $data['empleado_id']);
        $this->enum('tipo', $data['tipo'], self::TIPOS);
        [$inicio, $fin] = $this->rango($data);

        Servicios::validarEmpleado($empleadoId, $identidad);   // consulta a ms-empleados
        $this->validar_duplicado($empleadoId, $inicio, $fin);

        $data['empleado_id'] = $empleadoId;
        $data['dias_incapacidad'] = $this->dias($inicio, $fin); // calculado, no se recibe
        $data['estado'] = 'registrada';                          // estado inicial

        return Incapacidades::create($data);
    }

    /** Edita fechas, observaciones, estado, etc. (no el empleado). Acepta cambios parciales. */
    function update(int $id, array $data): Incapacidades
    {
        $disability = $this->find_disabilities_by_id($id);
        unset($data['empleado_id'], $data['dias_incapacidad']);
        $final = array_merge($disability->getAttributes(), $data);

        $this->requeridos($final, ['fecha_inicio', 'fecha_fin', 'tipo', 'diagnostico_general', 'entidad_medica']);
        $this->enum('tipo', $final['tipo'], self::TIPOS);
        $this->enum('estado', $final['estado'], self::ESTADOS);
        [$inicio, $fin] = $this->rango($final);
        if ($final['estado'] !== 'rechazada') { // una rechazada no bloquea ni es bloqueada
            $this->validar_duplicado((int) $disability->empleado_id, $inicio, $fin, $id);
        }

        $disability->fill($data);
        $disability->dias_incapacidad = $this->dias($inicio, $fin);
        $disability->save();
        return $disability;
    }

    function change_status(int $id, array $data): Incapacidades
    {
        $this->requeridos($data, ['estado']);
        $this->enum('estado', $data['estado'], self::ESTADOS);

        $disability = $this->find_disabilities_by_id($id);
        $disability->estado = $data['estado'];
        $disability->save();
        return $disability;
    }

    function finalize(int $id): Incapacidades
    {
        return $this->change_status($id, ['estado' => 'finalizada']);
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

    /** Fecha real en formato YYYY-MM-DD. */
    private function fecha(string $campo, mixed $valor): DateTime
    {
        $d = is_string($valor) ? DateTime::createFromFormat('!Y-m-d', $valor) : false;
        $err = DateTime::getLastErrors();
        if (!$d || ($err && ($err['warning_count'] > 0 || $err['error_count'] > 0))) {
            throw new DomainException("$campo debe tener formato YYYY-MM-DD y ser una fecha real", 422);
        }
        return $d;
    }

    /** Fechas validas y fecha_fin >= fecha_inicio. */
    private function rango(array $data): array
    {
        $inicio = $this->fecha('fecha_inicio', $data['fecha_inicio']);
        $fin = $this->fecha('fecha_fin', $data['fecha_fin']);
        if ($fin < $inicio) {
            throw new DomainException('fecha_fin no puede ser menor a fecha_inicio', 422);
        }
        return [$inicio, $fin];
    }

    /** Total de dias, contando el primero y el ultimo. */
    private function dias(DateTime $inicio, DateTime $fin): int
    {
        return $inicio->diff($fin)->days + 1;
    }

    /**
     * Un empleado no puede tener dos incapacidades que se crucen en fechas
     * (las rechazadas no cuentan).
     */
    private function validar_duplicado(int $empleadoId, DateTime $inicio, DateTime $fin, ?int $ignorarId = null): void
    {
        $q = Incapacidades::where('empleado_id', $empleadoId)
            ->where('estado', '!=', 'rechazada')
            ->where('fecha_inicio', '<=', $fin->format('Y-m-d'))
            ->where('fecha_fin', '>=', $inicio->format('Y-m-d'));
        if ($ignorarId) {
            $q->where('id', '!=', $ignorarId);
        }
        if ($q->exists()) {
            throw new DomainException('Incapacidad duplicada: el empleado ya tiene una que se cruza con ese rango de fechas', 409);
        }
    }
}
