<?php

namespace App\Controllers;

use App\Models\FinanzaModel;
use CodeIgniter\HTTP\ResponseInterface;

class Pagos extends BaseController
{
    private FinanzaModel $pago;
    private int $idProyecto;

    public function __construct()
    {
        $this->pago       = new FinanzaModel();
        $this->idProyecto = config('Obras')->idProyectoConstruccion;
    }

    /**
     * Fechas de lunes a sábado de la semana registrada.
     */
    private function semana(): array
    {
        $dias = ['lunes' => $this->pago->get_lunes($this->idProyecto)];
        $prev = $dias['lunes'];

        foreach (['martes', 'miercoles', 'jueves', 'viernes', 'sabado'] as $dia) {
            $prev = $dias[$dia] = $this->pago->dia_siguiente($prev);
        }

        return $dias;
    }

    public function index(): string
    {
        $dias = $this->semana();

        return view('template/header')
            . view('pago/pagos', $dias)
            . view('template/footer', ['modal' => view('pago/modal', $dias)]);
    }

    public function ajaxList(): ResponseInterface
    {
        $centrar = static fn ($v): string => "<div align='center'>" . esc((string) $v) . '</div>';
        $data    = [];

        foreach ($this->pago->resumen_pagos_semana($this->idProyecto, $this->semana()) as $row) {
            $idJs = esc((string) $row['id_trabajador'], 'js');

            $fila = [
                $centrar($row['codigo']),
                $centrar($row['nombre']),
                $centrar($row['sueldo_semanal']),
                $centrar(48),
            ];

            foreach ($row['horas'] as $horas) {
                $fila[] = $centrar($horas);
            }

            $fila[] = $centrar('S/. ' . $row['pago_soles']);
            $fila[] = '<div align="center"> <a class="btn btn-sm btn-outline-primary" href="javascript:void(0)" title="Actualizar Tareo" data-bs-toggle="modal" data-bs-target="#actualizar_tareo" onclick="actualizar_tareo(\'' . $idJs . '\')"><i class="fa fa-pencil-square"></i></a>
            <a class="btn btn-sm btn-outline-success" href="javascript:void(0)" title="Realizar Pago" onclick="realiza_pago(\'' . $idJs . '\')"><i class="fa fa-pencil-square-o fa-flip-horizontal"></i></a></div>';

            $data[] = $fila;
        }

        return $this->response->setJSON([
            'recordsTotal'    => $this->pago->count_all(),
            'recordsFiltered' => $this->pago->count_filtered(),
            'data'            => $data,
        ]);
    }

    /**
     * Datos para el modal "Actualizar tareo": trabajador y horas de cada día.
     */
    public function tareo(int $idTrabajador): ResponseInterface
    {
        $trabajador = $this->pago->trabajador_en_proyecto($idTrabajador, $this->idProyecto);

        if ($trabajador === null) {
            return $this->response->setStatusCode(404)
                ->setJSON(['status' => 'error', 'message' => 'El trabajador no pertenece al proyecto.']);
        }

        $dias = $this->semana();

        return $this->response->setJSON([
            'status'        => 'success',
            'id_trabajador' => (int) $trabajador->id_trabajador,
            'codigo'        => $trabajador->cod_trabajador ?? '',
            'nombre'        => trim(($trabajador->nombres ?? '') . ' ' . ($trabajador->apellidos ?? '')),
            'horas'         => $this->pago->tareo_semana($idTrabajador, $this->idProyecto, $dias),
        ]);
    }

    public function actualizarControlSemanal(): ResponseInterface
    {
        $dias  = $this->semana();
        $rules = [
            'id_trabajador' => [
                'label'  => 'Trabajador',
                'rules'  => 'required|is_natural_no_zero',
                'errors' => ['required' => 'Falta el trabajador.', 'is_natural_no_zero' => 'Trabajador no válido.'],
            ],
        ];

        foreach (array_keys($dias) as $dia) {
            $nombre                 = $dia === 'miercoles' ? 'miércoles' : ($dia === 'sabado' ? 'sábado' : $dia);
            $rules['horas_' . $dia] = [
                'rules'  => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[24]',
                'errors' => [
                    'decimal'               => "Las horas del {$nombre} deben ser un número.",
                    'greater_than_equal_to' => "Las horas del {$nombre} no pueden ser negativas.",
                    'less_than_equal_to'    => "Las horas del {$nombre} no pueden superar 24.",
                ],
            ];
        }

        if (! $this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'warning',
                'message' => implode("\n", $this->validator->getErrors()),
            ]);
        }

        if ($dias['lunes'] === '') {
            return $this->response->setStatusCode(422)
                ->setJSON(['status' => 'warning', 'message' => 'El proyecto no tiene una semana de control registrada.']);
        }

        $idTrabajador = (int) $this->request->getPost('id_trabajador');

        if ($this->pago->trabajador_en_proyecto($idTrabajador, $this->idProyecto) === null) {
            return $this->response->setStatusCode(404)
                ->setJSON(['status' => 'error', 'message' => 'El trabajador no pertenece al proyecto.']);
        }

        $horasPorFecha = [];
        foreach ($dias as $dia => $fecha) {
            $horasPorFecha[$fecha] = (float) ($this->request->getPost('horas_' . $dia) ?: 0);
        }

        if (! $this->pago->guardar_tareo_semana($idTrabajador, $this->idProyecto, $horasPorFecha)) {
            return $this->response->setStatusCode(500)
                ->setJSON(['status' => 'error', 'message' => 'No se pudo guardar el tareo. Intente nuevamente.']);
        }

        return $this->response->setJSON(['status' => 'success']);
    }
}
