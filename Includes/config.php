<?php
/**
 * Archivo: Includes/config.php
 * Tipo: Configuración Global y Resolución Multi-Tenant de Base de Datos
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Configura cabeceras de seguridad, zona horaria, credenciales de servidor MySQL
 * y resuelve dinámicamente la base de datos a conectar usando `Includes/tenants.json`
 * a partir del correo electrónico autenticado en sesión (`$_SESSION['tenant_db']`),
 * manteniendo compatibilidad con CLI y fallback por subdominio/localhost.
 */

if (php_sapi_name() !== 'cli' && !headers_sent()) {
    header("X-Frame-Options: SAMEORIGIN");
    header("X-Content-Type-Options: nosniff");
    header("X-XSS-Protection: 1; mode=block");

    header(
        "Content-Security-Policy: " .
            "default-src 'self'; " .
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' cdn.jsdelivr.net code.jquery.com cdn.datatables.net unpkg.com cdnjs.cloudflare.com cdn.tailwindcss.com; " .
            "style-src 'self' 'unsafe-inline' cdn.jsdelivr.net fonts.googleapis.com cdn.datatables.net unpkg.com cdnjs.cloudflare.com; " .
            "font-src 'self' fonts.gstatic.com cdn.jsdelivr.net data: cdnjs.cloudflare.com; " .
            "img-src 'self' data: server.arcgisonline.com *.tile.openstreetmap.org unpkg.com images.unsplash.com cdn.mikrotik.com mikrotik.com png.pngtree.com; " .
            "frame-src 'self' www.youtube.com youtube.com; " .
            "connect-src 'self' cdn.jsdelivr.net unpkg.com cdnjs.cloudflare.com cdn.datatables.net ws://localhost:* wss://localhost:* ws://localhost.qz.io:* wss://localhost.qz.io:*; ",
    );
}

date_default_timezone_set("America/Mexico_City");
ini_set("pcre.jit", 0);
$ignorar_die = isset($ignorar_die_config) && $ignorar_die_config === true;

require_once __DIR__ . '/env.php';

$host = (string) (getenv('SONIA_DB_HOST') ?: 'localhost');
$user = (string) (getenv('SONIA_DB_USER') ?: '');
$pass = (string) (getenv('SONIA_DB_PASS') ?: '');

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/TenantManager.php';
require_once __DIR__ . '/DemoManager.php';

$tenantManager = new TenantManager();
$tenant_map = $tenantManager->leerMapaTenants();
$conexion = null;
$db = null;
$subdominio = null;

/**
 * Abre una conexión MySQLi hacia una base de datos específica usando las credenciales globales.
 *
 * @param string $dbName Nombre de la base de datos del tenant
 * @return mysqli|null Conexión activa o null si falla
 */
if (!function_exists('conectarBaseDatosTenant')) {
    function conectarBaseDatosTenant(string $dbName): ?mysqli
    {
        global $host, $user, $pass;

        if ($dbName === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
            return null;
        }

        $conn = @new mysqli($host, $user, $pass, $dbName);
        if ($conn->connect_error) {
            error_log("Error de conexión BD para '{$dbName}': " . $conn->connect_error);
            return null;
        }

        $conn->set_charset("utf8mb4");
        $conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        return $conn;
    }
}

if (php_sapi_name() === "cli") {
    if (isset($argv[1])) {
        $claveCli = TenantManager::normalizarClave((string) $argv[1]);
        $subdominio = $claveCli;
    } elseif (!$ignorar_die) {
        die("Error: Se requiere el correo o clave de tenant como argumento.\n");
    }

    if (!empty($subdominio) && array_key_exists($subdominio, $tenant_map)) {
        $db = $tenant_map[$subdominio];
        $conexion = conectarBaseDatosTenant($db);
        if (!$conexion) {
            die("Error de conexión a la base de datos '{$db}'.\n");
        }
    } elseif (!empty($subdominio)) {
        die("Error: La clave '$subdominio' no está registrada en tenants.json.\n");
    }
} else {
    // Manejo global de errores fatales y excepciones no capturadas en PHP
    set_exception_handler(function ($exception) {
        error_log("Excepción no capturada: " . $exception->getMessage() . " en " . $exception->getFile() . ":" . $exception->getLine());
        if (!headers_sent()) {
            http_response_code(500);
        }
        $errorPage = __DIR__ . '/../errores/500.html';
        if (file_exists($errorPage)) {
            readfile($errorPage);
        } else {
            echo "<h1>500 - Error Interno del Servidor</h1>";
        }
        exit();
    });

    register_shutdown_function(function () {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            error_log("Error fatal PHP: {$error['message']} en {$error['file']}:{$error['line']}");
            if (!headers_sent()) {
                http_response_code(500);
            }
            $errorPage = __DIR__ . '/../errores/500.html';
            if (file_exists($errorPage)) {
                readfile($errorPage);
            }
        }
    });

    iniciarSesionSegura();

    $dominio_completo = $_SERVER["HTTP_HOST"] ?? '';
    $host_sin_puerto = strtolower(explode(':', $dominio_completo)[0]);
    $partes = explode(".", $host_sin_puerto);
    $subdominio_req = $partes[0] ?? '';

    // 1. Prioridad máxima: sesión autenticada con tenant_db resuelto por correo electrónico
    if (!empty($_SESSION['autenticado']) && !empty($_SESSION['tenant_db'])) {
        $dbSesion = (string) $_SESSION['tenant_db'];
        $esSesionDemo = !empty($_SESSION['es_demo']) && $dbSesion === SONIA_DEMO_DB;
        if ($esSesionDemo) {
            // Reinicia los datos de ejemplo si ya pasó una hora desde la última carga
            (new DemoManager())->asegurarBaseDemo($host, $user, $pass);
        }
        if ($esSesionDemo || $tenantManager->esDbRegistrada($dbSesion)) {
            $db = $dbSesion;
            $subdominio = (string) ($_SESSION['tenant_email'] ?? $subdominio_req);
            $conexion = conectarBaseDatosTenant($db);
            if (!$conexion) {
                http_response_code(500);
                $errorPage = __DIR__ . '/../errores/500.html';
                if (file_exists($errorPage)) {
                    readfile($errorPage);
                } else {
                    die("Error de conexión a la base de datos.");
                }
                exit();
            }
        } else {
            // La BD de sesión ya no existe en tenants.json: invalidar sesión
            cerrarSesionActual();
        }
    } elseif ($subdominio_req !== '' && array_key_exists($subdominio_req, $tenant_map)) {
        // 2. Fallback para pantallas públicas o acceso heredado por host/subdominio (ej. localhost -> sonia)
        $subdominio = $subdominio_req;
        $db = $tenant_map[$subdominio];
        $conexion = conectarBaseDatosTenant($db);
    }
}

/**
 * Verifica si el usuario actual en sesión tiene el permiso indicado.
 *
 * @param string $codigoPermiso El código de permiso a evaluar
 * @return bool True si tiene permiso, False de lo contrario
 */
function tienePermiso($codigoPermiso) {
    if (!isset($_SESSION['rol'])) return false;

    $rol = strtolower((string) $_SESSION['rol']);

    if ($rol === 'admin' || $rol === 'administrador') return true;

    return false;
}
