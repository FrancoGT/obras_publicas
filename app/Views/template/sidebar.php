<?php
// [ruta, etiqueta, icono de Lucide, activo]
$enlaces = [
    ['dashboard', 'Página principal', 'layout-dashboard', in_array($seccion, ['dashboard', 'dashboard/index'], true)],
];
if (es_gestor()) {
    $enlaces[] = ['usuarios', 'Usuarios', 'users', str_starts_with($seccion, 'usuarios')];
    $enlaces[] = ['roles', 'Roles', 'shield-check', str_starts_with($seccion, 'roles')];
    $enlaces[] = ['modulos', 'Módulos', 'boxes', str_starts_with($seccion, 'modulos')];
    $enlaces[] = ['permisos', 'Permisos', 'key-round', str_starts_with($seccion, 'permisos')];
}
?>
<div class="backdrop" id="backdrop"></div>

<aside class="sidebar" id="sidebar" aria-label="Barra lateral principal">
    <a class="brand" href="<?= site_url('dashboard') ?>">
        <span class="logo-mark"><i data-lucide="building-2"></i></span>
        <span class="brand-text"><strong>Obras Públicas</strong><span>Panel de control</span></span>
    </a>

    <nav class="sidebar-nav" aria-label="Navegación administrativa">
        <p class="nav-label">Menú principal</p>
        <?php foreach ($enlaces as [$ruta, $etiqueta, $icono, $activo]): ?>
            <a class="nav-link<?= $activo ? ' active' : '' ?>" href="<?= site_url($ruta) ?>" data-tooltip="<?= esc($etiqueta, 'attr') ?>"<?= $activo ? ' aria-current="page"' : '' ?>>
                <i data-lucide="<?= $icono ?>"></i><span class="nav-text"><?= esc($etiqueta) ?></span>
            </a>
        <?php endforeach ?>
        <hr class="nav-sep">
        <p class="nav-label">Cuenta</p>
        <a class="nav-link" href="<?= site_url('logout') ?>" data-tooltip="Cerrar sesión">
            <i data-lucide="log-out"></i><span class="nav-text">Cerrar sesión</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <button type="button" class="collapse-btn" id="collapseBtn" aria-label="Contraer o expandir la barra lateral">
            <i data-lucide="chevrons-left"></i><span class="collapse-text">Contraer menú</span>
        </button>
    </div>
</aside>
