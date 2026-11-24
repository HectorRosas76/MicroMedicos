<?php

namespace App\Controllers;

use App\Base\ApiException;
use App\Base\Validar;
use App\Models\Usuarios;
use Illuminate\Database\Eloquent\Collection;

class UsersController
{
    const ROLES = ['administrador', 'gestion_humana', 'empleado'];
    const ESTADOS = ['activo', 'inactivo'];

    // ---------- Autenticacion ----------

    /** Inicio de sesion con usuario o correo + contrasena. */
    function login(array $data): array
    {
        Validar::requeridos($data, ['usuario', 'contrasena']);
        $login = trim((string) $data['usuario']);

        $user = Usuarios::where('usuario', $login)->orWhere('correo', $login)->first();
        if (!$user || !$this->contrasena_correcta($user, (string) $data['contrasena'])) {
            throw new ApiException('Credenciales incorrectas', 401);
        }
        if ($user->estado !== 'activo') {
            throw new ApiException('Usuario inactivo', 403);
        }

        $user->sesion_activa = true; // sesion abierta
        $user->save();

        return [
            'mensaje' => 'Sesión iniciada',
            'usuario' => [
                'id' => $user->id,
                'nombre' => $user->nombre,
                'correo' => $user->correo,
                'usuario' => $user->usuario,
                'rol' => $user->rol,
            ],
        ];
    }

    /** Cierre de sesion: el usuario deja de tener acceso. */
    function logout(Usuarios $user): void
    {
        $user->sesion_activa = false;
        $user->save();
    }

    /**
     * Acepta contrasenas con hash y las antiguas en texto plano del SQL de ejemplo
     * (en ese caso, las convierte a hash en el primer login correcto).
     */
    private function contrasena_correcta(Usuarios $user, string $plana): bool
    {
        $guardada = $user->contrasena;
        if (password_get_info($guardada)['algo'] !== null) {
            return password_verify($plana, $guardada);
        }
        if (hash_equals($guardada, $plana)) {
            $user->contrasena = password_hash($plana, PASSWORD_DEFAULT);
            $user->save();
            return true;
        }
        return false;
    }

    // ---------- CRUD de usuarios ----------

    function all(): Collection
    {
        return Usuarios::orderBy('id')->get();
    }

    function find_user_by_id(int $id): Usuarios
    {
        $user = Usuarios::find($id);
        if (empty($user)) {
            throw new ApiException("El usuario $id no existe", 404);
        }
        return $user;
    }

    function create(array $data): Usuarios
    {
        Validar::requeridos($data, ['nombre', 'correo', 'usuario', 'contrasena', 'rol']);
        $data['estado'] = $data['estado'] ?? 'activo';
        $this->validar($data);
        $this->duplicados($data);

        $user = new Usuarios();
        $user->fill($data);
        $user->contrasena = password_hash((string) $data['contrasena'], PASSWORD_DEFAULT);
        $user->sesion_activa = false;
        $user->save();
        return $user;
    }

    function update(int $id, array $data): Usuarios
    {
        $user = $this->find_user_by_id($id);
        $final = array_merge($user->getAttributes(), $data);
        Validar::requeridos($final, ['nombre', 'correo', 'usuario', 'rol']);
        $this->validar($final);
        $this->duplicados($final, $id);

        $user->fill($data);
        if (!empty($data['contrasena'])) {
            $user->contrasena = password_hash((string) $data['contrasena'], PASSWORD_DEFAULT);
        }
        if ($user->estado === 'inactivo') { // un usuario inactivo pierde su sesion
            $user->sesion_activa = false;
        }
        $user->save();
        return $user;
    }

    function delete(int $id): Usuarios
    {
        $user = $this->find_user_by_id($id);
        $user->delete();
        return $user;
    }

    private function validar(array $data): void
    {
        Validar::correo('correo', $data['correo']);
        Validar::enum('rol', $data['rol'], self::ROLES);
        Validar::enum('estado', $data['estado'], self::ESTADOS);
    }

    private function duplicados(array $data, ?int $ignorarId = null): void
    {
        foreach (['usuario', 'correo'] as $campo) {
            $q = Usuarios::where($campo, $data[$campo]);
            if ($ignorarId) {
                $q->where('id', '!=', $ignorarId);
            }
            if ($q->exists()) {
                throw new ApiException('Registro duplicado', 409, [$campo => 'ya está en uso']);
            }
        }
    }
}
