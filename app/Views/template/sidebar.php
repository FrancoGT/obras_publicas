<?php
$enlaces = [
    ['dashboard', 'Página principal', 'fa-dashboard', in_array($seccion, ['dashboard', 'dashboard/index'], true)],
    ['cliente', 'Asignación de personal', 'fa-users', $seccion === 'cliente'],
    ['pagos', 'Pagos pendientes', 'fa-money', in_array($seccion, ['', 'pagos'], true)],
];
?>
<!-- Barra lateral -->
<div id="admin-sidebar" class="sidebar px-3 py-2 py-md-3">
    <nav class="d-flex flex-column h-100" aria-label="Navegación administrativa">
        <ul class="menu-list flex-grow-1">
            <li class="divider py-2 text-uppercase"><small>Menú</small></li>
            <?php foreach ($enlaces as [$ruta, $etiqueta, $icono, $activo]): ?>
                <li>
                    <a class="m-link<?= $activo ? ' active' : '' ?>" href="<?= site_url($ruta) ?>"<?= $activo ? ' aria-current="page"' : '' ?>>
                        <i class="fa <?= $icono ?>" aria-hidden="true"></i><span><?= esc($etiqueta) ?></span>
                    </a>
                </li>
            <?php endforeach ?>
            <li class="divider mt-4 py-2 border-top text-uppercase"><small>Cuenta</small></li>
            <?php if (session('user_id') !== null): ?>
                <li><a class="m-link" href="<?= site_url('logout') ?>"><i class="fa fa-sign-out" aria-hidden="true"></i><span>Cerrar sesión</span></a></li>
            <?php else: ?>
                <li><a class="m-link" href="<?= site_url('login') ?>"><i class="fa fa-sign-in" aria-hidden="true"></i><span>Iniciar sesión</span></a></li>
            <?php endif ?>
        </ul>

        <button type="button" class="btn btn-link sidebar-mini-btn text-light d-none d-lg-block" aria-label="Contraer menú">
            <span><i class="fa fa-arrow-left"></i></span>
        </button>
    </nav>
</div>
