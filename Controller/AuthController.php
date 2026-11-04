<?php
/**
 * Archivo: AuthController.php
 * Tipo: Controller (Controlador de Autenticación y Seguridad de Acceso)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Gestiona el inicio y cierre de sesión en Sonia implementando múltiples capas
 * defensivas contra bots y ataques de fuerza bruta:
 * 1. Verificación criptográfica de token CSRF.
 * 2. Campos trampa Honeypot invisibles para humanos (`website_url`, `correo_respaldo`).
 * 3. Validación de tiempo mínimo humano de llenado del formulario (`login_form_ts`).
 * 4. Bloqueo temporal automático por IP y por cuenta tras intentos fallidos (`login_intentos`).
 * 5. Mitigación de enumeración de usuarios con verificación bcrypt en tiempo constante.
 * 6. Regeneración de ID de sesión al autenticar para impedir fijación de sesión.
 */

require_once __DIR__ . '/../Includes/auth.php';
require_once __DIR__ . '/../DAO/UsuarioDAO.php';

class AuthController
{
    /** @var UsuarioDAO Acceso a datos de usuarios y bitácora de intentos */
    private UsuarioDAO $usuarioDAO;

    /** @var string Hash señuelo constante para mitigar enumeración por tiempos de respuesta */
    private const DUMMY_BCRYPT_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    /** @var int Máximo de intentos fallidos permitidos en la ventana de observación */
    private const MAX_INTENTOS_FALLIDOS = 5;

    /** @var int Ventana de observación y bloqueo en minutos */
    private const VENTANA_MINUTOS = 15;

    /** @var float Tiempo mínimo en segundos entre carga del formulario y envío humano */
    private const TIEMPO_MINIMO_HUMANO_SEG = 0.8;

    /**
     * Constructor de AuthController.
     *
     * @param mysqli $conexion Conexión activa proveniente de Includes/config.php
     */
    public function __construct(mysqli $conexion)
    {
        $this->usuarioDAO = new UsuarioDAO($conexion);
    }

    /**
     * Procesa una solicitud de inicio de sesión aplicando todas las validaciones de seguridad.
     *
     * @param array<string, mixed> $input Datos recibidos por POST/JSON
     * @return array<string, mixed> Respuesta estructurada con código HTTP sugerido
     */
    public function login(array $input): array
    {
        iniciarSesionSegura();

        $ip = obtenerIpCliente();
        $usuario = strtolower(trim((string) ($input['usuario'] ?? '')));
        $password = (string) ($input['password'] ?? '');

        // 1. Verificar primero si la IP o el usuario ya están bloqueados por fuerza bruta
        $estadoBloqueo = $this->usuarioDAO->verificarBloqueoFuerzaBruta(
            $ip,
            $usuario,
            self::VENTANA_MINUTOS,
            self::MAX_INTENTOS_FALLIDOS
        );

        if ($estadoBloqueo['bloqueado']) {
            return $this->respuestaBloqueo($estadoBloqueo['segundos_restantes']);
        }

        // 2. Validar token CSRF de la sesión
        $csrf = isset($input['csrf_token']) ? (string) $input['csrf_token'] : null;
        if (!validarTokenCsrf($csrf)) {
            $this->usuarioDAO->registrarIntentoLogin($ip, $usuario, false, 'csrf');
            return [
                'ok' => false,
                'http_code' => 403,
                'recargar_token' => true,
                'mensaje' => 'La sesión del formulario expiró. Recarga la página e intenta nuevamente.',
            ];
        }

        // 3. Trampa Honeypot (campos ocultos fuera de pantalla que solo rellenan bots automatizados)
        $hpWebsite = trim((string) ($input['website_url'] ?? ''));
        $hpCorreo = trim((string) ($input['correo_respaldo'] ?? ''));
        if ($hpWebsite !== '' || $hpCorreo !== '') {
            // Penalización registrada como 'honeypot' (doble peso en bloqueo por IP) + retardo tarpit
            $this->usuarioDAO->registrarIntentoLogin($ip, $usuario, false, 'honeypot');
            usleep(600000);
            return [
                'ok' => false,
                'http_code' => 400,
                'mensaje' => 'Usuario o contraseña incorrectos.',
            ];
        }

        // 4. Trampa de velocidad humana (rechaza envíos instantáneos < 0.8s tras cargar login.php)
        $tsRender = isset($_SESSION['login_form_ts']) ? (float) $_SESSION['login_form_ts'] : 0.0;
        if ($tsRender <= 0.0 || (microtime(true) - $tsRender) < self::TIEMPO_MINIMO_HUMANO_SEG) {
            $this->usuarioDAO->registrarIntentoLogin($ip, $usuario, false, 'tiempo_bot');
            usleep(500000);
            return [
                'ok' => false,
                'http_code' => 429,
                'mensaje' => 'Envío demasiado rápido detectado. Espera un momento e intenta de nuevo.',
            ];
        }

        // 5. Validar campos obligatorios
        if ($usuario === '' || $password === '') {
            return [
                'ok' => false,
                'http_code' => 400,
                'mensaje' => 'Ingresa tu usuario y contraseña.',
            ];
        }

        // 6. Consultar usuario y verificar hash bcrypt en tiempo constante
        $registro = $this->usuarioDAO->obtenerPorLogin($usuario);
        $hashVerificar = ($registro && $registro->getPassword() !== null)
            ? $registro->getPassword()
            : self::DUMMY_BCRYPT_HASH;

        $passwordValido = password_verify($password, $hashVerificar);

        if (!$registro || !$passwordValido) {
            $this->usuarioDAO->registrarIntentoLogin($ip, $usuario, false, 'credenciales');
            usleep(350000); // Retardo progresivo anti-fuerza bruta

            $postFallo = $this->usuarioDAO->verificarBloqueoFuerzaBruta(
                $ip,
                $usuario,
                self::VENTANA_MINUTOS,
                self::MAX_INTENTOS_FALLIDOS
            );

            if ($postFallo['bloqueado']) {
                return $this->respuestaBloqueo($postFallo['segundos_restantes']);
            }

            $restantes = max(0, self::MAX_INTENTOS_FALLIDOS - $postFallo['intentos']);
            return [
                'ok' => false,
                'http_code' => 401,
                'intentos_restantes' => $restantes,
                'mensaje' => "Usuario o contraseña incorrectos. Intentos restantes antes de bloqueo temporal: {$restantes}.",
            ];
        }

        // 7. Verificar que la cuenta esté activa
        if ($registro->getEstado() !== 1) {
            $this->usuarioDAO->registrarIntentoLogin($ip, $usuario, false, 'inactivo');
            return [
                'ok' => false,
                'http_code' => 403,
                'mensaje' => 'Tu cuenta se encuentra desactivada. Contacta al administrador.',
            ];
        }

        // 8. Autenticación exitosa: limpiar fallos, registrar acceso y regenerar ID de sesión
        $this->usuarioDAO->limpiarFallosRecientes($ip, $usuario);
        $this->usuarioDAO->registrarIntentoLogin($ip, $usuario, true, 'ok');
        $this->usuarioDAO->registrarUltimoLogin((int) $registro->getId());

        session_regenerate_id(true);

        $_SESSION['autenticado'] = true;
        $_SESSION['id_usuario'] = $registro->getId();
        $_SESSION['nombre_usuario'] = $registro->getNombre();
        $_SESSION['usuario_login'] = $registro->getUsuario();
        $_SESSION['rol'] = $registro->getRol();
        $_SESSION['ultimo_acceso'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        unset($_SESSION['login_form_ts']);

        return [
            'ok' => true,
            'http_code' => 200,
            'mensaje' => 'Bienvenido a Sonia, ' . $registro->getNombre() . '.',
            'redirect' => obtenerBaseUrlProyecto() . '/index.php',
        ];
    }

    /**
     * Cierra la sesión activa del usuario.
     *
     * @return array<string, mixed>
     */
    public function logout(): array
    {
        cerrarSesionActual();
        return [
            'ok' => true,
            'http_code' => 200,
            'mensaje' => 'Sesión cerrada correctamente.',
            'redirect' => obtenerBaseUrlProyecto() . '/login.php',
        ];
    }

    /**
     * Construye el mensaje y metadatos de bloqueo temporal por fuerza bruta.
     *
     * @param int $segundos Segundos restantes de bloqueo
     * @return array<string, mixed>
     */
    private function respuestaBloqueo(int $segundos): array
    {
        $minutos = (int) ceil($segundos / 60);
        return [
            'ok' => false,
            'http_code' => 429,
            'bloqueado' => true,
            'segundos_restantes' => $segundos,
            'mensaje' => "Demasiados intentos fallidos detectados. Por seguridad, el acceso está bloqueado temporalmente durante {$minutos} minuto(s).",
        ];
    }
}

// Despachador HTTP / AJAX de AuthController
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_once __DIR__ . '/../Includes/config.php';

    $rawJson = file_get_contents('php://input');
    $jsonBody = !empty($rawJson) ? (json_decode($rawJson, true) ?: []) : [];
    $payload = array_merge($_GET, $_POST, $jsonBody);

    $controller = new AuthController($conexion);
    $accion = $payload['accion'] ?? '';

    if ($accion === 'logout' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $res = $controller->logout();
        header('Location: ' . $res['redirect']);
        exit;
    }

    $respuesta = match ($accion) {
        'login' => $controller->login($payload),
        'logout' => $controller->logout(),
        default => ['ok' => false, 'http_code' => 400, 'mensaje' => 'Acción de autenticación no válida.'],
    };

    $httpCode = (int) ($respuesta['http_code'] ?? 200);
    unset($respuesta['http_code']);

    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

