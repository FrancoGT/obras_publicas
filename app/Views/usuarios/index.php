<?php
$campos = [
    ['nombres', 'Nombres', 'text', 120, true],
    ['apellidos', 'Apellidos', 'text', 120, true],
    ['documento', 'Documento (opcional)', 'text', 20, false],
    ['correo', 'Correo', 'email', 254, true],
];
?>
<section class="card">
    <div class="card-head">
        <div><h3>Usuarios</h3><p>Personas con acceso a <?= esc((string) session('entidad_nombre')) ?></p></div>
        <div class="spacer"></div>
        <button type="button" class="btn btn-primary btn-sm" data-modal="modalUsuario"><i data-lucide="user-plus"></i> Nuevo usuario</button>
    </div>
    <div class="table-tools">
        <div class="tool-search">
            <i data-lucide="search"></i>
            <input type="search" data-filtrar="tablaUsuarios" placeholder="Buscar por nombre, correo o rol…" aria-label="Buscar usuarios">
        </div>
    </div>
    <div class="table-wrap">
        <table id="tablaUsuarios" aria-label="Usuarios">
            <thead><tr><th>Usuario</th><th>Documento</th><th>Roles</th><th>Último acceso</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
                <?php
                $esPrimero = (int) $u['id'] === $idPrimero;
                $registro  = [
                    'registro'  => cifrar_registro('usuarios', $u['id']),
                    'nombres'   => $u['nombres'],
                    'apellidos' => $u['apellidos'],
                    'documento' => $u['documento'],
                    'correo'    => $u['correo'],
                    'activo'    => (bool) $u['activo'],
                    'roles[]'   => $u['roles_codigos'] === null ? [] : explode(',', $u['roles_codigos']),
                    // El primer usuario no puede desactivarse ni perder el rol Administrador
                    'fijos'     => $esPrimero ? ['activo', \App\Models\RolModel::ADMINISTRADOR] : [],
                ];
                ?>
                <tr>
                    <td><span class="cell-main"><?= esc($u['nombres'] . ' ' . $u['apellidos']) ?></span><br><span class="cell-sub"><?= esc($u['correo']) ?></span></td>
                    <td><?= esc($u['documento'] ?? '—') ?></td>
                    <td><?= esc($u['roles'] ?? 'Sin rol') ?></td>
                    <td><span class="cell-sub"><?= $u['ultimo_acceso'] === null ? 'Nunca' : esc(fecha_local($u['ultimo_acceso'])) ?></span></td>
                    <td>
                        <?php if (! $u['activo']): ?>
                            <span class="badge badge-neutral">Inactivo</span>
                        <?php elseif ($u['bloqueado']): ?>
                            <span class="badge badge-bad">Bloqueado</span>
                        <?php else: ?>
                            <span class="badge badge-ok">Activo</span>
                        <?php endif ?>
                    </td>
                    <td><button type="button" class="btn btn-ghost btn-sm" data-modal="modalUsuario" data-registro="<?= esc(json_encode($registro, JSON_THROW_ON_ERROR), 'attr') ?>" aria-label="Editar a <?= esc($u['nombres'] . ' ' . $u['apellidos'], 'attr') ?>"><i data-lucide="pencil"></i> Editar</button></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<dialog class="modal" id="modalUsuario" aria-labelledby="modalUsuarioTitulo">
    <div class="modal-head">
        <h3 id="modalUsuarioTitulo"><span data-solo="nuevo">Nuevo usuario</span><span data-solo="editar">Editar usuario</span></h3>
        <button type="button" class="modal-close" data-cerrar aria-label="Cerrar"><i data-lucide="x"></i></button>
    </div>
    <form method="post" action="<?= site_url('usuarios/guardar') ?>" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="registro">
        <div class="alert alert-danger aviso" data-error="general" role="alert" hidden></div>

        <div class="form-grid">
            <?php foreach ($campos as [$campo, $etiqueta, $tipo, $maximo, $requerido]): ?>
                <div class="field">
                    <label for="<?= $campo ?>"><?= $etiqueta ?></label>
                    <input type="<?= $tipo ?>" id="<?= $campo ?>" name="<?= $campo ?>" maxlength="<?= $maximo ?>"<?= $requerido ? ' required' : '' ?>>
                    <div class="alert alert-danger" data-error="<?= $campo ?>" role="alert" hidden></div>
                </div>
            <?php endforeach ?>
            <div class="field full">
                <label for="password"><span data-solo="nuevo">Contraseña inicial</span><span data-solo="editar">Nueva contraseña</span></label>
                <input type="password" id="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" data-requerido="nuevo">
                <span class="hint">Mínimo 10 caracteres.<span data-solo="editar"> Déjela vacía para no cambiarla; si la cambia, también se desbloquea la cuenta.</span></span>
                <div class="alert alert-danger" data-error="password" role="alert" hidden></div>
            </div>
        </div>

        <fieldset class="opciones">
            <legend>Roles</legend>
            <?php foreach ($roles as $r): ?>
                <label class="opcion"<?= $r['activo'] ? '' : ' data-inactivo' ?>>
                    <input type="checkbox" name="roles[]" value="<?= esc($r['codigo'], 'attr') ?>">
                    <span><?= esc($r['nombre']) ?><?= $r['activo'] ? '' : ' (inactivo)' ?></span>
                </label>
            <?php endforeach ?>
            <div class="alert alert-danger" data-error="roles" role="alert" hidden></div>
        </fieldset>

        <div class="set-row">
            <div><strong>Usuario activo</strong><p>Si lo desactiva, pierde el acceso de inmediato.</p></div>
            <label class="switch"><input type="checkbox" name="activo" value="1" checked aria-label="Usuario activo"><span class="track"></span></label>
        </div>

        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" data-cerrar>Cancelar</button>
            <button type="submit" class="btn btn-primary"><i data-lucide="check"></i> Guardar</button>
        </div>
    </form>
</dialog>
