<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Configuración propia de la app (antes application/config/globals.php en CI3).
 * Se puede sobrescribir desde .env con: obras.idProyectoConstruccion = 1
 */
class Obras extends BaseConfig
{
    /**
     * Proyecto de construcción usado por el módulo de pagos.
     */
    public int $idProyectoConstruccion = 1;

    /**
     * Tipo de cambio Sol -> Dólar.
     */
    public float $ventaDolar = 3.94;

    /**
     * Tipo de cambio Dólar -> Ethereum.
     */
    public float $ventaEthereum = 0.00044;
}
