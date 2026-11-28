<div class="card">
    <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 bg-transparent border-bottom-0">
        <h6 class="card-title mb-0">Tareo semanal</h6>
        <span class="badge bg-light text-dark border">
            <i class="fa fa-calendar me-1"></i>Del lunes <?= esc($lunes ?? '') ?> al sábado <?= esc($sabado ?? '') ?>
        </span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="datatable_pagos" class="table table-hover align-middle mb-0 w-100">
                <thead>
                    <tr>
                        <th scope="col">Código</th>
                        <th scope="col">Trabajador</th>
                        <th scope="col">Salario</th>
                        <th scope="col">T/C</th>
                        <th scope="col">Lun</th>
                        <th scope="col">Mar</th>
                        <th scope="col">Miér</th>
                        <th scope="col">Jue</th>
                        <th scope="col">Vie</th>
                        <th scope="col">Sáb</th>
                        <th scope="col">Pago total</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
<script>
    var save_method;
    $('#datatable_pagos').DataTable({
        ajax: {
            url: "<?= site_url('pagos/ajax_list') ?>"
        },
        language: {
            oPaginate: { sFirst: "Primero", sLast: "Último", sNext: "Siguiente", sPrevious: "Anterior" },
            oAria: {
                sSortAscending: ": Activar para ordenar la columna de manera ascendente",
                sSortDescending: ": Activar para ordenar la columna de manera descendente",
            },
            search: "Buscar",
            info: "Mostrando página _PAGE_ de _PAGES_",
            infoEmpty: "No se encuentran registros",
            emptyTable: "No hay datos disponibles",
            lengthMenu: "Mostrando _MENU_ registros por página",
        },
    });
</script>
