<?php

namespace App\Controllers;

use App\Models\Empleados;
use DateTime;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

class EmployeesController
{
    const ESTADOS = ['activo', 'inactivo'];
    const OBLIGATORIOS = [
        'nombres', 'apellidos', 'documento', 'correo',
        'telefono', 'cargo', 'area', 'fecha_ingreso',
    ];

    /** Lista empleados. Filtros opcionales: documento, area, estado. */
    function all(array $filtros = []): Collection
    {
        $q = Empleados::query();
        if (!empty($filtros['documento'])) {
            $q->where('documento', $filtros['documento']);
        }
        if (!empty($filtros['area'])) {
            $q->where('area', 'like', '%' . $filtros['area'] . '%');
        }
        if (!empty($filtros['estado'])) {
            $this->validar_estado($filtros['estado']);
            $q->where('estado', $filtros['estado']);
        }
        return $q->orderBy('id')->get();
    }

    function find_employee_by_id(int $id): Empleados
    {
        $employee = Empleados::find($id);
        if (empty($employee)) {
            throw new DomainException("El empleado $id no existe", 404);
        }
        return $employee;
    }

    function create(array $data): Empleados
    {
        $this->requeridos($data, self::OBLIGATORIOS);
        $data['estado'] = $data['estado'] ?? 'activo';
        $this->validar($data);
        $this->duplicados($data);

        return Empleados::create($data); // solo guarda los campos de $fillable
    }

    /** Acepta cambios parciales: se valida el resultado final. */
    function update(int $id, array $data): Empleados
    {
        $employee = $this->find_employee_by_id($id);
        $final = array_merge($employee->getAttributes(), $data);

        $this->requeridos($final, self::OBLIGATORIOS);
        $this->validar($final);
        $this->duplicados($final, $id);

        $employee->fill($data)->save();
        return $employee;
    }

    function change_status(int $id, array $data): Empleados
    {
        $this->requeridos($data, ['estado']);
        $this->validar_estado($data['estado']);

        $employee = $this->find_employee_by_id($id);
        $employee->estado = $data['estado'];
        $employee->save();
        return $employee;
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

    private function validar_estado(mixed $estado): void
    {
        if (!in_array($estado, self::ESTADOS, true)) {
            throw new DomainException('estado debe ser uno de: ' . implode(', ', self::ESTADOS), 422);
        }
    }

    private function validar(array $data): void
    {
        if (!filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('correo no es un correo válido', 422);
        }
        $this->validar_estado($data['estado']);

        // fecha_ingreso: fecha real YYYY-MM-DD y no futura
        $ingreso = is_string($data['fecha_ingreso'])
            ? DateTime::createFromFormat('!Y-m-d', $data['fecha_ingreso'])
            : false;
        $err = DateTime::getLastErrors();
        if (!$ingreso || ($err && ($err['warning_count'] > 0 || $err['error_count'] > 0))) {
            throw new DomainException('fecha_ingreso debe tener formato YYYY-MM-DD y ser una fecha real', 422);
        }
        if ($ingreso > new DateTime('today')) {
            throw new DomainException('fecha_ingreso no puede ser futura', 422);
        }
    }

    /** No permite documentos ni correos duplicados. */
    private function duplicados(array $data, ?int $ignorarId = null): void
    {
        foreach (['documento', 'correo'] as $campo) {
            $q = Empleados::where($campo, $data[$campo]);
            if ($ignorarId) {
                $q->where('id', '!=', $ignorarId);
            }
            if ($q->exists()) {
                throw new DomainException("Ya existe un empleado con este $campo", 409);
            }
        }
    }
}
