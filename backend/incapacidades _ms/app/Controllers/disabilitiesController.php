<?php

namespace App\Controllers;

use App\Models\Incapacidades;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class DisabilitiesController
{
    function all(): Collection
    {
        return Incapacidades::all();
    }

    function find_disabilities_by_id(int $id): Incapacidades|null
    {
        return Incapacidades::find($id);
    }

    function create(array $data): Incapacidades
    {
        $disabilities = new Incapacidades();
        $disabilities-> empleado_id = $data['empleado_id'];
        $disabilities->fecha_inicio = $data['fecha_inicio'];
        $disabilities->fecha_fin = $data['fecha_fin'];
        $disabilities->tipo = $data['tipo']; //conts enfermedad genera, accidente laboral, licencia_medica, incapacidad temporal
        $disabilities->diagnostico_general = $data['diagnostico_general'];
        $disabilities->entidad_medica = $data['entidad_medica'];
        $disabilities->observaciones = $data['observaciones'];
        $disabilities->dias_incapacidad = $data['dias_incapacidad'];
        $disabilities->estado = $data['estado'];//const registrada, en resion, aprobada, rechazada, finalizada
        $disabilities->save();
        return $disabilities;
    }

    function update(int $id, array $data): Incapacidades|null
    {
        $disabilities = Incapacidades::find($id);
        if (empty($disabilities)) {
            throw new Exception("$id no existe", 1);
        }
        $disabilities-> empleado_id = $data['empleado_id'];
        $disabilities->fecha_inicio = $data['fecha_inicio'];
        $disabilities->fecha_fin = $data['fecha_fin'];
        $disabilities->tipo = $data['tipo'];
        $disabilities->diagnostico_general = $data['diagnostico_general'];
        $disabilities->entidad_medica = $data['entidad_medica'];
        $disabilities->observaciones = $data['observaciones'];
        $disabilities->dias_incapacidad = $data['dias_incapacidad'];
        $disabilities->estado = $data['estado'];
        $disabilities->save();
        return $disabilities;
    }

    function delete(int $id): Incapacidades|null
    {
        $disabilities = Incapacidades::find($id);
        if (empty($disabilities)) {
            throw new Exception("$id no existe", 1);
        }
        $disabilities->delete();
        return $disabilities;
    }
}
