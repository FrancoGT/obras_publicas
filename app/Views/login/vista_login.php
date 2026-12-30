<!doctype html>
<html lang="es" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · Obras Públicas</title>
    <?= view('template/styles') ?>
</head>
<body>
<button type="button" class="icon-btn login-theme" id="themeBtn" aria-label="Cambiar entre modo claro y oscuro">
    <i data-lucide="sun" class="icon-sun"></i><i data-lucide="moon" class="icon-moon"></i>
</button>

<main class="login-page">
    <div class="card login-card">
        <div class="login-brand">
            <span class="logo-mark"><i data-lucide="building-2"></i></span>
            <strong>Obras Públicas</strong>
        </div>
        <div class="login-head">
            <h1>Iniciar sesión</h1>
            <p>Ingresa tus credenciales para acceder al sistema.</p>
        </div>

        <form class="login-form" method="post" action="<?= site_url('login') ?>">
            <?= csrf_field() ?>
            <?= $error ?? '' ?>
            <?php if (is_string($aviso = session()->getFlashdata('error'))): ?>
                <div class="alert alert-danger"><?= esc($aviso) ?></div>
            <?php endif ?>
            <div class="field">
                <label for="correo">Correo</label>
                <input type="email" id="correo" name="correo" placeholder="nombre@entidad.gob.pe"
                       value="<?= esc((string) service('request')->getPost('correo'), 'attr') ?>" autocomplete="username" autofocus>
                <?= form_error_alert('correo') ?>
            </div>
            <div class="field">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" autocomplete="current-password">
                <?= form_error_alert('password') ?>
            </div>
            <button type="submit" class="btn btn-primary btn-block"><i data-lucide="log-in"></i> Ingresar</button>
        </form>
    </div>
</main>
</body>
</html>
