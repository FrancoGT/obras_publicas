<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Autenticación de usuarios (antes models/Admin.php).
 */
class AdminModel extends Model
{
    protected $table      = 'tbl_users';
    protected $primaryKey = 'id_user';
    protected $returnType = 'object';

    /**
     * Devuelve el id del usuario en sesión (o null).
     */
    public function loggedId(): mixed
    {
        return session('user_id');
    }

    /**
     * Busca un usuario activo con las credenciales dadas.
     * La contraseña se guarda en MD5 en la BD original.
     */
    public function checkLogin(string $username, string $password): ?object
    {
        return $this->db->table('tbl_users u')
            ->select("u.*, TRIM(CONCAT(IFNULL(p.nombres, ''), ' ', IFNULL(p.apellidos, ''))) AS nombres_apellidos")
            ->join('tbl_persona p', 'p.id_persona = u.id_persona', 'left')
            ->where('u.username', $username)
            ->where('u.password', md5($password))
            ->where('u.estado_usuario', 1)
            ->limit(1)
            ->get()
            ->getRow();
    }
}
