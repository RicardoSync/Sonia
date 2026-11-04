<?php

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

date_default_timezone_set("America/Mexico_City");
ini_set("pcre.jit", 0);
$ignorar_die = isset($ignorar_die_config) && $ignorar_die_config === true;


$host = "localhost";
$user = "adminwisp";
$pass = "zerocuatro04";

$tenants_file = __DIR__ . '/tenants.json';
if (file_exists($tenants_file)) {
    $tenant_map = json_decode(file_get_contents($tenants_file), true) ?: [];
} else {
    $tenant_map = [];
}

if (php_sapi_name() === "cli") {
    if (isset($argv[1])) {
        $subdominio = $argv[1];
    } elseif (!$ignorar_die) {
        die("Error: Se requiere el nombre del subdominio como argumento.\n");
    }

    if (!empty($subdominio) && array_key_exists($subdominio, $tenant_map)) {
        $db = $tenant_map[$subdominio];
        $conexion = new mysqli($host, $user, $pass, $db);
        if ($conexion->connect_error) {
            die("Error de conexión: " . $conexion->connect_error);
        }
        $conexion->set_charset("utf8mb4");
        $conexion->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    } elseif (!empty($subdominio)) {
        die("Error: El subdominio '$subdominio' no está registrado en tenants.json.");
    }
} else {
    $dominio_completo = $_SERVER["HTTP_HOST"] ?? '';
    $host_sin_puerto = strtolower(explode(':', $dominio_completo)[0]);
    $partes = explode(".", $host_sin_puerto);

    $subdominio_req = $partes[0];

    $es_landing_principal = ($subdominio_req === "www" || $subdominio_req === "miwispro");

    if ($es_landing_principal) {
        include __DIR__ . "/../landing.php";
        exit();
    }

    // 1.- Si el subdominio no existe en el json de tenants mandarlo a la página 404 de AdminLTE
    if (!array_key_exists($subdominio_req, $tenant_map)) {
        http_response_code(404);
        $errorPage = __DIR__ . '/../errores/404.html';
        if (file_exists($errorPage)) {
            readfile($errorPage);
        } else {
            echo "<h1>404 - Página No Encontrada</h1>";
        }
        exit();
    }

// Manejo global de errores fatales e excepciones no capturadas en PHP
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

    // 3.- Si entro con un subdominio válido que SÍ existe en tenants.json, conectar a su base de datos
    $subdominio = $subdominio_req;
    $db = $tenant_map[$subdominio];
    $conexion = new mysqli($host, $user, $pass, $db);
    if ($conexion->connect_error) {
        error_log("Error de conexión BD para '$subdominio': " . $conexion->connect_error);
        http_response_code(500);
        $errorPage = __DIR__ . '/../errores/500.html';
        if (file_exists($errorPage)) {
            readfile($errorPage);
        } else {
            die("Error de conexión a la base de datos.");
        }
        exit();
    }
    $conexion->set_charset("utf8mb4");
    $conexion->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
}

/**
 * Verifica si el usuario actual en sesión tiene el permiso indicado
 * 
 * @param string $codigoPermiso El código de permiso a evaluar (ej. 'ajustes_cortes')
 * @return bool True si tiene permiso, False de lo contrario
 */
function tienePermiso($codigoPermiso) {
    if (!isset($_SESSION['rol'])) return false;
    
    $rol = strtolower($_SESSION['rol']);
    
    if ($rol === 'admin' || $rol === 'administrador') return true;
    
    if ($rol === 'socio') {
        $permisosSocio = ['clientes_lista', 'perfil_ver', 'finanzas_historial', 'finanzas_facturas', 'finanzas_corte', 'finanzas_gastos', 'finanzas_ventas'];
        return in_array($codigoPermiso, $permisosSocio);
    }
    
    // Si es personalizado, buscamos el permiso en su array
    if ($rol === 'personalizado') {
        $permisos = $_SESSION['permisos'] ?? [];
        if (in_array($codigoPermiso, $permisos)) {
            return true;
        } else {
            // Registrar intento fallido en log
            global $conexion, $subdominio;
            if (isset($conexion) && $conexion instanceof mysqli) {
                $uid = $_SESSION['id_usuario'] ?? 'Desc';
                $unombre = $_SESSION['nombre_usuario'] ?? 'Anónimo';
                $subd = $subdominio ?? 'N/A';
                $detalles = "Usuario '$unombre' (ID: $uid) intentó acceder sin permiso a: $codigoPermiso";
                $stmt = $conexion->prepare("INSERT INTO cron_logs (script_name, subdominio, status, total_procesados, detalles) VALUES ('acceso_denegado', ?, 'error', 0, ?)");
                if ($stmt) {
                    $stmt->bind_param("ss", $subd, $detalles);
                    $stmt->execute();
                }
            }
            return false;
        }
    }
    
    // Restricciones por defecto para roles genéricos (pueden ampliarse luego)
    // if ($rol === 'vendedor' && $codigoPermiso === '...') return true;
    // if ($rol === 'tecnico' && $codigoPermiso === '...') return true;
    
    return false;
}
?>
