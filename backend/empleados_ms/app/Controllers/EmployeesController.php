<?php

namespace App\Controllers;

use App\Models\Empleados;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class EmployeesController
{
    function all(): Collection
    {
        return Empleados::all();
    }

    function find_employee_by_id(int $id): Empleados|null
    {
        return Empleados::find($id);
    }

    function create(array $data): Empleados
    {
        $employee = new Empleados();
        $employee->nombre = $data['nombre'];
      $employee-> apellido = $data['apellido'];
      $employee-> documento = $data['documento'];
              $employee->correo = $data['correo']; 
      $employee->telefono = $data['telefono'];
$employee->cargo = $data['cargo'];
$employee->area = $data['area'];
$employee->fecha_ingreso = $data['fecha_ingreso'];
$employee-> estado = $data['estado']; //const activo o inactivo
        $employee->save();
        return $employee;
    }

    function update(int $id, array $data): Empleados|null
    {
        $employee = Empleados::find($id);
        if (empty($employee)) {
            throw new Exception("$id no existe", 1);
        }
        $employee->nombre = $data['nombre'];
        $employee->apellido = $data['apellido'];
        $employee->documento = $data['documento'];
        $employee->correo = $data['correo'];
        $employee->telefono = $data['telefono'];
        $employee->cargo = $data['cargo'];
        $employee->area = $data['area'];
        $employee->fecha_ingreso = $data['fecha_ingreso'];
        $employee->estado = $data['estado'];
        $employee->save();
        return $employee;
    }

    function delete(int $id): Empleados|null
    {
        $employee = Empleados::find($id);
        if (empty($employee)) {
            throw new Exception("$id no existe", 1);
        }
        $employee->delete();
        return $employee;
    }
}
