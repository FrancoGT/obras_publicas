<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Catálogo de módulos del sistema. Cada operación es una columna booleana de la tabla.
 */
class ModuloModel extends Model
{
    /** Columna de la operación => etiqueta. Son las acciones de los permisos (modulo.accion). */
    public const OPERACIONES = [
        'ver'       => 'Ver',
        'registrar' => 'Registrar',
        'editar'    => 'Editar',
        'aprobar'   => 'Aprobar',
        'gestionar' => 'Gestionar',
    ];

    protected $table      = 'modulos';
    protected $primaryKey = 'codigo';

    public function listar(): array
    {
        return $this->db->table('modulos')->orderBy('nombre')->get()->getResultArray();
    }

    public function buscar(string $codigo): ?array
    {
        return $this->db->table('modulos')->where('codigo', $codigo)->get()->getRowArray();
    }

    /**
     * Crea ($actual = null) o modifica un módulo y sus operaciones.
     *
     * @param list<string> $operaciones claves de OPERACIONES ya validadas
     */
    public function guardar(string $codigo, ?array $actual, string $nombre, array $operaciones): void
    {
        $datos = ['nombre' => $nombre];
        foreach (array_keys(self::OPERACIONES) as $operacion) {
            $datos[$operacion] = in_array($operacion, $operaciones, true) ? 1 : 0;
        }

        $this->db->transException(true)->transStart();

        if ($actual === null) {
            $this->db->table('modulos')->insert(['codigo' => $codigo] + $datos);
        } else {
            $this->db->table('modulos')->where('codigo', $codigo)->update($datos);
        }

        unset($actual['codigo']);
        (new AuditoriaModel())->registrar(
            $actual === null ? 'CREAR' : 'MODIFICAR',
            'modulos',
            $codigo,
            $actual,
            $datos
        );

        $this->db->transComplete();
    }
}
