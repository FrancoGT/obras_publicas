<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Usuarios de una entidad y sus roles.
 */
class UsuarioModel extends Model
{
    protected $table = 'usuarios';

    public function getFullName(): ?string
    {
        return session('nombres_apellidos');
    }

    /**
     * Id del primer usuario creado: por ahora es el único que gestiona usuarios y roles.
     */
    public function idPrimerUsuario(): int
    {
        return (int) ($this->db->table('usuarios')->selectMin('id')->get()->getRow()->id ?? 0);
    }

    /**
     * ¿El usuario y su entidad siguen activos? (se comprueba en cada petición)
     */
    public function tieneAcceso(int $idUsuario, int $idEntidad): bool
    {
        return $this->db->table('usuarios u')
            ->join('usuarios_entidad ue', 'ue.usuario_id = u.id')
            ->join('entidades e', 'e.id = ue.entidad_id')
            ->where(['u.id' => $idUsuario, 'e.id' => $idEntidad, 'u.activo' => 1, 'ue.activo' => 1, 'e.activo' => 1])
            ->countAllResults() > 0;
    }

    public function listar(int $idEntidad): array
    {
        return $this->db->table('usuarios u')
            ->select('u.id, u.documento, u.nombres, u.apellidos, u.correo, u.activo, u.ultimo_acceso')
            ->select('(u.bloqueado_hasta IS NOT NULL AND u.bloqueado_hasta > UTC_TIMESTAMP()) AS bloqueado', false)
            ->select("GROUP_CONCAT(r.nombre ORDER BY r.nombre SEPARATOR ', ') AS roles", false)
            ->select("GROUP_CONCAT(r.codigo ORDER BY r.codigo) AS roles_codigos", false)
            ->join('usuarios_entidad ue', 'ue.usuario_id = u.id')
            ->join('usuarios_roles ur', 'ur.usuario_id = ue.usuario_id AND ur.entidad_id = ue.entidad_id', 'left')
            ->join('roles r', 'r.codigo = ur.rol_codigo', 'left')
            ->where('ue.entidad_id', $idEntidad)
            ->groupBy('u.id')
            ->orderBy('u.apellidos, u.nombres')
            ->get()
            ->getResultArray();
    }

    /**
     * Datos editables del usuario (sin password_hash) con los códigos de sus roles.
     */
    public function buscar(int $idEntidad, int $id): ?array
    {
        $usuario = $this->db->table('usuarios u')
            ->select('u.id, u.documento, u.nombres, u.apellidos, u.correo, u.activo')
            ->join('usuarios_entidad ue', 'ue.usuario_id = u.id')
            ->where(['ue.entidad_id' => $idEntidad, 'u.id' => $id])
            ->get()
            ->getRowArray();

        if ($usuario === null) {
            return null;
        }

        $usuario['roles'] = array_column(
            $this->db->table('usuarios_roles')
                ->select('rol_codigo')
                ->where(['entidad_id' => $idEntidad, 'usuario_id' => $id])
                ->orderBy('rol_codigo')
                ->get()
                ->getResultArray(),
            'rol_codigo'
        );

        return $usuario;
    }

    /**
     * Crea ($actual = null) o modifica un usuario junto con sus roles.
     *
     * @param array        $datos documento, nombres, apellidos, correo, activo
     * @param list<string> $roles códigos ya validados
     */
    public function guardar(int $idEntidad, ?array $actual, array $datos, array $roles, string $password): int
    {
        sort($roles);
        $fila = $datos;

        if ($password !== '') {
            // Clave puesta por el gestor: es temporal, salvo que sea la suya. También desbloquea la cuenta.
            $fila += [
                'password_hash'         => password_hash($password, PASSWORD_DEFAULT),
                'debe_cambiar_password' => $actual !== null && (int) $actual['id'] === (int) session('user_id') ? 0 : 1,
                'intentos_fallidos'     => 0,
                'bloqueado_hasta'       => null,
            ];
        }

        $this->db->transException(true)->transStart();

        if ($actual === null) {
            $this->db->table('usuarios')->insert($fila);
            $id = (int) $this->db->insertID();
            $this->db->table('usuarios_entidad')->insert(['entidad_id' => $idEntidad, 'usuario_id' => $id]);
        } else {
            $id = (int) $actual['id'];
            $this->db->table('usuarios')->where('id', $id)->update($fila);
            $this->db->table('usuarios_roles')->where(['entidad_id' => $idEntidad, 'usuario_id' => $id])->delete();
        }

        $this->db->table('usuarios_roles')->insertBatch(array_map(
            static fn (string $rol): array => ['entidad_id' => $idEntidad, 'usuario_id' => $id, 'rol_codigo' => $rol],
            $roles
        ));

        unset($actual['id']);
        (new AuditoriaModel())->registrar(
            $actual === null ? 'CREAR' : 'MODIFICAR',
            'usuarios',
            (string) $id,
            $actual,
            $datos + ['roles' => $roles, 'cambio_password' => $password !== '']
        );

        $this->db->transComplete();

        return $id;
    }
}
