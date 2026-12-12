<?php
/**
 * Archivo: auth.php
 * Tipo: Helper de Seguridad y Sesiones
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Centraliza el inicio seguro de sesiones PHP, resolución de URL base del proyecto,
 * protección forzosa de vistas (`exigirSesionVista`), protección de endpoints AJAX/PDF
 * (`exigirSesionApi`), expiración por inactividad y tokens CSRF.
 */

/** @var int Tiempo máximo de inactividad de sesión en segundos (2 horas) */
const SONIA_TIMEOUT_INACTIVIDAD = 7200;

/** @var string Enlace de descarga del APK de la app cliente para Android (también va en el QR) */
const SONIA_URL_APP_ANDROID = 'https://www.mediafire.com/file/vxo6yb5j33kth7j/soniapp.apk/file';

/**
 * Inicia o reanuda la sesión PHP con parámetros endurecidos contra robo de cookies y fijación.
 *
 * @return void
 */
function iniciarSesionSegura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    session_name('SONIA_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $esHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Calcula dinámicamente el prefijo de URL base del proyecto (ej. "/sonia" o "").
 *
 * @return string Prefijo sin barra final
 */
function obtenerBaseUrlProyecto(): string
{
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
    $scriptFile = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    $relScript = ($projectRoot !== '' && str_starts_with($scriptFile, $projectRoot))
        ? substr($scriptFile, strlen($projectRoot))
        : '';

    $baseUrl = ($relScript !== '' && str_ends_with($scriptName, $relScript))
        ? substr($scriptName, 0, strlen($scriptName) - strlen($relScript))
        : '';

    return rtrim($baseUrl, '/');
}

/**
 * Calcula la URL absoluta base del proyecto (ej. "http://localhost/Sonia")
 * para construir enlaces de validación enviados por correo electrónico.
 *
 * @return string URL absoluta sin barra final
 */
function obtenerUrlAbsolutaBase(): string
{
    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443)
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    $esquema = $esHttps ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    return $esquema . '://' . $host . obtenerBaseUrlProyecto();
}

/**
 * Verifica si existe una sesión autenticada vigente y actualiza su marca de actividad.
 *
 * @return bool True si el usuario tiene sesión válida, False en caso contrario
 */
function estaAutenticado(): bool
{
    iniciarSesionSegura();

    if (empty($_SESSION['autenticado']) || empty($_SESSION['id_usuario']) || empty($_SESSION['tenant_db'])) {
        return false;
    }

    $ahora = time();
    if (isset($_SESSION['ultimo_acceso']) && ($ahora - (int) $_SESSION['ultimo_acceso']) > SONIA_TIMEOUT_INACTIVIDAD) {
        cerrarSesionActual();
        return false;
    }

    $_SESSION['ultimo_acceso'] = $ahora;
    return true;
}

/**
 * Indica si la sesión actual es del modo demo (botón "Demo" del login, sin cuenta).
 *
 * @return bool
 */
function esModoDemo(): bool
{
    return !empty($_SESSION['es_demo']);
}

/**
 * Respuesta estándar para acciones deshabilitadas en el modo demo.
 *
 * @return array{ok: bool, demo: bool, mensaje: string}
 */
function respuestaBloqueoDemo(string $accion = 'Esta acción'): array
{
    return [
        'ok' => false,
        'demo' => true,
        'mensaje' => $accion . ' no está disponible en el modo demo. Crea tu cuenta gratis para usarla.',
    ];
}

/**
 * Destruye por completo la sesión activa y su cookie asociada.
 *
 * @return void
 */
function cerrarSesionActual(): void
{
    iniciarSesionSegura();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Exige una sesión iniciada para acceder a cualquier vista HTML/PHP protegida.
 * Si el visitante no ha iniciado sesión, redirige de forma forzosa a `login.php`.
 *
 * @return void
 */
function exigirSesionVista(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    if (!estaAutenticado()) {
        $baseUrl = obtenerBaseUrlProyecto();
        header('Location: ' . $baseUrl . '/login.php');
        exit;
    }
}

/**
 * Exige una sesión iniciada para acceder a controladores AJAX o generación de PDFs.
 *
 * @param bool $redirigirSiNoAutenticado Si es true (ej. descarga de PDF), redirige a login.php; si es false, devuelve HTTP 401 JSON
 * @return void
 */
function exigirSesionApi(bool $redirigirSiNoAutenticado = false): void
{
    if (!estaAutenticado()) {
        if ($redirigirSiNoAutenticado) {
            $baseUrl = obtenerBaseUrlProyecto();
            header('Location: ' . $baseUrl . '/login.php');
            exit;
        }

        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'sesion_expirada' => true,
            'mensaje' => 'Debes iniciar sesión para realizar esta operación.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

/**
 * Obtiene o genera un token criptográfico CSRF asociado a la sesión actual.
 *
 * @return string Token hexadecimal de 64 caracteres
 */
function obtenerTokenCsrf(): string
{
    iniciarSesionSegura();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

/**
 * Valida en tiempo constante el token CSRF recibido frente al almacenado en sesión.
 *
 * @param string|null $tokenRecibido Token enviado desde el cliente
 * @return bool True si coincide exactamente
 */
function validarTokenCsrf(?string $tokenRecibido): bool
{
    iniciarSesionSegura();
    if (empty($_SESSION['csrf_token']) || empty($tokenRecibido)) {
        return false;
    }
    return hash_equals((string) $_SESSION['csrf_token'], (string) $tokenRecibido);
}

/**
 * Obtiene la dirección IP del cliente de manera segura para auditoría y límites de fuerza bruta.
 *
 * @return string Dirección IPv4 o IPv6
 */
function obtenerIpCliente(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

