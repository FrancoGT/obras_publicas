<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Autenticación de usuarios (esquema SIGOP: usuarios, usuarios_entidad, usuarios_roles).
 *
 * Las fechas de la BD están en UTC, por eso se usa UTC_TIMESTAMP().
 */
class AdminModel extends Model
{
    private const MAX_INTENTOS    = 5;
    private const MINUTOS_BLOQUEO = 15;

    /** Hash sin uso real: iguala el tiempo de respuesta cuando el correo no existe. */
    private const HASH_SENUELO = '$2y$12$V58c347J4hsohe3n9eomNuYZzU96PEMYQ4AycD3NwNrahtl1uRVxy';

    protected $table      = 'usuarios';
    protected $primaryKey = 'id';
    protected $returnType = 'object';

    /**
     * Devuelve el id del usuario en sesión (o null).
     */
    public function loggedId(): mixed
    {
        return session('user_id');
    }

    /**
     * Valida las credenciales. Devuelve el usuario con su entidad y roles, o null
     * si son incorrectas, está inactivo, bloqueado o sin una entidad activa.
     */
    public function checkLogin(string $correo, string $password): ?object
    {
        $usuario = $this->db->table('usuarios')
            ->select('id, nombres, apellidos, correo, password_hash, ultimo_acceso')
            ->select('(bloqueado_hasta IS NOT NULL AND bloqueado_hasta > UTC_TIMESTAMP()) AS bloqueado', false)
            ->where('correo', $correo)
            ->where('activo', 1)
            ->get()
            ->getRow();

        $claveValida = password_verify($password, $usuario->password_hash ?? self::HASH_SENUELO);

        if ($usuario === null || (int) $usuario->bloqueado === 1) {
            return null;
        }

        if (! $claveValida) {
            $this->registrarIntentoFallido((int) $usuario->id);

            return null;
        }

        // Por ahora se entra a la primera entidad activa del usuario.
        $entidad = $this->db->table('usuarios_entidad ue')
            ->select('e.id, e.nombre')
            ->join('entidades e', 'e.id = ue.entidad_id')
            ->where('ue.usuario_id', $usuario->id)
            ->where('ue.activo', 1)
            ->where('e.activo', 1)
            ->orderBy('e.id')
            ->limit(1)
            ->get()
            ->getRow();

        if ($entidad === null) {
            return null;
        }

        $roles = $this->db->table('usuarios_roles ur')
            ->select('r.codigo, r.nombre')
            ->join('roles r', 'r.codigo = ur.rol_codigo')
            ->where('ur.usuario_id', $usuario->id)
            ->where('ur.entidad_id', $entidad->id)
            ->where('r.activo', 1)
            ->orderBy('r.nombre')
            ->get()
            ->getResultArray();

        $this->db->query(
            'UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL, ultimo_acceso = UTC_TIMESTAMP() WHERE id = ?',
            [$usuario->id]
        );

        unset($usuario->password_hash, $usuario->bloqueado);
        $usuario->entidad_id     = (int) $entidad->id;
        $usuario->entidad_nombre = $entidad->nombre;
        $usuario->roles          = array_column($roles, 'nombre', 'codigo');

        return $usuario;
    }

    /**
     * Suma un intento fallido; al llegar al máximo bloquea la cuenta y reinicia el contador.
     * (MySQL evalúa el SET de izquierda a derecha: bloqueado_hasta debe ir primero.)
     */
    private function registrarIntentoFallido(int $idUsuario): void
    {
        $this->db->query(
            'UPDATE usuarios SET
                bloqueado_hasta   = IF(intentos_fallidos + 1 >= ?, UTC_TIMESTAMP() + INTERVAL ? MINUTE, NULL),
                intentos_fallidos = IF(intentos_fallidos + 1 >= ?, 0, intentos_fallidos + 1)
             WHERE id = ?',
            [self::MAX_INTENTOS, self::MINUTOS_BLOQUEO, self::MAX_INTENTOS, $idUsuario]
        );
    }
}
