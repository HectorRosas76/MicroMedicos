<?php

namespace App\Controllers;

use App\Base\ApiException;
use App\Base\ServiceClient;
use App\Base\Services;
use App\Base\Validar;
use App\Models\Incapacidades;
use DateTime;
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
            $q->where('empleado_id', Validar::entero('empleado_id', $f['empleado_id']));
        }
        if (!empty($f['estado'])) {
            Validar::enum('estado', $f['estado'], self::ESTADOS);
            $q->where('estado', $f['estado']);
        }
        if (!empty($f['tipo'])) {
            Validar::enum('tipo', $f['tipo'], self::TIPOS);
            $q->where('tipo', $f['tipo']);
        }
        if (!empty($f['fecha'])) {
            $dia = Validar::fecha('fecha', $f['fecha'])->format('Y-m-d');
            $q->where('fecha_inicio', '<=', $dia)->where('fecha_fin', '>=', $dia);
        }
        if (!empty($f['desde'])) {
            $q->where('fecha_fin', '>=', Validar::fecha('desde', $f['desde'])->format('Y-m-d'));
        }
        if (!empty($f['hasta'])) {
            $q->where('fecha_inicio', '<=', Validar::fecha('hasta', $f['hasta'])->format('Y-m-d'));
        }

        return $q->orderBy('id')->get();
    }

    function find_disabilities_by_id(int $id): Incapacidades
    {
        $disability = Incapacidades::find($id);
        if (empty($disability)) {
            throw new ApiException("La incapacidad $id no existe", 404);
        }
        return $disability;
    }

    function create(array $data, string $identidad): Incapacidades
    {
        Validar::requeridos($data, [
            'empleado_id', 'fecha_inicio', 'fecha_fin', 'tipo',
            'diagnostico_general', 'entidad_medica',
        ]);
        $empleadoId = Validar::entero('empleado_id', $data['empleado_id']);
        Validar::enum('tipo', $data['tipo'], self::TIPOS);
        [$inicio, $fin] = $this->rango($data);

        $this->validar_empleado($empleadoId, $identidad);   // consulta a ms-empleados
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

        Validar::requeridos($final, ['fecha_inicio', 'fecha_fin', 'tipo', 'diagnostico_general', 'entidad_medica']);
        Validar::enum('tipo', $final['tipo'], self::TIPOS);
        Validar::enum('estado', $final['estado'], self::ESTADOS);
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
        Validar::requeridos($data, ['estado']);
        Validar::enum('estado', $data['estado'], self::ESTADOS);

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

    /** Fechas validas y fecha_fin >= fecha_inicio. */
    private function rango(array $data): array
    {
        $inicio = Validar::fecha('fecha_inicio', $data['fecha_inicio']);
        $fin = Validar::fecha('fecha_fin', $data['fecha_fin']);
        if ($fin < $inicio) {
            throw new ApiException('Rango de fechas inválido', 422, [
                'fecha_fin' => 'no puede ser menor a fecha_inicio',
            ]);
        }
        return [$inicio, $fin];
    }

    /** Total de dias, contando el primero y el ultimo. */
    private function dias(DateTime $inicio, DateTime $fin): int
    {
        return $inicio->diff($fin)->days + 1;
    }

    /** El empleado debe existir en ms-empleados. */
    private function validar_empleado(int $empleadoId, string $identidad): void
    {
        $r = ServiceClient::request('GET', Services::EMPLEADOS . "/empleados/$empleadoId", $identidad);
        if ($r['status'] === 404) {
            throw new ApiException('El empleado no existe', 422, ['empleado_id' => 'no existe']);
        }
        if ($r['status'] === 401) {
            throw new ApiException('Usuario no autenticado o sesión inactiva', 401);
        }
        if ($r['status'] !== 200) {
            throw new ApiException('No fue posible validar el empleado en ms-empleados', 502);
        }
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
            throw new ApiException('Incapacidad duplicada', 409, [
                'fecha_inicio' => 'el empleado ya tiene una incapacidad que se cruza con ese rango de fechas',
            ]);
        }
    }
}
