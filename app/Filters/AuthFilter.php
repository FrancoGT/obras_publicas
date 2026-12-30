<?php

namespace App\Filters;

use App\Models\UsuarioModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Exige sesión iniciada y que el usuario siga activo. Las páginas redirigen al login; las peticiones
 * AJAX reciben 401 en JSON (el front-end redirige al login al recibirlo).
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $idUsuario = (int) session('user_id');

        if ($idUsuario > 0) {
            if ((new UsuarioModel())->tieneAcceso($idUsuario, (int) session('entidad_id'))) {
                return null;
            }

            // Desactivado después de iniciar sesión
            session()->destroy();
        }

        if ($request->isAJAX()) {
            return service('response')->setStatusCode(401)->setJSON([
                'status'   => 'error',
                'message'  => 'La sesión ha expirado. Inicie sesión nuevamente.',
                'redirect' => site_url('login'),
            ]);
        }

        return redirect()->to(site_url('login'));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
