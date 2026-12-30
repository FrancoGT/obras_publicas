<section class="card">
    <div class="card-head">
        <div><h3>Permisos</h3><p>Acciones que se pueden otorgar a cada rol</p></div>
        <div class="spacer"></div>
        <button type="button" class="btn btn-primary btn-sm" data-modal="modalPermiso"><i data-lucide="plus"></i> Nuevo permiso</button>
    </div>
    <div class="table-wrap">
        <table aria-label="Permisos">
            <thead><tr><th>Permiso</th><th>Roles que lo tienen</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($listaPermisos as $p): ?>
                <?php
                $registro = [
                    'registro'    => cifrar_registro('permisos', $p['codigo']),
                    'descripcion' => $p['descripcion'],
                ];
                ?>
                <tr>
                    <td><span class="cell-main"><?= esc($p['descripcion']) ?></span><br><span class="cell-sub"><?= esc($p['codigo']) ?></span></td>
                    <td><?= esc($p['roles'] ?? 'Ninguno') ?></td>
                    <td><button type="button" class="btn btn-ghost btn-sm" data-modal="modalPermiso" data-registro="<?= esc(json_encode($registro, JSON_THROW_ON_ERROR), 'attr') ?>" aria-label="Editar <?= esc($p['descripcion'], 'attr') ?>"><i data-lucide="pencil"></i> Editar</button></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<dialog class="modal" id="modalPermiso" aria-labelledby="modalPermisoTitulo">
    <div class="modal-head">
        <h3 id="modalPermisoTitulo"><span data-solo="nuevo">Nuevo permiso</span><span data-solo="editar">Editar permiso</span></h3>
        <button type="button" class="modal-close" data-cerrar aria-label="Cerrar"><i data-lucide="x"></i></button>
    </div>
    <form method="post" action="<?= site_url('permisos/guardar') ?>" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="registro">
        <div class="alert alert-danger aviso" data-error="general" role="alert" hidden></div>

        <div class="field">
            <label for="descripcion">Descripción</label>
            <input id="descripcion" name="descripcion" maxlength="200" required>
            <div class="alert alert-danger" data-error="descripcion" role="alert" hidden></div>
        </div>

        <div data-solo="nuevo">
            <div class="field">
                <label for="codigo">Código</label>
                <input id="codigo" name="codigo" maxlength="60" placeholder="obras.exportar" autocapitalize="none" spellcheck="false" data-requerido="nuevo">
                <span class="hint">Formato modulo.accion. No se puede cambiar después.</span>
                <div class="alert alert-danger" data-error="codigo" role="alert" hidden></div>
            </div>
        </div>

        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" data-cerrar>Cancelar</button>
            <button type="submit" class="btn btn-primary"><i data-lucide="check"></i> Guardar</button>
        </div>
    </form>
</dialog>
