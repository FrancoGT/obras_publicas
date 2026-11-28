<?php
$seccion = uri_string();
$titulo = match ($seccion) {
    'dashboard', 'dashboard/index' => 'Página principal',
    'cliente' => 'Asignación de personal',
    default => 'Pagos pendientes',
};
$nombreUsuario = $nombres_apellidos ?? session('nombres_apellidos') ?? 'Usuario';
?>
<!doctype html>
<html class="no-js" lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= esc($titulo) ?> · Obras Públicas</title>
    <link rel="stylesheet" href="<?= base_url('assets/alui/css/dataTables.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/alui/css/select2.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/alui/css/sweetalert2.min.css') ?>">
    <?= view('template/styles') ?>
    <!-- jQuery + Bootstrap 5 (las vistas usan $ y DataTable en línea, por eso se cargan en el head) -->
    <script src="<?= base_url('assets/alui/bundles/libscripts.bundle.js') ?>"></script>
    <script src="<?= base_url('assets/alui/bundles/dataTables.bundle.js') ?>"></script>
    <script src="<?= base_url('assets/alui/bundles/sweetalert2.bundle.js') ?>"></script>
    <script src="<?= base_url('assets/alui/bundles/select2.bundle.js') ?>"></script>
    <script src="<?= base_url('dist/js/funciones_auxiliares.js') ?>"></script>
    <script src="<?= base_url('assets/alui/js/obras.js') ?>" defer></script>
</head>
<body data-login-url="<?= site_url('login') ?>">
<div id="layout-e" class="theme-blue">

    <!-- Navegación superior -->
    <div class="header fixed-top shadow">
        <nav class="navbar navbar-light bg-dark py-2 px-2">
            <div class="container-fluid">
                <a href="<?= site_url('dashboard') ?>" class="me-3 me-lg-4 brand-icon d-flex align-items-center text-decoration-none">
                    <i class="fa fa-building fs-4 text-primary" aria-hidden="true"></i>
                    <span class="ms-2 fw-bold text-light d-none d-sm-inline">Obras Públicas</span>
                </a>

                <div class="h-right flex-grow-1 justify-content-end d-flex align-items-center">
                    <?php if (session('user_id') !== null): ?>
                        <div class="dropdown user-profile ms-2 ms-sm-3">
                            <a class="nav-link dropdown-toggle p-0 d-flex align-items-center text-light" href="#"
                               role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="d-none d-md-inline me-2 small"><?= esc($nombreUsuario) ?></span>
                                <img class="avatar rounded-circle img-thumbnail" src="<?= base_url('assets/alui/images/profile_av.png') ?>" alt="">
                            </a>
                            <div class="dropdown-menu rounded-lg shadow border-0 dropdown-animation dropdown-menu-end p-0 m-0">
                                <div class="card border-0 w240">
                                    <div class="card-body border-bottom">
                                        <div class="d-flex py-1">
                                            <img class="avatar rounded-circle" src="<?= base_url('assets/alui/images/profile_av.png') ?>" alt="">
                                            <div class="flex-fill ms-3">
                                                <p class="mb-0 text-muted"><span class="fw-bold"><?= esc($nombreUsuario) ?></span></p>
                                                <small class="text-muted"><?= esc((string) session('user_name')) ?></small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="list-group m-2">
                                        <a href="<?= site_url('logout') ?>" class="list-group-item list-group-item-action border-0">
                                            <i class="w30 fa fa-sign-out"></i>Cerrar sesión
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a class="btn btn-primary btn-sm" href="<?= site_url('login') ?>"><i class="fa fa-sign-in me-1"></i>Iniciar sesión</a>
                    <?php endif ?>
                    <div class="d-flex ms-2 ms-sm-3">
                        <button type="button" class="btn btn-link nav-link d-block d-xl-none menu-toggle text-primary p-0"
                                aria-controls="admin-sidebar" aria-expanded="false" aria-label="Menú principal">
                            <i class="fa fa-bars"></i>
                        </button>
                    </div>
                </div>
            </div>
        </nav>
    </div>

    <?= view('template/sidebar', ['seccion' => $seccion]) ?>

    <!-- Área principal -->
    <div class="main px-xl-5 px-lg-4 px-md-3">
        <div class="body-header border-bottom d-flex py-3">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col">
                        <small class="text-muted">Obras Públicas</small>
                        <h1 class="h4 mt-1 mb-0"><?= esc($titulo) ?></h1>
                    </div>
                </div>
            </div>
        </div>

        <div class="body d-flex py-lg-4 py-3">
            <div class="container-fluid">
