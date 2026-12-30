<?php

namespace App\Controllers;

use App\Models\RolModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Gestión de roles y sus permisos (filtros 'auth' y 'gestor').
 */
class Roles extends BaseController
{
    public function index(): string
    {
        $modelo = new RolModel();

        return $this->pagina('roles/index', 'Roles', [
            'listaRoles' => $modelo->listar((int) session('entidad_id')),
            'permisos'   => $modelo->permisos(),
        ]);
    }

    /**
     * Crea o modifica un rol (AJAX). El registro a editar llega cifrado en 'registro'.
     */
    public function guardar(): ResponseInterface
    {
        $modelo = new RolModel();
        $actual = null;

        if ($this->texto('registro') !== '') {
            $codigo = descifrar_registro('roles', $this->texto('registro'));
            $actual = $codigo === null ? null : $modelo->buscar($codigo);

            if ($actual === null) {
                return $this->registroNoValido();
            }
        }

        $esAdmin  = $actual !== null && $actual['codigo'] === RolModel::ADMINISTRADOR;
        $todos    = array_keys($modelo->permisos());
        $nombre   = $this->texto('nombre');
        $activo   = $esAdmin || $this->request->getPost('activo') === '1' ? 1 : 0;
        $permisos = $esAdmin ? $todos : $this->marcados('permisos', $todos);
        $codigo   = $actual['codigo'] ?? $this->codigoDesde($nombre);

        $error = match (true) {
            $nombre === ''           => 'Ingrese el nombre del rol.',
            mb_strlen($nombre) > 100 => 'Máximo 100 caracteres.',
            $codigo === ''           => 'El nombre debe contener letras o números.',
            $actual === null && $modelo->buscar($codigo) !== null => 'Ya existe un rol con ese nombre o uno muy parecido.',
            default => null,
        };

        if ($error !== null) {
            return $this->conErrores(['nombre' => $error]);
        }

        $modelo->guardar($codigo, $actual, $nombre, $activo, $permisos);

        return $this->guardado($actual === null ? 'Rol creado.' : 'Rol actualizado.');
    }

    /** "Jefe de Área" => JEFE_DE_AREA (el código no cambia aunque luego se edite el nombre) */
    private function codigoDesde(string $nombre): string
    {
        helper('text');
        $codigo = preg_replace('/[^A-Z0-9]+/', '_', strtoupper(convert_accented_characters($nombre)));

        return trim(substr(trim($codigo, '_'), 0, 40), '_');
    }
}
