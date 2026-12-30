<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }

    /**
     * Arma la página completa: cabecera, contenido y pie.
     */
    protected function pagina(string $vista, string $titulo, array $datos = []): string
    {
        return view('template/header', ['titulo' => $titulo])
            . view($vista, $datos)
            . view('template/footer');
    }

    /**
     * Campo POST como texto sin espacios sobrantes (vacío si falta o no es texto).
     */
    protected function texto(string $campo): string
    {
        $valor = $this->request->getPost($campo);

        return is_string($valor) ? trim($valor) : '';
    }

    /**
     * Casillas marcadas de un grupo, limitadas a las opciones permitidas.
     *
     * @return list<string>
     */
    protected function marcados(string $campo, array $permitidos): array
    {
        return array_values(array_intersect($permitidos, array_filter((array) $this->request->getPost($campo), is_string(...))));
    }

    /** Respuesta AJAX de un modal: errores por campo (la clave 'general' va arriba del formulario). */
    protected function conErrores(array $errores): ResponseInterface
    {
        return $this->response->setStatusCode(422)->setJSON(['errores' => $errores]);
    }

    protected function registroNoValido(): ResponseInterface
    {
        return $this->conErrores(['general' => 'El registro ya no está disponible. Recargue la página.']);
    }

    /** Respuesta AJAX correcta: el aviso se muestra al recargar la página. */
    protected function guardado(string $aviso): ResponseInterface
    {
        session()->setFlashdata('ok', $aviso);

        return $this->response->setJSON(['ok' => true]);
    }
}
