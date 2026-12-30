<?php

namespace App\Controllers;

use App\Models\AdminModel;

class Login extends BaseController
{
    public function index()
    {
        $admin = new AdminModel();

        // Si la sesión ya está registrada, ir a la página principal.
        if ($admin->loggedId() !== null) {
            return redirect()->to(site_url('dashboard'));
        }

        if ($this->request->is('get')) {
            return view('login/vista_login');
        }

        $rules = [
            'correo'   => ['label' => 'Correo', 'rules' => 'required|valid_email'],
            'password' => ['label' => 'Contraseña', 'rules' => 'required'],
        ];
        $messages = [
            'correo'   => ['required' => 'Ingrese su correo.', 'valid_email' => 'Ingrese un correo válido.'],
            'password' => ['required' => 'Ingrese su contraseña.'],
        ];

        if (! $this->validate($rules, $messages)) {
            return view('login/vista_login');
        }

        $usuario = $admin->checkLogin(
            (string) $this->request->getPost('correo'),
            (string) $this->request->getPost('password')
        );

        if ($usuario === null) {
            return view('login/vista_login', [
                'error' => '<div class="alert alert-danger">Correo o contraseña incorrectos, o cuenta inactiva o bloqueada temporalmente.</div>',
            ]);
        }

        $session = session();
        $session->regenerate();
        $session->set([
            'user_id'           => (int) $usuario->id,
            'user_name'         => $usuario->correo,
            'nombres_apellidos' => trim($usuario->nombres . ' ' . $usuario->apellidos),
            'entidad_id'        => $usuario->entidad_id,
            'entidad_nombre'    => $usuario->entidad_nombre,
            'roles'             => $usuario->roles,
            'acceso_anterior'   => $usuario->ultimo_acceso, // UTC, null si es el primer ingreso
            'current_id'        => -1,
        ]);

        return redirect()->to(site_url('dashboard'));
    }

    public function getflash(): string
    {
        return (string) session()->getFlashdata('flash_welcome');
    }
}
