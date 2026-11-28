<?php

/**
 * Helpers propios de la aplicación (migrados desde CodeIgniter 3).
 */

if (! function_exists('form_error_alert')) {
    /**
     * Reemplazo de form_error() de CI3: muestra el error de validación de un
     * campo con el mismo estilo de alerta que usaba la app original.
     */
    function form_error_alert(string $field): string
    {
        $error = service('validation')->getError($field);

        if ($error === '') {
            return '';
        }

        return '<div class="alert alert-danger" style="margin-top: 3px">'
            . '<div class="header">' . esc($error) . '</div></div>';
    }
}
