<!-- Modal actualizar tareo -->
<?php
$dias = [
    'lunes'     => 'Lunes',
    'martes'    => 'Martes',
    'miercoles' => 'Miércoles',
    'jueves'    => 'Jueves',
    'viernes'   => 'Viernes',
    'sabado'    => 'Sábado',
];
?>
<div class="modal fade" id="actualizar_tareo" tabindex="-1" aria-labelledby="actualizarTareoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form role="form" onsubmit="return false;">
                <div class="modal-header">
                    <h5 class="modal-title" id="actualizarTareoLabel">Actualizar tareo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="id_trabajador" name="id_trabajador">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label" for="cod_trabajador">Código de trabajador</label>
                            <input class="form-control" readonly type="text" id="cod_trabajador" name="cod_trabajador">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="fullname">Nombres y apellidos</label>
                            <input class="form-control" readonly type="text" id="fullname" name="fullname">
                        </div>
                    </div>
                    <h6 class="text-muted text-uppercase small border-top pt-3 mb-3">Horas trabajadas</h6>
                    <div class="row g-3">
                        <?php foreach ($dias as $clave => $nombre): ?>
                            <div class="col-6 col-md-4">
                                <label class="form-label" for="horas_<?= $clave ?>">
                                    <?= $nombre ?> <small class="text-muted"><?= esc((string) ($$clave ?? '')) ?></small>
                                </label>
                                <input class="form-control" type="text" inputmode="decimal" onkeypress="return isNumberKey(event)"
                                       id="horas_<?= $clave ?>" name="horas_<?= $clave ?>">
                            </div>
                        <?php endforeach ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-white border lift" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary lift" name="actualizar_tareo" id="guardar_tareo" title="Guardar"
                            onclick="validar_actual_tareo()">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    var DIAS_TAREO = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado'];

    function mostrar_error_tareo(xhr, mensajePorDefecto)
    {
        if (xhr.status === 401) return; // obras.js redirige al login
        var r = xhr.responseJSON || {};
        Swal.fire({
            icon: r.status === 'warning' ? 'warning' : 'error',
            title: 'No se pudo completar la operación',
            text: r.message || mensajePorDefecto,
            confirmButtonText: 'Aceptar'
        });
    }

    // Carga en el modal los datos y horas de la semana del trabajador.
    function actualizar_tareo(id)
    {
        var $modal = $('#actualizar_tareo');
        $modal.find('input').val('');
        $('#guardar_tareo').prop('disabled', true);

        $.getJSON("<?= site_url('pagos/tareo') ?>/" + encodeURIComponent(id))
            .done(function (data) {
                $('#id_trabajador').val(data.id_trabajador);
                $('#cod_trabajador').val(data.codigo);
                $('#fullname').val(data.nombre);
                DIAS_TAREO.forEach(function (dia) {
                    $('#horas_' + dia).val(data.horas[dia]);
                });
                $('#guardar_tareo').prop('disabled', false);
            })
            .fail(function (xhr) {
                bootstrap.Modal.getOrCreateInstance($modal[0]).hide();
                mostrar_error_tareo(xhr, 'No se pudieron cargar los datos del trabajador.');
            });
    }

    // Envía las horas editadas y recarga la tabla de pagos.
    function validar_actual_tareo()
    {
        var datos = { id_trabajador: $('#id_trabajador').val() };
        DIAS_TAREO.forEach(function (dia) {
            datos['horas_' + dia] = $.trim($('#horas_' + dia).val());
        });

        var $boton = $('#guardar_tareo').prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: "<?= site_url('pagos/actualizar_control_semanal') ?>",
            data: datos,
            dataType: 'json'
        })
            .done(function () {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('actualizar_tareo')).hide();
                $('#datatable_pagos').DataTable().ajax.reload(null, false);
                Swal.fire({
                    icon: 'success',
                    title: 'Tareo actualizado correctamente.',
                    showConfirmButton: false,
                    timer: 1500
                });
            })
            .fail(function (xhr) {
                mostrar_error_tareo(xhr, 'No se pudo guardar el tareo.');
            })
            .always(function () {
                $boton.prop('disabled', false);
            });
    }
</script>
