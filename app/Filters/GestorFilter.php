<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Limita el acceso a quien gestiona usuarios y roles (ver es_gestor()).
 * Usar siempre después del filtro 'auth'.
 */
class GestorFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (es_gestor()) {
            return null;
        }

        if ($request->isAJAX()) {
            return service('response')->setStatusCode(403)->setJSON(['message' => 'No tiene permiso para realizar esta acción.']);
        }

        return redirect()->to(site_url('dashboard'))->with('error', 'No tiene permiso para acceder a esa página.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
