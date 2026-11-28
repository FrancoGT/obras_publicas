<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Autenticación (rutas públicas)
$routes->match(['GET', 'POST'], 'login', 'Login::index');
$routes->get('login/getflash', 'Login::getflash');
$routes->get('logout', 'Logout::index');

// Todo lo demás requiere sesión iniciada
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    // Controlador por defecto (en CI3: $route['default_controller'] = 'pagos')
    $routes->get('/', 'Pagos::index');

    // Dashboard
    $routes->get('dashboard', 'Dashboard::index');
    $routes->get('dashboard/index', 'Dashboard::index');

    // Pagos
    $routes->get('pagos', 'Pagos::index');
    $routes->get('pagos/ajax_list', 'Pagos::ajaxList');
    $routes->get('pagos/tareo/(:num)', 'Pagos::tareo/$1');
    $routes->post('pagos/actualizar_control_semanal', 'Pagos::actualizarControlSemanal');

    // Clientes
    $routes->get('cliente', 'Cliente::index');
    $routes->get('cliente/get_clientes', 'Cliente::getClientes');
});
