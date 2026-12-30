<section class="card">
    <div class="card-head">
        <div><h3>Roles</h3><p>Permisos que recibe cada usuario según su rol</p></div>
        <div class="spacer"></div>
        <button type="button" class="btn btn-primary btn-sm" data-modal="modalRol"><i data-lucide="plus"></i> Nuevo rol</button>
    </div>
    <div class="table-wrap">
        <table aria-label="Roles">
            <thead><tr><th>Rol</th><th>Permisos</th><th>Usuarios</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($listaRoles as $r): ?>
                <?php
                $delRol   = json_decode($r['permisos_codigos'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
                $registro = [
                    'registro'   => cifrar_registro('roles', $r['codigo']),
                    'nombre'     => $r['nombre'],
                    'activo'     => (bool) $r['activo'],
                    'permisos[]' => $delRol,
                    // Administrador conserva todos los permisos y no se desactiva
                    'fijos'      => $r['codigo'] === \App\Models\RolModel::ADMINISTRADOR ? ['activo', ...array_keys($permisos)] : [],
                ];
                ?>
                <tr>
                    <td><span class="cell-main"><?= esc($r['nombre']) ?></span></td>
                    <td><?= count($delRol) ?></td>
                    <td><?= (int) $r['usuarios'] ?></td>
                    <td><span class="badge <?= $r['activo'] ? 'badge-ok' : 'badge-neutral' ?>"><?= $r['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                    <td><button type="button" class="btn btn-ghost btn-sm" data-modal="modalRol" data-registro="<?= esc(json_encode($registro, JSON_THROW_ON_ERROR), 'attr') ?>" aria-label="Editar <?= esc($r['nombre'], 'attr') ?>"><i data-lucide="pencil"></i> Editar</button></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<dialog class="modal" id="modalRol" aria-labelledby="modalRolTitulo">
    <div class="modal-head">
        <h3 id="modalRolTitulo"><span data-solo="nuevo">Nuevo rol</span><span data-solo="editar">Editar rol</span></h3>
        <button type="button" class="modal-close" data-cerrar aria-label="Cerrar"><i data-lucide="x"></i></button>
    </div>
    <form method="post" action="<?= site_url('roles/guardar') ?>" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="registro">
        <div class="alert alert-danger aviso" data-error="general" role="alert" hidden></div>

        <div class="field">
            <label for="nombre">Nombre del rol</label>
            <input id="nombre" name="nombre" maxlength="100" required>
            <div class="alert alert-danger" data-error="nombre" role="alert" hidden></div>
        </div>

        <fieldset class="opciones">
            <legend>Permisos</legend>
            <?php foreach ($permisos as $codigo => $descripcion): ?>
                <label class="opcion">
                    <input type="checkbox" name="permisos[]" value="<?= esc($codigo, 'attr') ?>">
                    <span><?= esc($descripcion) ?></span>
                </label>
            <?php endforeach ?>
        </fieldset>

        <div class="set-row">
            <div><strong>Rol activo</strong><p>Un rol inactivo no se puede asignar a más usuarios ni otorga permisos.</p></div>
            <label class="switch"><input type="checkbox" name="activo" value="1" checked aria-label="Rol activo"><span class="track"></span></label>
        </div>

        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" data-cerrar>Cancelar</button>
            <button type="submit" class="btn btn-primary"><i data-lucide="check"></i> Guardar</button>
        </div>
    </form>
</dialog>
