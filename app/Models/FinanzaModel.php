<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTime;
use DateTimeZone;

/**
 * Cálculos de pagos, horas y presupuestos (antes models/Finanza_model.php).
 * Todas las consultas usan parámetros enlazados (bindings) en lugar de
 * interpolar variables en el SQL.
 */
class FinanzaModel extends Model
{
    protected $table      = 'tbl_proyecto_construccion_trabajador';
    protected $returnType = 'object';

    public function fecha_actual(): string
    {
        $date = new DateTime('now', new DateTimeZone('America/Lima'));

        return $date->format('Y-m-d');
    }

    public function dia_siguiente(string $fechaActual): string
    {
        return date('Y-m-d', strtotime($fechaActual . ' + 1 days'));
    }

    public function anteponer_cero($valor): string
    {
        return str_pad((string) $valor, 2, '0', STR_PAD_LEFT);
    }

    public function formato_d_m_a(string $date): string
    {
        return date('d/m/Y', strtotime($date));
    }

    public function is_decimal($val): bool
    {
        return is_numeric($val) && floor((float) $val) != $val;
    }

    public function formato_numerico($var): string
    {
        $var = (float) $var;

        return $this->is_decimal($var)
            ? number_format($var, 2, '.', '')
            : number_format($var, 0, '.', '');
    }

    public function soles_a_dolares($soles): string
    {
        $ventaDolar = config('Obras')->ventaDolar;

        return $this->formato_numerico((float) $this->formato_numerico($soles) / (float) $this->formato_numerico($ventaDolar));
    }

    public function dolares_a_ethereum($dolares): float
    {
        return (float) $dolares * config('Obras')->ventaEthereum;
    }

    public function multiplicar($num1, $num2): string
    {
        return $this->formato_numerico((float) $this->formato_numerico($num1) * (float) $this->formato_numerico($num2));
    }

    /**
     * Devuelve una columna de la primera/última fila de una consulta, o $default.
     */
    private function valor(string $sql, array $binds, string $columna, $default = '')
    {
        $valor = $default;

        foreach ($this->db->query($sql, $binds)->getResult() as $row) {
            $valor = $row->{$columna};
        }

        return $valor;
    }

    public function get_codigo_trabajador($idTrabajador)
    {
        return $this->valor('SELECT cod_trabajador FROM tbl_trabajador WHERE id_trabajador = ?', [$idTrabajador], 'cod_trabajador');
    }

    public function get_nombre_material($idMaterial)
    {
        return $this->valor('SELECT nombre_material FROM tbl_material WHERE id_material = ?', [$idMaterial], 'nombre_material');
    }

    public function get_nombres_apellidos_trabajador($idTrabajador): string
    {
        $fullName = '';
        $query    = $this->db->query(
            'SELECT p.nombres, p.apellidos FROM tbl_trabajador AS t
             LEFT JOIN tbl_persona AS p ON t.id_persona = p.id_persona
             WHERE t.id_trabajador = ?',
            [$idTrabajador]
        );

        foreach ($query->getResult() as $row) {
            $fullName = $row->nombres . ' ' . $row->apellidos;
        }

        return $fullName;
    }

    private function sqlMaterialObraCosto(string $select, bool $soloActivos): string
    {
        return "SELECT {$select} FROM tbl_material_obra_costo AS moc
                LEFT JOIN tbl_costo AS c ON moc.id_costo = c.id_costo
                LEFT JOIN tbl_material AS m ON moc.id_material = m.id_material
                LEFT JOIN tbl_costo_adicional AS ca ON moc.id_costo_adicional = ca.id_costo_adicional
                WHERE moc.id_obra = ? AND moc.id_material = ?"
            . ($soloActivos ? ' AND moc.estado_material_obra_costo = 1' : '');
    }

    public function gasto_total($idObra, $idMaterial): string
    {
        $sumatoria = 0;
        $query     = $this->db->query($this->sqlMaterialObraCosto('c.precio_unitario, ca.precio, c.cantidad', true), [$idObra, $idMaterial]);

        foreach ($query->getResult() as $row) {
            $sumatoria += (float) $this->multiplicar($row->precio_unitario, $row->cantidad) + (float) $this->formato_numerico($row->precio);
        }

        return $this->formato_numerico(round($sumatoria));
    }

    public function cantidad_total($idObra, $idMaterial): string
    {
        $sumatoria = 0;
        $query     = $this->db->query($this->sqlMaterialObraCosto('c.cantidad', false), [$idObra, $idMaterial]);

        foreach ($query->getResult() as $row) {
            $sumatoria += (float) $this->formato_numerico($row->cantidad);
        }

        return $this->formato_numerico(round($sumatoria, 0));
    }

    public function subtotal($pu, $c, $p): string
    {
        $total = (float) $this->multiplicar($pu, $c) + (float) $this->formato_numerico($p);

        // Equivalente a bcdiv($total, '1', 1): trunca a 1 decimal.
        return number_format(floor($total * 10) / 10, 1, '.', '');
    }

    public function get_gasto($idObra, $idMaterial): float
    {
        $gasto = 0;
        $query = $this->db->query(
            $this->sqlMaterialObraCosto('m.nombre_material, c.precio_unitario, c.cantidad, ca.precio, moc.fecha_costo', true),
            [$idObra, $idMaterial]
        );

        foreach ($query->getResult() as $row) {
            $gasto += (float) $this->subtotal($row->precio_unitario, $row->cantidad, $row->precio);
        }

        return $gasto;
    }

    public function calcular_gasto_total($idObra): float
    {
        $gastoTotal = 0;
        $query      = $this->db->query(
            'SELECT DISTINCT moc.id_material FROM tbl_material_obra_costo AS moc
             LEFT JOIN tbl_obra AS o ON moc.id_obra = o.id_obra
             LEFT JOIN tbl_material AS m ON moc.id_material = m.id_material
             WHERE moc.id_obra = ? AND m.estado_material = 1 AND moc.estado_material_obra_costo = 1',
            [$idObra]
        );

        foreach ($query->getResult() as $row) {
            $gastoTotal += $this->get_gasto($idObra, $row->id_material);
        }

        return $gastoTotal;
    }

    /**
     * Lista de presupuestos del proyecto en sesión ('current_id').
     * En CI3 hacía echo json_encode(); ahora devuelve el array.
     */
    public function listar_presupuestos(): array
    {
        $idProyecto = session('current_id');
        $tiposObra  = ['1' => 'Casco gris', '2' => 'Acabados', '3' => 'Casco Rojo'];
        $estados    = ['0' => 'Inactivo', '1' => 'Activo'];

        $query = $this->db->query(
            'SELECT pc.id_proyecto_construccion, pc.nombre_proyecto, o.tipo, m.nombre_material, c.precio_unitario,
                    c.cantidad, ca.precio, moc.fecha_costo, moc.estado_material_obra_costo
             FROM tbl_material_obra_costo AS moc
             LEFT JOIN tbl_obra AS o ON moc.id_obra = o.id_obra
             LEFT JOIN tbl_detalle_proyecto_obra AS dpo ON o.id_obra = dpo.id_obra
             LEFT JOIN tbl_proyecto_construccion AS pc ON dpo.id_proyecto_construccion = pc.id_proyecto_construccion
             LEFT JOIN tbl_costo AS c ON moc.id_costo = c.id_costo
             LEFT JOIN tbl_material AS m ON moc.id_material = m.id_material
             LEFT JOIN tbl_costo_adicional AS ca ON moc.id_costo_adicional = ca.id_costo_adicional
             WHERE pc.id_proyecto_construccion = ?',
            [$idProyecto]
        );

        $inversionTotal = strval($this->get_inversion_total($idProyecto));
        $response       = [];

        foreach ($query->getResult() as $row) {
            $response[] = [
                'nombre_proyecto_construccion' => $row->nombre_proyecto,
                'nombre_material'              => $row->nombre_material,
                'tipo_obra'                    => $tiposObra[(string) $row->tipo] ?? '',
                'precio_unitario'              => $this->formato_numerico($row->precio_unitario),
                'cantidad'                     => $this->formato_numerico($row->cantidad),
                'costo_adicional'              => $this->formato_numerico($row->precio),
                'subtotal'                     => $this->subtotal($row->precio_unitario, $row->cantidad, $row->precio),
                'fecha_costo'                  => $this->formato_d_m_a($row->fecha_costo),
                'fecha_normal'                 => $row->fecha_costo,
                'inversion_total'              => $inversionTotal,
                'estado_material_obra_costo'   => $estados[(string) $row->estado_material_obra_costo] ?? '',
            ];
        }

        return $response;
    }

    public function get_id_control_horas_trabajador($idTrabajador, $fecha, $idProyecto)
    {
        return $this->valor(
            'SELECT cht.id_control_horas_trabajador FROM tbl_control_horas AS ch
             LEFT JOIN tbl_control_horas_trabajador AS cht ON ch.id_control_horas = cht.id_control_horas
             WHERE cht.id_trabajador = ? AND ch.fecha_control_horas = ? AND cht.id_proyecto_construccion = ?',
            [$idTrabajador, $fecha, $idProyecto],
            'id_control_horas_trabajador'
        );
    }

    public function get_id_control_horas($idTrabajador, $fecha, $idProyecto)
    {
        if ($idTrabajador === '' || $fecha === '' || $idProyecto === '') {
            return '';
        }

        return $this->valor(
            'SELECT ch.id_control_horas FROM tbl_control_horas AS ch
             LEFT JOIN tbl_control_horas_trabajador AS cht ON ch.id_control_horas = cht.id_control_horas
             WHERE cht.id_trabajador = ? AND ch.fecha_control_horas = ? AND cht.id_proyecto_construccion = ?',
            [$idTrabajador, $fecha, $idProyecto],
            'id_control_horas'
        );
    }

    public function get_sueldo_semanal_trabajador($idTrabajador, $idProyecto)
    {
        return $this->valor(
            'SELECT sm.monto_sueldo_semanal FROM tbl_sueldo_semanal AS sm
             LEFT JOIN tbl_trabajador AS t ON sm.id_trabajador = t.id_trabajador
             WHERE sm.id_proyecto_construccion = ? AND t.id_trabajador = ?',
            [$idProyecto, $idTrabajador],
            'monto_sueldo_semanal',
            0
        );
    }

    public function get_total_adelanto_semanal($idProyecto): float
    {
        $total = 0;
        $query = $this->db->query(
            'SELECT tas.monto_adelanto_semanal FROM tbl_adelanto_semanal AS tas
             LEFT JOIN tbl_detalle_adelanto_semanal AS das ON tas.id_adelanto_semanal = das.id_adelanto_semanal
             LEFT JOIN tbl_proyecto_construccion AS pc ON das.id_proyecto_construccion = pc.id_proyecto_construccion
             WHERE pc.id_proyecto_construccion = ?',
            [$idProyecto]
        );

        foreach ($query->getResult() as $row) {
            $total += (float) $row->monto_adelanto_semanal;
        }

        return $total;
    }

    private function get_id_obra_por_tipo($idProyecto, int $tipo)
    {
        return $this->valor(
            'SELECT dpo.id_obra FROM tbl_detalle_proyecto_obra AS dpo
             LEFT JOIN tbl_obra AS o ON dpo.id_obra = o.id_obra
             WHERE dpo.id_proyecto_construccion = ? AND o.tipo = ?',
            [$idProyecto, $tipo],
            'id_obra',
            0
        );
    }

    public function get_id_casco_gris($idProyecto)
    {
        return $this->get_id_obra_por_tipo($idProyecto, 1);
    }

    public function get_id_acabados($idProyecto)
    {
        return $this->get_id_obra_por_tipo($idProyecto, 2);
    }

    public function get_inversion_total($idProyecto): float
    {
        return $this->calcular_gasto_total($this->get_id_casco_gris($idProyecto))
            + $this->calcular_gasto_total($this->get_id_acabados($idProyecto))
            + $this->get_total_adelanto_semanal($idProyecto);
    }

    /**
     * En CI3 imprimía la tabla directamente; ahora devuelve el HTML.
     */
    public function mostrar_sueldos_semanales($idProyecto): string
    {
        $query = $this->db->query(
            'SELECT p.nombres, p.apellidos, sm.monto_sueldo_semanal FROM tbl_sueldo_semanal AS sm
             LEFT JOIN tbl_trabajador AS t ON sm.id_trabajador = t.id_trabajador
             LEFT JOIN tbl_persona AS p ON t.id_persona = p.id_persona
             WHERE sm.id_proyecto_construccion = ?',
            [$idProyecto]
        );

        $html = "<table class='table table-bordered table-hover'><tr><th>TRABAJADOR</th><th>SUELDO SEMANAL</th></tr>";

        foreach ($query->getResult() as $row) {
            $html .= '<tr><td>' . esc($row->nombres . ' ' . $row->apellidos) . '</td><td>' . esc($row->monto_sueldo_semanal) . '</td></tr>';
        }

        return $html . '</table>';
    }

    public function get_horas_dia_trabajador($idTrabajador, $dia)
    {
        return $this->valor(
            'SELECT cht.horas FROM tbl_control_horas AS ch
             LEFT JOIN tbl_control_horas_trabajador AS cht ON ch.id_control_horas = cht.id_control_horas
             LEFT JOIN tbl_trabajador AS t ON cht.id_trabajador = t.id_trabajador
             WHERE t.id_trabajador = ? AND ch.fecha_control_horas = ?',
            [$idTrabajador, $dia],
            'horas',
            0
        );
    }

    public function sumar_horas_semanales($inicio, $fin, $idTrabajador): string
    {
        $horasSemanales = 0;
        $query          = $this->db->query(
            'SELECT cht.horas FROM tbl_control_horas AS ch
             LEFT JOIN tbl_control_horas_trabajador AS cht ON ch.id_control_horas = cht.id_control_horas
             LEFT JOIN tbl_trabajador AS t ON cht.id_trabajador = t.id_trabajador
             WHERE t.id_trabajador = ? AND ch.fecha_control_horas BETWEEN ? AND ?',
            [$idTrabajador, $inicio, $fin]
        );

        foreach ($query->getResult() as $row) {
            $horasSemanales += (float) $this->formato_numerico($row->horas);
        }

        return $this->formato_numerico($horasSemanales);
    }

    public function get_sueldo_a_cobrar($inicio, $fin, $idTrabajador, $idProyecto): string
    {
        $totalHoras   = (float) $this->sumar_horas_semanales($inicio, $fin, $idTrabajador);
        $sueldoSemana = (float) $this->formato_numerico($this->get_sueldo_semanal_trabajador($idTrabajador, $idProyecto));

        return $this->formato_numerico($totalHoras * ($sueldoSemana / 48));
    }

    public function get_nombre_dia(string $fecha): string
    {
        $dias = ['Domingo', 'Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes', 'Sabado'];

        return $dias[(int) date('w', strtotime($fecha))];
    }

    /**
     * Primer lunes registrado en el control de horas del proyecto.
     */
    public function get_lunes($idProyecto): string
    {
        $query = $this->db->query(
            'SELECT DISTINCT ch.fecha_control_horas FROM tbl_control_horas AS ch
             LEFT JOIN tbl_control_horas_trabajador AS cht ON ch.id_control_horas = cht.id_control_horas
             LEFT JOIN tbl_trabajador AS t ON cht.id_trabajador = t.id_trabajador
             LEFT JOIN tbl_proyecto_construccion_trabajador AS pct ON pct.id_trabajador = t.id_trabajador
             LEFT JOIN tbl_proyecto_construccion AS pc ON pct.id_proyecto_construccion = pc.id_proyecto_construccion
             WHERE pc.id_proyecto_construccion = ?',
            [$idProyecto]
        );

        foreach ($query->getResult() as $row) {
            if ($this->get_nombre_dia($row->fecha_control_horas) === 'Lunes') {
                return $row->fecha_control_horas;
            }
        }

        return '';
    }

    public function get_email($idTrabajador)
    {
        return $this->valor('SELECT email FROM tbl_cuenta WHERE id_trabajador = ?', [$idTrabajador], 'email');
    }

    public function get_cod_metamask($idTrabajador)
    {
        return $this->valor('SELECT cod_metamask FROM tbl_cuenta WHERE id_trabajador = ?', [$idTrabajador], 'cod_metamask');
    }

    public function pago_pendiente($idProyecto, $idTrabajador): int
    {
        return $this->db->query(
            'SELECT * FROM tbl_trabajador AS t
             LEFT JOIN tbl_detalle_deposito AS dd ON t.id_trabajador = dd.id_trabajador
             LEFT JOIN tbl_proyecto_construccion AS pc ON dd.id_proyecto_construccion = pc.id_proyecto_construccion
             WHERE dd.id_proyecto_construccion = ? AND dd.id_trabajador = ?',
            [$idProyecto, $idTrabajador]
        )->getNumRows();
    }

    private function query_pagos()
    {
        return $this->db->query(
            'SELECT * FROM tbl_proyecto_construccion_trabajador WHERE id_proyecto_construccion = ?',
            [config('Obras')->idProyectoConstruccion]
        );
    }

    public function listar_pagos(): array
    {
        return $this->query_pagos()->getResult();
    }

    public function count_filtered(): int
    {
        return $this->query_pagos()->getNumRows();
    }

    public function count_all(): int
    {
        return $this->query_pagos()->getNumRows();
    }

    /**
     * Datos de la tabla de pagos para una semana, con 3 consultas en total
     * (en lugar de ~12 consultas por trabajador). Mantiene la misma lógica
     * que get_horas_dia_trabajador / get_sueldo_a_cobrar.
     *
     * @param array<string, string> $dias ['lunes' => 'Y-m-d', ..., 'sabado' => 'Y-m-d']
     */
    public function resumen_pagos_semana(int $idProyecto, array $dias): array
    {
        $trabajadores = $this->db->query(
            'SELECT pct.id_trabajador, t.cod_trabajador, p.nombres, p.apellidos
             FROM tbl_proyecto_construccion_trabajador AS pct
             LEFT JOIN tbl_trabajador AS t ON pct.id_trabajador = t.id_trabajador
             LEFT JOIN tbl_persona AS p ON t.id_persona = p.id_persona
             WHERE pct.id_proyecto_construccion = ?',
            [$idProyecto]
        )->getResult();

        $sueldos = [];
        foreach ($this->db->query(
            'SELECT id_trabajador, monto_sueldo_semanal FROM tbl_sueldo_semanal WHERE id_proyecto_construccion = ?',
            [$idProyecto]
        )->getResult() as $row) {
            $sueldos[$row->id_trabajador] = $row->monto_sueldo_semanal;
        }

        $horasDia    = [];
        $horasSemana = [];
        foreach ($this->db->query(
            'SELECT cht.id_trabajador, ch.fecha_control_horas, cht.horas FROM tbl_control_horas AS ch
             INNER JOIN tbl_control_horas_trabajador AS cht ON ch.id_control_horas = cht.id_control_horas
             WHERE ch.fecha_control_horas BETWEEN ? AND ?',
            [$dias['lunes'], $dias['sabado']]
        )->getResult() as $row) {
            $horasDia[$row->id_trabajador][$row->fecha_control_horas] = $row->horas;
            $horasSemana[$row->id_trabajador] = ($horasSemana[$row->id_trabajador] ?? 0) + (float) $this->formato_numerico($row->horas);
        }

        $resultado = [];
        foreach ($trabajadores as $t) {
            $id     = $t->id_trabajador;
            $sueldo = $sueldos[$id] ?? 0;
            $horas  = [];

            foreach ($dias as $nombre => $fecha) {
                $horas[$nombre] = $horasDia[$id][$fecha] ?? 0;
            }

            $totalHoras = (float) $this->formato_numerico($horasSemana[$id] ?? 0);

            $resultado[] = [
                'id_trabajador'  => $id,
                'codigo'         => $t->cod_trabajador ?? '',
                'nombre'         => $t->nombres === null ? '' : $t->nombres . ' ' . $t->apellidos,
                'sueldo_semanal' => $sueldo,
                'horas'          => $horas,
                'pago_soles'     => $this->formato_numerico($totalHoras * ((float) $this->formato_numerico($sueldo) / 48)),
            ];
        }

        return $resultado;
    }

    public function guardar_deposito(array $data): int
    {
        $this->db->table('tbl_deposito')->insert([
            'medio_pago' => $data['medio_pago'],
            'amount'     => $data['sueldo_cobrar'],
            'divisa'     => $data['divisa'],
        ]);

        return (int) $this->db->insertID();
    }

    public function guardar_pago(array $data): void
    {
        $idDeposito = $this->guardar_deposito($data);

        $this->db->table('tbl_detalle_deposito')->insert([
            'id_deposito'              => $idDeposito,
            'id_trabajador'            => $data['id_trabajador'],
            'id_proyecto_construccion' => $data['id_proyecto_construccion'],
            'estado_deposito'          => '1',
        ]);
    }

    /**
     * Datos del trabajador si está asignado al proyecto (o null).
     */
    public function trabajador_en_proyecto(int $idTrabajador, int $idProyecto): ?object
    {
        return $this->db->query(
            'SELECT t.id_trabajador, t.cod_trabajador, p.nombres, p.apellidos
             FROM tbl_proyecto_construccion_trabajador AS pct
             INNER JOIN tbl_trabajador AS t ON pct.id_trabajador = t.id_trabajador
             LEFT JOIN tbl_persona AS p ON t.id_persona = p.id_persona
             WHERE pct.id_proyecto_construccion = ? AND pct.id_trabajador = ?
             LIMIT 1',
            [$idProyecto, $idTrabajador]
        )->getRow();
    }

    /**
     * Horas registradas por día para un trabajador en el proyecto.
     *
     * @param array<string, string> $dias ['lunes' => 'Y-m-d', ...]
     *
     * @return array<string, string> ['lunes' => '8', ...] (0 si no hay registro)
     */
    public function tareo_semana(int $idTrabajador, int $idProyecto, array $dias): array
    {
        $porFecha = [];
        foreach ($this->db->query(
            'SELECT ch.fecha_control_horas, cht.horas FROM tbl_control_horas AS ch
             INNER JOIN tbl_control_horas_trabajador AS cht ON ch.id_control_horas = cht.id_control_horas
             WHERE cht.id_trabajador = ? AND cht.id_proyecto_construccion = ?
               AND ch.fecha_control_horas BETWEEN ? AND ?',
            [$idTrabajador, $idProyecto, $dias['lunes'], $dias['sabado']]
        )->getResult() as $row) {
            $porFecha[$row->fecha_control_horas] = $row->horas;
        }

        $resultado = [];
        foreach ($dias as $nombre => $fecha) {
            $resultado[$nombre] = $this->formato_numerico($porFecha[$fecha] ?? 0);
        }

        return $resultado;
    }

    /**
     * Guarda las horas de la semana de un trabajador. Si no existe el registro
     * de un día (en tbl_control_horas o tbl_control_horas_trabajador) lo crea.
     *
     * @param array<string, float> $horasPorFecha ['Y-m-d' => horas, ...]
     */
    public function guardar_tareo_semana(int $idTrabajador, int $idProyecto, array $horasPorFecha): bool
    {
        $this->db->transStart();

        foreach ($horasPorFecha as $fecha => $horas) {
            $idControlHoras = $this->valor(
                'SELECT id_control_horas FROM tbl_control_horas WHERE fecha_control_horas = ? ORDER BY id_control_horas LIMIT 1',
                [$fecha],
                'id_control_horas'
            );

            if ($idControlHoras === '') {
                $this->db->table('tbl_control_horas')->insert(['fecha_control_horas' => $fecha]);
                $idControlHoras = $this->db->insertID();
            }

            $idCht = $this->get_id_control_horas_trabajador($idTrabajador, $fecha, $idProyecto);

            if ($idCht === '') {
                $this->db->table('tbl_control_horas_trabajador')->insert([
                    'id_trabajador'            => $idTrabajador,
                    'id_control_horas'         => $idControlHoras,
                    'id_proyecto_construccion' => $idProyecto,
                    'horas'                    => $horas,
                ]);
            } else {
                $this->db->table('tbl_control_horas_trabajador')
                    ->where('id_control_horas_trabajador', $idCht)
                    ->update(['horas' => $horas]);
            }
        }

        $this->db->transComplete();

        return $this->db->transStatus();
    }
}
