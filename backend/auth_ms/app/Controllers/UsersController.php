<?php

namespace App\Controllers;

use App\Models\Usuarios;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class UsersController
{
    function all(): Collection
    {
        return Usuarios::all();
    }

    function find_user_by_id(int $id): Usuarios|null
    {
        return Usuarios::find($id);
    }

    function create(array $data): Usuarios
    {
        $users = new Usuarios();
        $users->nombre = $data['nombre'];
        $users->correo = $data['correo'];
        $users->usuario = $data['usuario'];
        $users->contrasena = $data ['contrasena'];
        $users->rol = $data['rol'];//conts de admin, gestion_humana and empleado
        $users->token = $data['token'];
        $users->sesion_activa = $data['sesion_activa'];//es un booleano si/no
        $users->estado = $data['estado'];//conts de activo, inactico , default activo
        $users->save();
        return $users;
    }

    function update(int $id, array $data): Usuarios|null
    {
        $users = Usuarios::find($id);
        if (empty($client)) {
            throw new Exception("$id no existe", 1);
        }
   $users->nombre = $data['nombre'];
        $users->correo = $data['correo'];
        $users->usuario = $data['usuario'];
        $users->contrasena = $data ['contrasena'];
        $users->rol = $data['rol'];//conts de admin, gestion_humana and empleado
        $users->token = $data['token'];
        $users->sesion_activa = $data['sesion_activa'];//es un booleano si/no
        $users->estado = $data['estado'];//conts de activo, inactico , default activo
        $users->save();
        return $users;
    }

    function delete(int $id): Usuarios|null
    {
        $users = Usuarios::find($id);
        if (empty($users)) {
            throw new Exception("$id no existe", 1);
        }
        $users->delete();
        return $users;
    }
}
