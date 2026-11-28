<div class="card">
    <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 bg-transparent border-bottom-0">
        <h6 class="card-title mb-0">
            Personal asignado
            <?php if (! empty($nombreProyecto)): ?>
                <small class="text-muted">· <?= esc($nombreProyecto) ?></small>
            <?php endif ?>
        </h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="datatable_clientes" class="table table-hover align-middle mb-0 w-100">
                <thead>
                    <tr>
                        <th scope="col">Código</th>
                        <th scope="col">Nombres</th>
                        <th scope="col">Apellidos</th>
                        <th scope="col">Área</th>
                        <th scope="col">Cargo</th>
                        <th scope="col">Email</th>
                        <th scope="col">Estado</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
<script>
    (function () {
        // Escapa HTML: los datos vienen de la BD y DataTables los inserta como HTML.
        var texto = $.fn.dataTable.render.text();

        $('#datatable_clientes').DataTable({
            paging: true,
            lengthChange: false,
            searching: true,
            ordering: true,
            info: true,
            autoWidth: false,
            language: {
                oPaginate: { sFirst: "Primero", sLast: "Último", sNext: "Siguiente", sPrevious: "Anterior" },
                oAria: {
                    sSortAscending: ": Activar para ordenar la columna de manera ascendente",
                    sSortDescending: ": Activar para ordenar la columna de manera descendente",
                },
                search: "Buscar",
                info: "Mostrando página _PAGE_ de _PAGES_",
                infoEmpty: "No se encuentran registros",
                infoFiltered: "(filtrado de _MAX_ registros)",
                emptyTable: "No hay personal asignado a este proyecto",
                zeroRecords: "No se encontraron coincidencias",
                loadingRecords: "Cargando...",
                lengthMenu: "Mostrando _MENU_ registros por página",
            },
            ajax: {
                url: "<?= site_url('cliente/get_clientes') ?>",
                dataSrc: "",
                error: function () {
                    $('#datatable_clientes tbody').html(
                        '<tr><td colspan="7" class="text-center text-danger">No se pudo cargar el personal asignado.</td></tr>'
                    );
                }
            },
            columns: [
                { data: "codigo", defaultContent: "", render: texto },
                { data: "nombres", defaultContent: "", render: texto },
                { data: "apellidos", defaultContent: "", render: texto },
                { data: "area", defaultContent: "", render: texto },
                { data: "cargo", defaultContent: "", render: texto },
                { data: "email", defaultContent: "", render: texto },
                {
                    data: "estado",
                    render: function (estado, type) {
                        var activo = String(estado) === "1";
                        if (type !== "display") {
                            return activo ? "Activo" : "Inactivo";
                        }
                        return activo
                            ? '<span class="badge bg-success">Activo</span>'
                            : '<span class="badge bg-secondary">Inactivo</span>';
                    }
                }
            ]
        });
    })();
</script>
