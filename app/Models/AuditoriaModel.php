<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Registro de cambios. No pasar nunca password_hash en $antes / $despues.
 */
class AuditoriaModel extends Model
{
    protected $table = 'auditoria';

    public function registrar(string $accion, string $tabla, string $registroId, ?array $antes, array $despues): void
    {
        $json = static fn (?array $v): ?string => $v === null ? null : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $this->db->table($this->table)->insert([
            'entidad_id'  => session('entidad_id'),
            'usuario_id'  => session('user_id'),
            'accion'      => $accion,
            'tabla'       => $tabla,
            'registro_id' => $registroId,
            'antes'       => $json($antes),
            'despues'     => $json($despues),
            'ip'          => service('request')->getIPAddress(),
        ]);
    }
}
