<?php
/**
 * Archivo: api/index.php
 * Tipo: Router HTTP de la API móvil (JSON + PDF)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Punto de entrada único para la app Android de Sonia.
 *   URL:      {base}/api/{recurso}?accion={accion}
 *   Ejemplo:  https://softwarescobedo.com.mx/sonia/api/presupuestos?accion=listar
 *
 * - `auth` / `login` no requiere token; todo lo demás exige `Authorization: Bearer <token>`.
 * - Reutiliza los Controllers de la web: el token se valida y se llena $_SESSION en memoria,
 *   sin cookies ni sesión PHP.
 * - Las acciones que modifican datos solo se aceptan por POST.
 * - Respuestas JSON con el mismo formato de la web (`ok`, `mensaje`, `data`, ...).
 *   Las acciones `pdf` / `estado_cuenta_pdf` devuelven el archivo PDF.
 */

declare(strict_types=1);

require_once __DIR__ . '/../Includes/env.php';
require_once __DIR__ . '/../Includes/auth.php';
require_once __DIR__ . '/ApiAuth.php';

date_default_timezone_set('America/Mexico_City');
ini_set('display_errors', '0');

$host = (string) (getenv('SONIA_DB_HOST') ?: 'localhost');
$user = (string) (getenv('SONIA_DB_USER') ?: '');
$pass = (string) (getenv('SONIA_DB_PASS') ?: '');

/**
 * Abre una conexión MySQLi hacia la BD de una cuenta (misma lógica que Includes/config.php).
 */
if (!function_exists('conectarBaseDatosTenant')) {
    function conectarBaseDatosTenant(string $dbName): ?mysqli
    {
        global $host, $user, $pass;

        if ($dbName === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
            return null;
        }

        mysqli_report(MYSQLI_REPORT_OFF);
        $conn = @new mysqli($host, $user, $pass, $dbName);
        if ($conn->connect_error) {
            error_log("API Sonia: error de conexión BD '{$dbName}': " . $conn->connect_error);
            return null;
        }

        $conn->set_charset('utf8mb4');
        $conn->query('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
        return $conn;
    }
}

/**
 * Envía una respuesta JSON y termina la ejecución.
 *
 * @param array<string, mixed> $datos
 */
function apiResponder(array $datos, int $codigo = 200): never
{
    if (!headers_sent()) {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

set_exception_handler(static function (Throwable $e): void {
    error_log('API Sonia: ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    apiResponder(['ok' => false, 'mensaje' => 'Error interno del servidor.'], 500);
});

header('X-Content-Type-Options: nosniff');

// --- Lectura de la petición ---
$metodo = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$rawJson = file_get_contents('php://input');
$jsonBody = !empty($rawJson) ? (json_decode($rawJson, true) ?: []) : [];
$payload = array_merge($_GET, $_POST, is_array($jsonBody) ? $jsonBody : []);

$recurso = strtolower((string) ($payload['recurso'] ?? ''));
$accion = strtolower((string) ($payload['accion'] ?? ''));
unset($payload['recurso']);

// --- Autenticación ---
if ($recurso === 'auth') {
    if ($accion === 'login') {
        if ($metodo !== 'POST') {
            apiResponder(['ok' => false, 'mensaje' => 'Usa POST para iniciar sesión.'], 405);
        }
        $res = (new ApiAuth())->login($payload);
        $codigo = (int) ($res['http_code'] ?? 200);
        unset($res['http_code']);
        apiResponder($res, $codigo);
    }

    if ($accion !== 'yo') {
        apiResponder(['ok' => false, 'mensaje' => 'Acción de autenticación no válida.'], 400);
    }
}

$conexion = (new ApiAuth())->autenticarPeticion();
if ($conexion === null) {
    apiResponder([
        'ok' => false,
        'sesion_expirada' => true,
        'mensaje' => 'Tu sesión expiró o no es válida. Inicia sesión de nuevo.',
    ], 401);
}

// --- Rutas protegidas ---

/** Acciones que solo se permiten por POST */
const API_ACCIONES_ESCRITURA = [
    'crear', 'actualizar', 'eliminar', 'cambiar_estado', 'duplicar', 'registrar',
];

if (in_array($accion, API_ACCIONES_ESCRITURA, true) && $metodo !== 'POST') {
    apiResponder(['ok' => false, 'mensaje' => 'Esta acción requiere POST.'], 405);
}

$id = (int) ($payload['id'] ?? 0);
$descargar = !empty($payload['descargar']);

switch ($recurso) {
    case 'auth': // accion = yo
        require_once __DIR__ . '/../DAO/UsuarioDAO.php';
        require_once __DIR__ . '/../Controller/EmpresaController.php';
        $usuario = (new UsuarioDAO($conexion))->obtenerPorId((int) $_SESSION['id_usuario']);
        apiResponder([
            'ok' => true,
            'usuario' => $usuario ? $usuario->toArray() : null,
            'empresa' => (new EmpresaController($conexion))->obtener()['data'] ?? null,
        ]);

    case 'presupuestos':
        require_once __DIR__ . '/../Controller/PresupuestoController.php';
        $c = new PresupuestoController($conexion);
        if ($accion === 'pdf') {
            $c->generarPDF($id, $descargar);
        }
        $res = match ($accion) {
            'listar', '' => $c->listar($payload),
            'obtener' => $c->obtener($id),
            'catalogos' => $c->obtenerCatalogos(),
            'crear' => $c->crear($payload),
            'actualizar' => $c->actualizar($payload),
            'cambiar_estado' => $c->cambiarEstado($id, (string) ($payload['estado'] ?? '')),
            'duplicar' => $c->duplicar($id),
            'eliminar' => $c->eliminar($id),
            default => null,
        };
        break;

    case 'pagos':
        require_once __DIR__ . '/../Controller/PagoPresupuestoController.php';
        $c = new PagoPresupuestoController($conexion);
        if ($accion === 'pdf') {
            $c->generarComprobantePDF($id, $descargar);
        }
        $res = match ($accion) {
            'listar', '' => $c->listar($payload),
            'obtener' => $c->obtener($id),
            'registrar' => $c->registrar($payload),
            'eliminar' => $c->eliminar($id),
            default => null,
        };
        break;

    case 'clientes':
        require_once __DIR__ . '/../Controller/ClienteController.php';
        $c = new ClienteController($conexion);
        if ($accion === 'estado_cuenta_pdf') {
            $c->generarEstadoCuentaPDF($id, $descargar);
        }
        $res = match ($accion) {
            'listar', '' => $c->listar($payload),
            'obtener' => $c->obtener($id),
            'perfil' => $c->perfil($id),
            'crear' => $c->crear($payload),
            'actualizar' => $c->actualizar($payload),
            'eliminar' => $c->eliminar($id),
            default => null,
        };
        break;

    case 'productos':
        require_once __DIR__ . '/../Controller/ProductoController.php';
        $c = new ProductoController($conexion);
        $res = match ($accion) {
            'listar', '' => $c->listar($payload),
            'obtener' => $c->obtener($id),
            'sugerir_codigo' => $c->sugerirCodigo((string) ($payload['tipo'] ?? 'servicio')),
            'crear' => $c->crear($payload),
            'actualizar' => $c->actualizar($payload),
            'eliminar' => $c->eliminar($id),
            default => null,
        };
        break;

    case 'usuarios':
        // Una sola cuenta por empresa: consultar y cambiar la contraseña
        require_once __DIR__ . '/../Controller/UsuarioController.php';
        $c = new UsuarioController($conexion);
        $res = match ($accion) {
            'listar', '' => $c->listar($payload),
            'obtener' => $c->obtener($id),
            'actualizar' => $c->actualizar($payload),
            default => null,
        };
        break;

    case 'empresa':
        require_once __DIR__ . '/../Controller/EmpresaController.php';
        $c = new EmpresaController($conexion);
        $res = match ($accion) {
            'obtener', '' => $c->obtener(),
            default => null,
        };
        break;

    case 'ahorro':
        require_once __DIR__ . '/../Controller/AhorroController.php';
        $c = new AhorroController($conexion);
        $res = match ($accion) {
            'listar', '' => $c->listar($payload),
            'resumen' => $c->resumen(),
            'obtener' => $c->obtener($id),
            'crear' => $c->crear($payload),
            'actualizar' => $c->actualizar($payload),
            'eliminar' => $c->eliminar($id),
            default => null,
        };
        break;

    default:
        apiResponder(['ok' => false, 'mensaje' => 'Recurso no encontrado.'], 404);
}

if ($res === null) {
    apiResponder(['ok' => false, 'mensaje' => "Acción '{$accion}' no válida para '{$recurso}'."], 400);
}

apiResponder($res);
