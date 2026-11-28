<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Datos del usuario en sesión.
 */
class UsuarioModel extends Model
{
    protected $table = 'tbl_users';

    public function sigueLogeado(): bool
    {
        return session('user_id') !== null;
    }

    public function getIdUser(): mixed
    {
        return session('user_id');
    }

    public function getFullName(): ?string
    {
        return session('nombres_apellidos');
    }
}
