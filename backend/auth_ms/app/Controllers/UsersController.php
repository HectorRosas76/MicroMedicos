<?php

namespace App\Controllers;

use App\Models\Usuarios;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

class UsersController
{
    const ROLES = ['administrador', 'gestion_humana', 'empleado'];
    const ESTADOS = ['activo', 'inactivo'];

    // ---------- Autenticacion ----------

    /** Inicio de sesion con usuario o correo + contrasena. */
    function login(array $data): array
    {
        $this->requeridos($data, ['usuario', 'contrasena']);
        $login = trim((string) $data['usuario']);

        $user = Usuarios::where('usuario', $login)->orWhere('correo', $login)->first();
        if (!$user || !$this->contrasena_correcta($user, (string) $data['contrasena'])) {
            throw new DomainException('Credenciales incorrectas', 401);
        }
        if ($user->estado !== 'activo') {
            throw new DomainException('Usuario inactivo', 403);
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

    /** Devuelve el usuario si existe, esta activo y tiene la sesion abierta (por usuario o correo). */
    function usuario_con_sesion(?string $identidad): ?Usuarios
    {
        if (!$identidad) {
            return null;
        }
        return Usuarios::where(function ($q) use ($identidad) {
                $q->where('usuario', $identidad)->orWhere('correo', $identidad);
            })
            ->where('sesion_activa', 1)
            ->where('estado', 'activo')
            ->first();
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
            throw new DomainException("El usuario $id no existe", 404);
        }
        return $user;
    }

    function create(array $data): Usuarios
    {
        $this->requeridos($data, ['nombre', 'correo', 'usuario', 'contrasena', 'rol']);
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
        $this->requeridos($final, ['nombre', 'correo', 'usuario', 'rol']);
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

    private function validar(array $data): void
    {
        if (!filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('correo no es un correo válido', 422);
        }
        if (!in_array($data['rol'], self::ROLES, true)) {
            throw new DomainException('rol debe ser uno de: ' . implode(', ', self::ROLES), 422);
        }
        if (!in_array($data['estado'], self::ESTADOS, true)) {
            throw new DomainException('estado debe ser uno de: ' . implode(', ', self::ESTADOS), 422);
        }
    }

    private function duplicados(array $data, ?int $ignorarId = null): void
    {
        foreach (['usuario', 'correo'] as $campo) {
            $q = Usuarios::where($campo, $data[$campo]);
            if ($ignorarId) {
                $q->where('id', '!=', $ignorarId);
            }
            if ($q->exists()) {
                throw new DomainException("$campo ya está en uso", 409);
            }
        }
    }
}
