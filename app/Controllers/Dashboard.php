<?php

namespace App\Controllers;

use App\Models\UsuarioModel;

/**
 * La ruta está protegida con el filtro 'auth' (ver app/Config/Routes.php).
 */
class Dashboard extends BaseController
{
    public function index(): string
    {
        $usuario = new UsuarioModel();

        $this->reiniciarCurrentId();

        return view('template/header', ['nombres_apellidos' => $usuario->getFullName()])
            . view('dashboard/index')
            . view('template/footer');
    }

    private function reiniciarCurrentId(): void
    {
        session()->set('current_id', -1);
    }
}
