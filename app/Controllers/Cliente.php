<?php

namespace App\Controllers;

use App\Models\ClienteModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Asignación de personal: trabajadores asignados al proyecto configurado
 * en Config\Obras::$idProyectoConstruccion.
 */
class Cliente extends BaseController
{
    public function index(): string
    {
        $idProyecto = config('Obras')->idProyectoConstruccion;

        return view('template/header')
            . view('cliente/index', [
                'nombreProyecto' => (new ClienteModel())->nombreProyecto($idProyecto),
            ])
            . view('template/footer');
    }

    public function getClientes(): ResponseInterface
    {
        $idProyecto = config('Obras')->idProyectoConstruccion;

        return $this->response->setJSON((new ClienteModel())->selectAll($idProyecto));
    }
}
