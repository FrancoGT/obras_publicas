<?php

namespace App\Controllers;

use App\Models\ModuloModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Catálogo de módulos y sus operaciones (filtros 'auth' y 'gestor').
 */
class Modulos extends BaseController
{
    public function index(): string
    {
        return $this->pagina('modulos/index', 'Módulos', [
            'listaModulos' => (new ModuloModel())->listar(),
            'operaciones'  => ModuloModel::OPERACIONES,
        ]);
    }

    /**
     * Crea o modifica un módulo (AJAX). El registro a editar llega cifrado en 'registro'.
     * El código no se puede cambiar: es el prefijo de los permisos (modulo.accion).
     */
    public function guardar(): ResponseInterface
    {
        $modelo = new ModuloModel();
        $actual = null;

        if ($this->texto('registro') !== '') {
            $codigo = descifrar_registro('modulos', $this->texto('registro'));
            $actual = $codigo === null ? null : $modelo->buscar($codigo);

            if ($actual === null) {
                return $this->registroNoValido();
            }
        }

        $codigo      = $actual['codigo'] ?? $this->texto('codigo');
        $nombre      = $this->texto('nombre');
        $operaciones = $this->marcados('operaciones', array_keys(ModuloModel::OPERACIONES));

        $errores = array_filter([
            'nombre' => match (true) {
                $nombre === ''           => 'Ingrese el nombre del módulo.',
                mb_strlen($nombre) > 100 => 'Máximo 100 caracteres.',
                default                  => null,
            },
            'codigo' => match (true) {
                $actual !== null     => null,
                $codigo === ''       => 'Ingrese el código.',
                strlen($codigo) > 40 => 'Máximo 40 caracteres.',
                preg_match('/^[a-z][a-z0-9_]*$/D', $codigo) !== 1 => 'Use minúsculas, números o guion bajo, sin tildes ni espacios.',
                $modelo->buscar($codigo) !== null => 'Ya existe un módulo con ese código.',
                default => null,
            },
            'operaciones' => $operaciones === [] ? 'Marque al menos una operación.' : null,
        ]);

        if ($errores !== []) {
            return $this->conErrores($errores);
        }

        $modelo->guardar($codigo, $actual, $nombre, $operaciones);

        return $this->guardado($actual === null ? 'Módulo creado.' : 'Módulo actualizado.');
    }
}
