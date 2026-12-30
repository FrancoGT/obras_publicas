<?php

namespace App\Controllers;

use App\Models\RolModel;
use App\Models\UsuarioModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Gestión de usuarios de la entidad en sesión (filtros 'auth' y 'gestor').
 */
class Usuarios extends BaseController
{
    public function index(): string
    {
        $modelo = new UsuarioModel();

        return $this->pagina('usuarios/index', 'Usuarios', [
            'usuarios'  => $modelo->listar((int) session('entidad_id')),
            'idPrimero' => $modelo->idPrimerUsuario(),
            'roles'     => (new RolModel())->listar((int) session('entidad_id')),
        ]);
    }

    /**
     * Crea o modifica un usuario (AJAX). El registro a editar llega cifrado en 'registro'.
     */
    public function guardar(): ResponseInterface
    {
        $modelo    = new UsuarioModel();
        $idEntidad = (int) session('entidad_id');
        $actual    = null;

        if ($this->texto('registro') !== '') {
            $id     = descifrar_registro('usuarios', $this->texto('registro'));
            $actual = $id === null ? null : $modelo->buscar($idEntidad, (int) $id);

            if ($actual === null) {
                return $this->registroNoValido();
            }
        }

        $roles    = (new RolModel())->asignables($actual['roles'] ?? []);
        $elegidos = $this->marcados('roles', array_map(strval(...), array_keys($roles)));
        $datos    = [
            'documento' => $this->texto('documento'),
            'nombres'   => $this->texto('nombres'),
            'apellidos' => $this->texto('apellidos'),
            'correo'    => mb_strtolower($this->texto('correo')),
            'activo'    => $this->request->getPost('activo') === '1' ? 1 : 0,
        ];

        // El primer usuario gestiona el sistema: no puede quedarse sin acceso.
        if ($actual !== null && (int) $actual['id'] === $modelo->idPrimerUsuario()) {
            $datos['activo'] = 1;
            $elegidos        = array_values(array_unique([...$elegidos, RolModel::ADMINISTRADOR]));
        }

        $password = $this->request->getPost('password');
        $password = is_string($password) ? $password : '';
        $errores  = $this->validar($datos, $elegidos, $password, $actual);

        if ($errores !== []) {
            return $this->conErrores($errores);
        }

        $datos['documento'] = $datos['documento'] === '' ? null : $datos['documento'];
        $id                 = $modelo->guardar($idEntidad, $actual, $datos, $elegidos, $password);

        if ($id === (int) session('user_id')) {
            session()->set([
                'user_name'         => $datos['correo'],
                'nombres_apellidos' => $datos['nombres'] . ' ' . $datos['apellidos'],
                'roles'             => array_intersect_key($roles, array_flip($elegidos)),
            ]);
        }

        return $this->guardado($actual === null ? 'Usuario creado.' : 'Usuario actualizado.');
    }

    /** @return array<string, string> campo => mensaje */
    private function validar(array $datos, array $roles, string $password, ?array $actual): array
    {
        $id         = (int) ($actual['id'] ?? 0);
        $validacion = service('validation');
        $validacion->setRules([
            'nombres'   => 'required|max_length[120]',
            'apellidos' => 'required|max_length[120]',
            'documento' => "permit_empty|alpha_dash|max_length[20]|is_unique[usuarios.documento,id,{$id}]",
            'correo'    => "required|max_length[254]|valid_email|is_unique[usuarios.correo,id,{$id}]",
        ], [
            'nombres'   => ['required' => 'Ingrese los nombres.', 'max_length' => 'Máximo 120 caracteres.'],
            'apellidos' => ['required' => 'Ingrese los apellidos.', 'max_length' => 'Máximo 120 caracteres.'],
            'documento' => [
                'alpha_dash' => 'Use solo letras, números y guiones.',
                'max_length' => 'Máximo 20 caracteres.',
                'is_unique'  => 'Ya existe un usuario con ese documento.',
            ],
            'correo' => [
                'required'    => 'Ingrese el correo.',
                'max_length'  => 'Máximo 254 caracteres.',
                'valid_email' => 'Ingrese un correo válido.',
                'is_unique'   => 'Ya existe un usuario con ese correo.',
            ],
        ]);
        $validacion->run($datos);
        $errores = $validacion->getErrors();

        if ($roles === []) {
            $errores['roles'] = 'Seleccione al menos un rol.';
        }

        // bcrypt solo usa los primeros 72 bytes
        if (($password !== '' || $actual === null) && (mb_strlen($password) < 10 || strlen($password) > 72)) {
            $errores['password'] = 'La contraseña debe tener entre 10 y 72 caracteres.';
        }

        return $errores;
    }
}
