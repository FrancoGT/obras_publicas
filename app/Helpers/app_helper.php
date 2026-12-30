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

        return '<div class="alert alert-danger">' . esc($error) . '</div>';
    }
}

if (! function_exists('iniciales')) {
    /**
     * Iniciales (máximo 2) para el avatar: primer nombre y primer apellido.
     * Con 4 palabras o más se asume "dos nombres + apellidos".
     */
    function iniciales(string $nombre): string
    {
        $partes   = preg_split('/\s+/', trim($nombre), -1, PREG_SPLIT_NO_EMPTY);
        $apellido = $partes[count($partes) >= 4 ? 2 : 1] ?? '';

        return mb_strtoupper(mb_substr($partes[0] ?? '', 0, 1) . mb_substr($apellido, 0, 1));
    }
}

if (! function_exists('es_gestor')) {
    /**
     * ¿El usuario en sesión puede gestionar usuarios y roles?
     *
     * Por ahora solo el primer usuario creado. Para abrirlo a otros, cambiar esta
     * condición por la comprobación del permiso 'usuarios.gestionar'.
     */
    function es_gestor(): bool
    {
        $id = (int) session('user_id');

        return $id > 0 && $id === (new \App\Models\UsuarioModel())->idPrimerUsuario();
    }
}

if (! function_exists('cifrar_registro')) {
    /**
     * Identificador opaco de un registro para el navegador, en lugar de su id.
     * Incluye la tabla para que no sirva en otro módulo.
     */
    function cifrar_registro(string $tabla, int|string $id): string
    {
        return rtrim(strtr(base64_encode(service('encrypter')->encrypt($tabla . ':' . $id)), '+/', '-_'), '=');
    }
}

if (! function_exists('descifrar_registro')) {
    /**
     * Id original, o null si el identificador fue alterado o es de otra tabla.
     */
    function descifrar_registro(string $tabla, string $cifrado): ?string
    {
        try {
            $texto = service('encrypter')->decrypt((string) base64_decode(strtr($cifrado, '-_', '+/'), true));
        } catch (\CodeIgniter\Encryption\Exceptions\EncryptionException) {
            return null;
        }

        return str_starts_with($texto, $tabla . ':') ? substr($texto, strlen($tabla) + 1) : null;
    }
}

if (! function_exists('fecha_local')) {
    /**
     * Fecha y hora UTC de la BD en la zona horaria de la aplicación.
     */
    function fecha_local(string $utc): string
    {
        return \CodeIgniter\I18n\Time::parse($utc, 'UTC')->setTimezone(app_timezone())->format('d/m/Y H:i');
    }
}
