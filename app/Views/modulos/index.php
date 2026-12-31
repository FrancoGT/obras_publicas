<section class="card">
    <div class="card-head">
        <div><h3>Módulos</h3><p>Partes del sistema y operaciones que admite cada una</p></div>
        <div class="spacer"></div>
        <button type="button" class="btn btn-primary btn-sm" data-modal="modalModulo"><i data-lucide="plus"></i> Nuevo módulo</button>
    </div>
    <div class="table-wrap">
        <table aria-label="Módulos">
            <thead><tr><th>Módulo</th><th>Operaciones</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($listaModulos as $m): ?>
                <?php
                $delModulo = array_filter($operaciones, static fn (string $op): bool => (bool) $m[$op], ARRAY_FILTER_USE_KEY);
                $registro  = [
                    'registro'      => cifrar_registro('modulos', $m['codigo']),
                    'nombre'        => $m['nombre'],
                    'operaciones[]' => array_keys($delModulo),
                ];
                ?>
                <tr>
                    <td><span class="cell-main"><?= esc($m['nombre']) ?></span><br><span class="cell-sub"><?= esc($m['codigo']) ?></span></td>
                    <td><?= esc(implode(', ', $delModulo) ?: 'Ninguna') ?></td>
                    <td><button type="button" class="btn btn-ghost btn-sm" data-modal="modalModulo" data-registro="<?= esc(json_encode($registro, JSON_THROW_ON_ERROR), 'attr') ?>" aria-label="Editar <?= esc($m['nombre'], 'attr') ?>"><i data-lucide="pencil"></i> Editar</button></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<dialog class="modal" id="modalModulo" aria-labelledby="modalModuloTitulo">
    <div class="modal-head">
        <h3 id="modalModuloTitulo"><span data-solo="nuevo">Nuevo módulo</span><span data-solo="editar">Editar módulo</span></h3>
        <button type="button" class="modal-close" data-cerrar aria-label="Cerrar"><i data-lucide="x"></i></button>
    </div>
    <form method="post" action="<?= site_url('modulos/guardar') ?>" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="registro">
        <div class="alert alert-danger aviso" data-error="general" role="alert" hidden></div>

        <div class="field">
            <label for="nombre">Nombre del módulo</label>
            <input id="nombre" name="nombre" maxlength="100" required>
            <div class="alert alert-danger" data-error="nombre" role="alert" hidden></div>
        </div>

        <div data-solo="nuevo">
            <div class="field">
                <label for="codigo">Código</label>
                <input id="codigo" name="codigo" maxlength="40" placeholder="obras" autocapitalize="none" spellcheck="false" data-requerido="nuevo">
                <span class="hint">Es el prefijo de sus permisos (modulo.accion). No se puede cambiar después.</span>
                <div class="alert alert-danger" data-error="codigo" role="alert" hidden></div>
            </div>
        </div>

        <fieldset class="opciones">
            <legend>Operaciones</legend>
            <?php foreach ($operaciones as $operacion => $etiqueta): ?>
                <label class="opcion">
                    <input type="checkbox" name="operaciones[]" value="<?= esc($operacion, 'attr') ?>">
                    <span><?= esc($etiqueta) ?></span>
                </label>
            <?php endforeach ?>
            <div class="alert alert-danger" data-error="operaciones" role="alert" hidden></div>
        </fieldset>

        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" data-cerrar>Cancelar</button>
            <button type="submit" class="btn btn-primary"><i data-lucide="check"></i> Guardar</button>
        </div>
    </form>
</dialog>
