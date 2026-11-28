<!doctype html>
<html class="no-js" lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Iniciar sesión · Obras Públicas</title>
    <?= view('template/styles') ?>
</head>
<body>
<div id="layout-e" class="theme-blue">
    <div class="main auth-div p-2 py-3 p-xl-5">
        <div class="body d-flex p-0 p-xl-5">
            <div class="container-fluid">
                <div class="row g-0">
                    <!-- Panel informativo -->
                    <div class="col-lg-6 d-none d-lg-flex justify-content-center align-items-center rounded-lg auth-h100">
                        <div style="max-width: 25rem;">
                            <div class="text-center mb-5">
                                <i class="fa fa-building text-primary" style="font-size: 4rem;" aria-hidden="true"></i>
                            </div>
                            <div class="mb-5">
                                <h2 class="color-900">Obras Públicas</h2>
                            </div>
                            <ul class="mb-5">
                                <li class="mb-4">
                                    <span class="d-block fw-bold">Asignación de personal</span>
                                    <span class="text-muted">Registra y consulta el personal asignado a cada obra.</span>
                                </li>
                                <li>
                                    <span class="d-block fw-bold">Control de pagos</span>
                                    <span class="text-muted">Tareo semanal de horas y pagos pendientes de los trabajadores.</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Formulario -->
                    <div class="col-lg-6 d-flex justify-content-center align-items-center border-0 rounded-lg auth-h100">
                        <div class="w-100 p-4 p-md-5 card border-0" style="max-width: 32rem;">
                            <form class="row g-1 p-0 p-md-4" method="post" action="<?= site_url('login') ?>">
                                <?= csrf_field() ?>
                                <div class="col-12 text-center mb-5">
                                    <h1>Iniciar sesión</h1>
                                    <span class="text-muted">Ingresa tus credenciales para acceder al sistema.</span>
                                </div>
                                <?php if (! empty($error)): ?>
                                    <div class="col-12"><?= $error ?></div>
                                <?php endif ?>
                                <div class="col-12">
                                    <div class="mb-2">
                                        <label class="form-label" for="username">Usuario</label>
                                        <input class="form-control form-control-lg" id="username" name="username"
                                               value="<?= esc((string) service('request')->getPost('username')) ?>" autocomplete="username" autofocus>
                                        <?= form_error_alert('username') ?>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="mb-2">
                                        <label class="form-label" for="password">Contraseña</label>
                                        <input class="form-control form-control-lg" type="password" id="password" name="password"
                                               placeholder="***************" autocomplete="current-password">
                                        <?= form_error_alert('password') ?>
                                    </div>
                                </div>
                                <div class="col-12 text-center mt-4">
                                    <button type="submit" class="btn btn-lg btn-block btn-dark lift text-uppercase w-100">Ingresar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
