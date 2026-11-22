<?php

namespace App\Controllers;

use App\Models\Seguimientos;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class FollowupsController
{
    function all(): Collection
    {
        return Seguimientos::all();
    }

    function find_followup_by_id(int $id): Seguimientos|null
    {
        return Seguimientos::find($id);
    }

    function create(array $data): Seguimientos
    {
        $followup = new Seguimientos();
        $followup->incapacidad_id = $data['incapacidad_id'];
        $followup->fecha = $data['fecha'];
        $followup->comentario = $data['comentario'];
        $followup->estado = $data['estado'];//const registrada, en_revision, aprobada, rechazada, finalizada
        $followup->usuario_responsable = $data['usuario_responsable'];
        $followup->save();
        return $followup;
    }

    function update(int $id, array $data): Seguimientos|null
    {
        $followup = Seguimientos::find($id);
        if (empty($followup)) {
            throw new Exception("$id no existe", 1);
        }
        $followup->incapacidad_id = $data['incapacidad_id'];
        $followup->fecha = $data['fecha'];
        $followup->comentario = $data['comentario'];
        $followup->estado = $data['estado'];
        $followup->usuario_responsable = $data['usuario_responsable'];
        $followup->save();
        return $followup;
    }

    function delete(int $id): Seguimientos|null
    {
        $followup = Seguimientos::find($id);
        if (empty($followup)) {
            throw new Exception("$id no existe", 1);
        }
        $followup->delete();
        return $followup;
    }
}
