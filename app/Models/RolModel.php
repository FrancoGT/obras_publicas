<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Roles y sus permisos. Los roles son comunes a todas las entidades.
 */
class RolModel extends Model
{
    /** Conserva siempre todos sus permisos y no se puede desactivar. */
    public const ADMINISTRADOR = 'ADMINISTRADOR';

    protected $table      = 'roles';
    protected $primaryKey = 'codigo';

    public function listar(int $idEntidad): array
    {
        $usuarios = $this->db->table('usuarios_roles')->select('COUNT(*)', false)
            ->where('rol_codigo = r.codigo', null, false)->where('entidad_id', $idEntidad);
        $permisos = $this->db->table('roles_permisos')->select('JSON_ARRAYAGG(permiso_codigo)', false) // GROUP_CONCAT se trunca a 1024 bytes
            ->where('rol_codigo = r.codigo', null, false);

        return $this->db->table('roles r')
            ->select('r.codigo, r.nombre, r.activo')
            ->selectSubquery($permisos, 'permisos_codigos')
            ->selectSubquery($usuarios, 'usuarios')
            ->orderBy('r.nombre')
            ->get()
            ->getResultArray();
    }

    /**
     * Roles que se pueden asignar: los activos y los que el usuario ya tiene.
     *
     * @param list<string> $asignados
     *
     * @return array<string, string> código => nombre
     */
    public function asignables(array $asignados = []): array
    {
        $consulta = $this->db->table('roles')->select('codigo, nombre')->where('activo', 1);
        if ($asignados !== []) {
            $consulta->orWhereIn('codigo', $asignados);
        }

        return array_column($consulta->orderBy('nombre')->get()->getResultArray(), 'nombre', 'codigo');
    }

    /** @return array<string, string> código => descripción */
    public function permisos(): array
    {
        return array_column(
            $this->db->table('permisos')->orderBy('codigo')->get()->getResultArray(),
            'descripcion',
            'codigo'
        );
    }

    public function buscar(string $codigo): ?array
    {
        $rol = $this->db->table('roles')->where('codigo', $codigo)->get()->getRowArray();

        if ($rol === null) {
            return null;
        }

        $rol['permisos'] = array_column(
            $this->db->table('roles_permisos')->select('permiso_codigo')->where('rol_codigo', $rol['codigo'])
                ->orderBy('permiso_codigo')->get()->getResultArray(),
            'permiso_codigo'
        );

        return $rol;
    }

    /**
     * Crea ($actual = null) o modifica un rol y reemplaza sus permisos.
     *
     * @param list<string> $permisos códigos ya validados
     */
    public function guardar(string $codigo, ?array $actual, string $nombre, int $activo, array $permisos): void
    {
        sort($permisos);
        $datos = ['nombre' => $nombre, 'activo' => $activo];

        $this->db->transException(true)->transStart();

        if ($actual === null) {
            $this->db->table('roles')->insert(['codigo' => $codigo] + $datos);
        } else {
            $this->db->table('roles')->where('codigo', $codigo)->update($datos);
            $this->db->table('roles_permisos')->where('rol_codigo', $codigo)->delete();
        }

        if ($permisos !== []) {
            $this->db->table('roles_permisos')->insertBatch(array_map(
                static fn (string $p): array => ['rol_codigo' => $codigo, 'permiso_codigo' => $p],
                $permisos
            ));
        }

        unset($actual['codigo']);
        (new AuditoriaModel())->registrar(
            $actual === null ? 'CREAR' : 'MODIFICAR',
            'roles',
            $codigo,
            $actual,
            $datos + ['permisos' => $permisos]
        );

        $this->db->transComplete();
    }
}
