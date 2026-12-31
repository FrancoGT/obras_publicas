<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Autenticación (rutas públicas)
$routes->match(['GET', 'POST'], 'login', 'Login::index');
$routes->get('login/getflash', 'Login::getflash');
$routes->get('logout', 'Logout::index');

$routes->addRedirect('/', 'dashboard');

// Todo lo demás requiere sesión iniciada
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    // Dashboard (página de bienvenida)
    $routes->get('dashboard', 'Dashboard::index');
    $routes->get('dashboard/index', 'Dashboard::index');

    // Usuarios, roles, módulos y permisos (solo el primer usuario creado, ver es_gestor())
    $routes->group('', ['filter' => ['auth', 'gestor']], static function (RouteCollection $routes): void {
        $routes->get('usuarios', 'Usuarios::index');
        $routes->post('usuarios/guardar', 'Usuarios::guardar');

        $routes->get('roles', 'Roles::index');
        $routes->post('roles/guardar', 'Roles::guardar');

        $routes->get('modulos', 'Modulos::index');
        $routes->post('modulos/guardar', 'Modulos::guardar');

        $routes->get('permisos', 'Permisos::index');
        $routes->post('permisos/guardar', 'Permisos::guardar');
    });

    // Pagos y Cliente están deshabilitados: sus modelos consultan las tablas tbl_* del
    // esquema anterior. Volver a registrar sus rutas cuando se adapten a sigop_arequipa.
});
