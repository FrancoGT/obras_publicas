<?php
$seccion = uri_string();
$titulo ??= 'Página principal';
$nombreUsuario = $nombres_apellidos ?? session('nombres_apellidos') ?? 'Usuario';
$rolUsuario = implode(', ', session('roles') ?: ['Sin rol asignado']);
$iniciales = iniciales($nombreUsuario);
?>
<!doctype html>
<html lang="es" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($titulo) ?> · Obras Públicas</title>
    <?= view('template/styles') ?>
</head>
<body>
<?= view('template/sidebar', ['seccion' => $seccion]) ?>

<div class="main">
    <header class="header">
        <button type="button" class="menu-btn" id="menuBtn" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false"><i data-lucide="menu"></i></button>

        <div class="header-titles">
            <h1><?= esc($titulo) ?></h1>
            <p>Inicio / <?= esc($titulo) ?></p>
        </div>

        <div class="header-actions">
            <button type="button" class="icon-btn" id="themeBtn" aria-label="Cambiar entre modo claro y oscuro">
                <i data-lucide="sun" class="icon-sun"></i><i data-lucide="moon" class="icon-moon"></i>
            </button>

            <div class="has-dropdown">
                <button type="button" class="user-btn" id="profileBtn" aria-label="Menú de usuario" aria-controls="profileDropdown" aria-expanded="false">
                    <span class="avatar-ini" aria-hidden="true"><?= esc($iniciales) ?></span>
                    <span class="user-meta"><strong><?= esc($nombreUsuario) ?></strong><span><?= esc($rolUsuario) ?></span></span>
                    <i data-lucide="chevron-down"></i>
                </button>
                <div class="dropdown profile-menu" id="profileDropdown">
                    <div class="pm-user">
                        <div><strong><?= esc($nombreUsuario) ?></strong><span><?= esc((string) session('user_name')) ?></span></div>
                    </div>
                    <a class="pm-item danger" href="<?= site_url('logout') ?>"><i data-lucide="log-out"></i> Cerrar sesión</a>
                </div>
            </div>
        </div>
    </header>

    <main class="content">
        <?php foreach (['ok' => 'alert-ok', 'error' => 'alert-danger'] as $clave => $clase): ?>
            <?php if (is_string($mensaje = session()->getFlashdata($clave))): ?>
                <div class="alert <?= $clase ?> aviso" role="status"><?= esc($mensaje) ?></div>
            <?php endif ?>
        <?php endforeach ?>
