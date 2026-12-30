<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Catálogo de permisos que se otorgan a los roles. Es común a todas las entidades.
 */
class PermisoModel extends Model
{
    protected $table      = 'permisos';
    protected $primaryKey = 'codigo';

    /** Permisos con los nombres de los roles que los otorgan (null si ninguno). */
    public function listar(): array
    {
        $roles = $this->db->table('roles_permisos rp')->select("GROUP_CONCAT(r.nombre ORDER BY r.nombre SEPARATOR ', ')", false)
            ->join('roles r', 'r.codigo = rp.rol_codigo')
            ->where('rp.permiso_codigo = p.codigo', null, false);

        return $this->db->table('permisos p')
            ->select('p.codigo, p.descripcion')
            ->selectSubquery($roles, 'roles')
            ->orderBy('p.codigo')
            ->get()
            ->getResultArray();
    }

    public function buscar(string $codigo): ?array
    {
        return $this->db->table('permisos')->where('codigo', $codigo)->get()->getRowArray();
    }

    /**
     * Crea ($actual = null) un permiso o modifica su descripción.
     * Los nuevos se otorgan al rol Administrador, que siempre los tiene todos.
     */
    public function guardar(string $codigo, ?array $actual, string $descripcion): void
    {
        $datos = ['descripcion' => $descripcion];

        $this->db->transException(true)->transStart();

        if ($actual === null) {
            $this->db->table('permisos')->insert(['codigo' => $codigo] + $datos);
            $this->db->table('roles_permisos')->insert(['rol_codigo' => RolModel::ADMINISTRADOR, 'permiso_codigo' => $codigo]);
        } else {
            $this->db->table('permisos')->where('codigo', $codigo)->update($datos);
        }

        unset($actual['codigo']);
        (new AuditoriaModel())->registrar(
            $actual === null ? 'CREAR' : 'MODIFICAR',
            'permisos',
            $codigo,
            $actual,
            $datos
        );

        $this->db->transComplete();
    }
}
