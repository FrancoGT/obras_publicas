<?php

namespace App\Controllers;

use App\Models\PermisoModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Catálogo de permisos (filtros 'auth' y 'gestor'). Se otorgan a los roles desde Roles.
 */
class Permisos extends BaseController
{
    public function index(): string
    {
        return $this->pagina('permisos/index', 'Permisos', [
            'listaPermisos' => (new PermisoModel())->listar(),
        ]);
    }

    /**
     * Crea o modifica un permiso (AJAX). El registro a editar llega cifrado en 'registro'.
     * El código no se puede cambiar: es el que comprueba la aplicación.
     */
    public function guardar(): ResponseInterface
    {
        $modelo = new PermisoModel();
        $actual = null;

        if ($this->texto('registro') !== '') {
            $codigo = descifrar_registro('permisos', $this->texto('registro'));
            $actual = $codigo === null ? null : $modelo->buscar($codigo);

            if ($actual === null) {
                return $this->registroNoValido();
            }
        }

        $codigo      = $actual['codigo'] ?? $this->texto('codigo');
        $descripcion = $this->texto('descripcion');

        $errores = array_filter([
            'descripcion' => match (true) {
                $descripcion === ''           => 'Ingrese la descripción.',
                mb_strlen($descripcion) > 200 => 'Máximo 200 caracteres.',
                default                       => null,
            },
            'codigo' => match (true) {
                $actual !== null     => null,
                $codigo === ''       => 'Ingrese el código.',
                strlen($codigo) > 60 => 'Máximo 60 caracteres.',
                preg_match('/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/D', $codigo) !== 1 => 'Use el formato modulo.accion, en minúsculas y sin tildes ni espacios.',
                $modelo->buscar($codigo) !== null => 'Ya existe un permiso con ese código.',
                default => null,
            },
        ]);

        if ($errores !== []) {
            return $this->conErrores($errores);
        }

        $modelo->guardar($codigo, $actual, $descripcion);

        return $this->guardado($actual === null ? 'Permiso creado.' : 'Permiso actualizado.');
    }
}
