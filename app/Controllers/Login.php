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
            'username' => ['label' => 'Usuario', 'rules' => 'required'],
            'password' => ['label' => 'Contraseña', 'rules' => 'required'],
        ];
        $messages = [
            'username' => ['required' => 'Usuario debe ser ingresado!!!'],
            'password' => ['required' => 'Contraseña debe ser ingresada!!!'],
        ];

        if (! $this->validate($rules, $messages)) {
            return view('login/vista_login');
        }

        $usuario = $admin->checkLogin(
            (string) $this->request->getPost('username'),
            (string) $this->request->getPost('password')
        );

        if ($usuario === null) {
            return view('login/vista_login', [
                'error' => '<div class="alert alert-danger" style="margin-top: 3px">
                    <div class="header"><b>ERROR</b> Usuario y/o contraseña incorrectos o el Usuario esta Inactivo!!!!</div></div>',
            ]);
        }

        $session = session();
        $session->regenerate();
        $session->set([
            'user_id'           => $usuario->id_user,
            'user_name'         => $usuario->username,
            'nombres_apellidos' => $usuario->nombres_apellidos,
            'current_id'        => -1,
        ]);

        return redirect()->to(site_url('dashboard'));
    }

    public function getflash(): string
    {
        return (string) session()->getFlashdata('flash_welcome');
    }
}
