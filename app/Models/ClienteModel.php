<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Módulo "Asignación de personal" (ruta /cliente).
 *
 * En CI3 consultaba tbl_clientes y columnas de tbl_persona (direccion, telefono,
 * email, edad) que solo existían en el volcado antiguo db/obras_publicas.sql.
 * La BD real (appidea) no las tiene: el personal se asigna a un proyecto con
 * tbl_proyecto_construccion_trabajador.
 */
class ClienteModel extends Model
{
    protected $table      = 'tbl_proyecto_construccion_trabajador';
    protected $returnType = 'object';

    /**
     * Trabajadores asignados al proyecto, con sus datos personales, área/cargo
     * y correo de su cuenta (si tiene).
     */
    public function selectAll(int $idProyecto): array
    {
        return $this->db->query(
            'SELECT t.id_trabajador,
                    t.cod_trabajador AS codigo,
                    p.nombres,
                    p.apellidos,
                    ac.area,
                    ac.cargo,
                    cu.email,
                    t.estado_trabajador AS estado
             FROM tbl_proyecto_construccion_trabajador AS pct
             INNER JOIN tbl_trabajador AS t ON t.id_trabajador = pct.id_trabajador
             INNER JOIN tbl_persona    AS p ON p.id_persona   = t.id_persona
             LEFT JOIN tbl_area_cargo  AS ac ON ac.id_area_cargo = t.id_area_cargo
             LEFT JOIN (
                 SELECT id_trabajador, MIN(email) AS email
                 FROM tbl_cuenta
                 GROUP BY id_trabajador
             ) AS cu ON cu.id_trabajador = t.id_trabajador
             WHERE pct.id_proyecto_construccion = ?
             ORDER BY t.id_trabajador',
            [$idProyecto]
        )->getResult();
    }

    public function nombreProyecto(int $idProyecto): ?string
    {
        $row = $this->db->query(
            'SELECT nombre_proyecto FROM tbl_proyecto_construccion WHERE id_proyecto_construccion = ?',
            [$idProyecto]
        )->getRow();

        return $row->nombre_proyecto ?? null;
    }
}
