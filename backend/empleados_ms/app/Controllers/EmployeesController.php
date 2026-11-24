<?php

namespace App\Controllers;

use App\Base\ApiException;
use App\Base\Validar;
use App\Models\Empleados;
use DateTime;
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
            Validar::enum('estado', $filtros['estado'], self::ESTADOS);
            $q->where('estado', $filtros['estado']);
        }
        return $q->orderBy('id')->get();
    }

    function find_employee_by_id(int $id): Empleados
    {
        $employee = Empleados::find($id);
        if (empty($employee)) {
            throw new ApiException("El empleado $id no existe", 404);
        }
        return $employee;
    }

    function create(array $data): Empleados
    {
        Validar::requeridos($data, self::OBLIGATORIOS);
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

        Validar::requeridos($final, self::OBLIGATORIOS);
        $this->validar($final);
        $this->duplicados($final, $id);

        $employee->fill($data)->save();
        return $employee;
    }

    function change_status(int $id, array $data): Empleados
    {
        Validar::requeridos($data, ['estado']);
        Validar::enum('estado', $data['estado'], self::ESTADOS);

        $employee = $this->find_employee_by_id($id);
        $employee->estado = $data['estado'];
        $employee->save();
        return $employee;
    }

    private function validar(array $data): void
    {
        Validar::correo('correo', $data['correo']);
        Validar::enum('estado', $data['estado'], self::ESTADOS);

        $ingreso = Validar::fecha('fecha_ingreso', $data['fecha_ingreso']);
        if ($ingreso > new DateTime('today')) {
            throw new ApiException('Fecha inválida', 422, ['fecha_ingreso' => 'no puede ser futura']);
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
                throw new ApiException('Registro duplicado', 409, [
                    $campo => 'ya existe un empleado con este ' . $campo,
                ]);
            }
        }
    }
}
