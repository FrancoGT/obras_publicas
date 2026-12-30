<?php
$accesoAnterior = session('acceso_anterior');
$accesoAnterior = $accesoAnterior === null
    ? 'Este es su primer ingreso'
    : fecha_local($accesoAnterior);
$roles = session('roles') ?: ['Sin rol asignado'];

$datos = [
    ['landmark', 'Entidad', (string) session('entidad_nombre')],
    ['shield-check', 'Rol', implode(', ', $roles)],
    ['clock', 'Último acceso', $accesoAnterior],
];
?>
<section class="view active">
    <div class="grid-12">
        <article class="card g12 welcome">
            <div class="kpi-icon"><i data-lucide="hard-hat"></i></div>
            <div>
                <h2>Bienvenido(a), <?= esc((string) session('nombres_apellidos')) ?></h2>
                <p>Sistema de gestión de obras públicas</p>
            </div>
        </article>

        <?php foreach ($datos as [$icono, $etiqueta, $valor]): ?>
            <article class="card g4">
                <div class="kpi-top"><div class="kpi-icon"><i data-lucide="<?= $icono ?>"></i></div></div>
                <p class="kpi-label"><?= esc($etiqueta) ?></p>
                <p class="kpi-text"><?= esc($valor) ?></p>
            </article>
        <?php endforeach ?>
    </div>
</section>
