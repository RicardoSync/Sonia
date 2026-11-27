<?php
/**
 * Archivo: Includes/env.php
 * Tipo: Helper de Carga de Variables de Entorno (.env)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Carga variables de entorno desde el archivo `.env` en la raíz del proyecto
 * hacia `getenv()`, `$_ENV` y `$_SERVER`, sin sobrescribir variables ya definidas
 * por el servidor (Apache / sistema operativo).
 */

if (!function_exists('cargarEntornoSonia')) {
    /**
     * Lee el archivo `.env` una sola vez por petición y registra sus pares CLAVE=VALOR.
     *
     * @param string|null $rutaArchivo Ruta opcional del archivo .env
     * @return void
     */
    function cargarEntornoSonia(?string $rutaArchivo = null): void
    {
        static $cargado = false;
        if ($cargado) {
            return;
        }
        $cargado = true;

        $ruta = $rutaArchivo ?? dirname(__DIR__) . '/.env';
        if (!is_file($ruta) || !is_readable($ruta)) {
            return;
        }

        $lineas = file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lineas)) {
            return;
        }

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '' || str_starts_with($linea, '#')) {
                continue;
            }

            $pos = strpos($linea, '=');
            if ($pos === false) {
                continue;
            }

            $clave = trim(substr($linea, 0, $pos));
            $valor = trim(substr($linea, $pos + 1));

            if ($clave === '' || !preg_match('/^[A-Z0-9_]+$/i', $clave)) {
                continue;
            }

            // Quitar comillas envolventes simples o dobles
            $len = strlen($valor);
            if ($len >= 2) {
                $primero = $valor[0];
                $ultimo = $valor[$len - 1];
                if (($primero === '"' && $ultimo === '"') || ($primero === "'" && $ultimo === "'")) {
                    $valor = substr($valor, 1, -1);
                }
            }

            // Respetar variables ya inyectadas por Apache o el sistema operativo
            if (getenv($clave) !== false) {
                continue;
            }

            putenv("{$clave}={$valor}");
            $_ENV[$clave] = $valor;
            $_SERVER[$clave] = $valor;
        }
    }
}

cargarEntornoSonia();

