<?php
/**
 * Archivo: AuthController.php
 * Tipo: Controller (Controlador de Autenticación, Registro Multi-Tenant y Seguridad de Acceso)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Gestiona el inicio de sesión multi-tenant por correo electrónico (resolviendo la BD
 * correspondiente desde `Includes/tenants.json`), el registro de nuevas cuentas con
 * validación por correo (expiración máxima de 5 minutos) y el cierre de sesión.
 * Mantiene capas defensivas contra bots y ataques de fuerza bruta:
 * 1. Verificación criptográfica de token CSRF.
 * 2. Campos trampa Honeypot invisibles para humanos (`website_url`, `correo_respaldo`).
 * 3. Validación de tiempo mínimo humano de llenado del formulario (`login_form_ts`).
 * 4. Bloqueo temporal automático por IP y por cuenta tras intentos fallidos (`login_intentos`).
 * 5. Mitigación de enumeración de usuarios con verificación bcrypt en tiempo constante.
 * 6. Regeneración de ID de sesión al autenticar para impedir fijación de sesión.
 */

require_once __DIR__ . '/../Includes/auth.php';
require_once __DIR__ . '/../Includes/TenantManager.php';
require_once __DIR__ . '/../Includes/DemoManager.php';
require_once __DIR__ . '/../Includes/Mailer.php';
require_once __DIR__ . '/../DAO/UsuarioDAO.php';

class AuthController
{
    /** @var mysqli|null Conexión fallback si el host tiene un tenant por defecto */
    private ?mysqli $conexionFallback;

    /** @var string|null Nombre de la BD fallback si aplica */
    private ?string $dbFallback;

    /** @var TenantManager Gestor de tenants.json y registros pendientes */
    private TenantManager $tenantManager;

    /** @var string Hash señuelo constante para mitigar enumeración por tiempos de respuesta */
    private const DUMMY_BCRYPT_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    /** @var int Máximo de intentos fallidos permitidos en la ventana de observación */
    private const MAX_INTENTOS_FALLIDOS = 5;

    /** @var int Ventana de observación y bloqueo en minutos */
    private const VENTANA_MINUTOS = 15;

    /** @var float Tiempo mínimo en segundos entre carga del formulario y envío humano */
    private const TIEMPO_MINIMO_HUMANO_SEG = 0.8;

    /** @var int Longitud mínima de contraseña para nuevas cuentas */
    private const MIN_PASSWORD_LEN = 8;

    /**
     * Constructor de AuthController.
     *
     * @param mysqli|null $conexionFallback Conexión por defecto opcional
     * @param string|null $dbFallback       Nombre de BD por defecto opcional
     */
    public function __construct(?mysqli $conexionFallback = null, ?string $dbFallback = null)
    {
        $this->conexionFallback = $conexionFallback;
        $this->dbFallback = $dbFallback;
        $this->tenantManager = new TenantManager();
    }

    /**
     * Procesa el registro de una nueva cuenta (correo + contraseña >= 8 caracteres)
     * y envía un correo con enlace de validación válido por 5 minutos máximo.
     *
     * @param array<string, mixed> $input Datos recibidos por POST/JSON
     * @return array<string, mixed>
     */
    public function registrar(array $input): array
    {
        iniciarSesionSegura();

        // 1. Validar token CSRF
        $csrf = isset($input['csrf_token']) ? (string) $input['csrf_token'] : null;
        if (!validarTokenCsrf($csrf)) {
            return [
                'ok' => false,
                'http_code' => 403,
                'recargar_token' => true,
                'mensaje' => 'La sesión del formulario expiró. Recarga la página e intenta nuevamente.',
            ];
        }

        // 2. Trampa Honeypot
        $hpWebsite = trim((string) ($input['website_url'] ?? ''));
        $hpCorreo = trim((string) ($input['correo_respaldo'] ?? ''));
        if ($hpWebsite !== '' || $hpCorreo !== '') {
            usleep(600000);
            return [
                'ok' => false,
                'http_code' => 400,
                'mensaje' => 'No se pudo procesar la solicitud de registro.',
            ];
        }

        // 3. Trampa de velocidad humana
        $tsRender = isset($_SESSION['login_form_ts']) ? (float) $_SESSION['login_form_ts'] : 0.0;
        if ($tsRender <= 0.0 || (microtime(true) - $tsRender) < self::TIEMPO_MINIMO_HUMANO_SEG) {
            usleep(500000);
            return [
                'ok' => false,
                'http_code' => 429,
                'mensaje' => 'Envío demasiado rápido detectado. Espera un momento e intenta de nuevo.',
            ];
        }

        // 4. Validar correo electrónico y contraseña (>= 8 caracteres)
        $correo = TenantManager::normalizarClave((string) ($input['correo'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $passwordConfirm = (string) ($input['password_confirmar'] ?? $password);

        if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo, 'UTF-8') > 150) {
            return [
                'ok' => false,
                'http_code' => 400,
                'mensaje' => 'Ingresa un correo electrónico válido.',
            ];
        }

        if (mb_strlen($password, 'UTF-8') < self::MIN_PASSWORD_LEN) {
            return [
                'ok' => false,
                'http_code' => 400,
                'mensaje' => 'La contraseña debe tener al menos ' . self::MIN_PASSWORD_LEN . ' caracteres.',
            ];
        }

        if ($password !== $passwordConfirm) {
            return [
                'ok' => false,
                'http_code' => 400,
                'mensaje' => 'Las contraseñas ingresadas no coinciden.',
            ];
        }

        // 5. Verificar que el correo no esté ya registrado en tenants.json
        if ($this->tenantManager->obtenerDbPorCorreo($correo) !== null) {
            return [
                'ok' => false,
                'http_code' => 409,
                'mensaje' => 'Ya existe una cuenta registrada con este correo electrónico. Inicia sesión directamente.',
            ];
        }

        // 6. Guardar registro pendiente con expiración máxima de 5 minutos
        $pendiente = $this->tenantManager->crearRegistroPendiente($correo, $password);
        if (empty($pendiente['ok']) || empty($pendiente['token'])) {
            return [
                'ok' => false,
                'http_code' => 500,
                'mensaje' => (string) ($pendiente['mensaje'] ?? 'No se pudo iniciar el registro de la cuenta.'),
            ];
        }

        // 7. Construir enlace absoluto de verificación y enviar correo
        $urlValidacion = obtenerUrlAbsolutaBase() . '/verificar_cuenta.php?token=' . urlencode((string) $pendiente['token']);

        $mailer = new SoniaMailer();
        $envio = $mailer->enviarCorreoValidacion($correo, $urlValidacion, 5);

        if (empty($envio['ok'])) {
            return [
                'ok' => false,
                'http_code' => 500,
                'mensaje' => $envio['mensaje'],
            ];
        }

        $resp = [
            'ok' => true,
            'http_code' => 200,
            'expira_minutos' => 5,
            'enviado_real' => (bool) ($envio['enviado_real'] ?? false),
            'mensaje' => $envio['mensaje'],
        ];
        if (!empty($envio['enlace_local'])) {
            $resp['enlace_local'] = $envio['enlace_local'];
        }

        return $resp;
    }

    /**
     * Procesa una solicitud de inicio de sesión resolviendo la BD del tenant a partir
     * del correo electrónico mapeado en `Includes/tenants.json`.
     *
     * @param array<string, mixed> $input Datos recibidos por POST/JSON
     * @return array<string, mixed> Respuesta estructurada con código HTTP sugerido
     */
    public function login(array $input): array
    {
        iniciarSesionSegura();

        $ip = obtenerIpCliente();
        $usuario = TenantManager::normalizarClave((string) ($input['usuario'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        // 1. Validar token CSRF de la sesión
        $csrf = isset($input['csrf_token']) ? (string) $input['csrf_token'] : null;
        if (!validarTokenCsrf($csrf)) {
            return [
                'ok' => false,
                'http_code' => 403,
                'recargar_token' => true,
                'mensaje' => 'La sesión del formulario expiró. Recarga la página e intenta nuevamente.',
            ];
        }

        // 2. Trampa Honeypot
        $hpWebsite = trim((string) ($input['website_url'] ?? ''));
        $hpCorreo = trim((string) ($input['correo_respaldo'] ?? ''));
        if ($hpWebsite !== '' || $hpCorreo !== '') {
            usleep(600000);
            return [
                'ok' => false,
                'http_code' => 400,
                'mensaje' => 'Correo o contraseña incorrectos.',
            ];
        }

        // 3. Trampa de velocidad humana
        $tsRender = isset($_SESSION['login_form_ts']) ? (float) $_SESSION['login_form_ts'] : 0.0;
        if ($tsRender <= 0.0 || (microtime(true) - $tsRender) < self::TIEMPO_MINIMO_HUMANO_SEG) {
            usleep(500000);
            return [
                'ok' => false,
                'http_code' => 429,
                'mensaje' => 'Envío demasiado rápido detectado. Espera un momento e intenta de nuevo.',
            ];
        }

        // 4. Validar campos obligatorios
        if ($usuario === '' || $password === '') {
            return [
                'ok' => false,
                'http_code' => 400,
                'mensaje' => 'Ingresa tu correo electrónico y contraseña.',
            ];
        }

        // 5. Resolver a qué BD pertenece este correo según Includes/tenants.json
        $dbResuelta = $this->tenantManager->obtenerDbPorCorreo($usuario);
        $connTenant = null;
        $cerrarConnAlFinal = false;

        if ($dbResuelta !== null) {
            $connTenant = conectarBaseDatosTenant($dbResuelta);
            $cerrarConnAlFinal = ($connTenant !== null);
        } elseif ($this->conexionFallback !== null && $this->dbFallback !== null) {
            // Compatibilidad con cuentas heredadas en la BD por defecto del host
            $dbResuelta = $this->dbFallback;
            $connTenant = $this->conexionFallback;
        }

        // Si no existe mapeo ni conexión válida, ejecutar hash señuelo para evitar enumeración
        if ($connTenant === null || $dbResuelta === null) {
            password_verify($password, self::DUMMY_BCRYPT_HASH);
            usleep(350000);
            return [
                'ok' => false,
                'http_code' => 401,
                'mensaje' => 'Correo o contraseña incorrectos.',
            ];
        }

        $usuarioDAO = new UsuarioDAO($connTenant);

        // 6. Verificar bloqueo por fuerza bruta en la BD del tenant
        $estadoBloqueo = $usuarioDAO->verificarBloqueoFuerzaBruta(
            $ip,
            $usuario,
            self::VENTANA_MINUTOS,
            self::MAX_INTENTOS_FALLIDOS
        );

        if ($estadoBloqueo['bloqueado']) {
            if ($cerrarConnAlFinal) {
                $connTenant->close();
            }
            return $this->respuestaBloqueo($estadoBloqueo['segundos_restantes']);
        }

        // 7. Consultar usuario y verificar hash bcrypt en tiempo constante
        $registro = $usuarioDAO->obtenerPorLogin($usuario);
        $hashVerificar = ($registro && $registro->getPassword() !== null)
            ? $registro->getPassword()
            : self::DUMMY_BCRYPT_HASH;

        $passwordValido = password_verify($password, $hashVerificar);

        if (!$registro || !$passwordValido) {
            $usuarioDAO->registrarIntentoLogin($ip, $usuario, false, 'credenciales');
            usleep(350000);

            $postFallo = $usuarioDAO->verificarBloqueoFuerzaBruta(
                $ip,
                $usuario,
                self::VENTANA_MINUTOS,
                self::MAX_INTENTOS_FALLIDOS
            );

            if ($cerrarConnAlFinal) {
                $connTenant->close();
            }

            if ($postFallo['bloqueado']) {
                return $this->respuestaBloqueo($postFallo['segundos_restantes']);
            }

            $restantes = max(0, self::MAX_INTENTOS_FALLIDOS - $postFallo['intentos']);
            return [
                'ok' => false,
                'http_code' => 401,
                'intentos_restantes' => $restantes,
                'mensaje' => "Correo o contraseña incorrectos. Intentos restantes antes de bloqueo temporal: {$restantes}.",
            ];
        }

        // 8. Verificar que la cuenta esté activa
        if ($registro->getEstado() !== 1) {
            $usuarioDAO->registrarIntentoLogin($ip, $usuario, false, 'inactivo');
            if ($cerrarConnAlFinal) {
                $connTenant->close();
            }
            return [
                'ok' => false,
                'http_code' => 403,
                'mensaje' => 'Tu cuenta se encuentra desactivada. Contacta al administrador.',
            ];
        }

        // 9. Autenticación exitosa: limpiar fallos, registrar acceso y guardar tenant_db en sesión
        $usuarioDAO->limpiarFallosRecientes($ip, $usuario);
        $usuarioDAO->registrarIntentoLogin($ip, $usuario, true, 'ok');
        $usuarioDAO->registrarUltimoLogin((int) $registro->getId());

        if ($cerrarConnAlFinal) {
            $connTenant->close();
        }

        session_regenerate_id(true);

        $_SESSION['autenticado'] = true;
        $_SESSION['id_usuario'] = $registro->getId();
        $_SESSION['nombre_usuario'] = $registro->getNombre();
        $_SESSION['usuario_login'] = $registro->getUsuario();
        $_SESSION['rol'] = $registro->getRol();
        $_SESSION['tenant_db'] = $dbResuelta;
        $_SESSION['tenant_email'] = $registro->getUsuario();
        $_SESSION['ultimo_acceso'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['sugerir_app_android'] = true;
        unset($_SESSION['login_form_ts']);

        return [
            'ok' => true,
            'http_code' => 200,
            'mensaje' => 'Bienvenido a Sonia, ' . $registro->getNombre() . '.',
            'redirect' => obtenerBaseUrlProyecto() . '/index.php',
        ];
    }

    /**
     * Abre una sesión en el modo demo compartido (sin cuenta ni registro).
     * La BD demo se crea o reinicia automáticamente cada hora.
     *
     * @param array<string, mixed> $input Datos recibidos por POST/JSON
     * @return array<string, mixed>
     */
    public function demo(array $input): array
    {
        global $host, $user, $pass;

        iniciarSesionSegura();

        $csrf = isset($input['csrf_token']) ? (string) $input['csrf_token'] : null;
        if (!validarTokenCsrf($csrf)) {
            return [
                'ok' => false,
                'http_code' => 403,
                'recargar_token' => true,
                'mensaje' => 'La sesión del formulario expiró. Recarga la página e intenta nuevamente.',
            ];
        }

        $demoManager = new DemoManager();
        if (!$demoManager->asegurarBaseDemo((string) $host, (string) $user, (string) $pass)) {
            return [
                'ok' => false,
                'http_code' => 503,
                'mensaje' => 'El demo no está disponible en este momento. Intenta más tarde.',
            ];
        }

        $usr = $demoManager->usuarioDemo();

        session_regenerate_id(true);

        $_SESSION['autenticado'] = true;
        $_SESSION['es_demo'] = true;
        $_SESSION['id_usuario'] = $usr['id'];
        $_SESSION['nombre_usuario'] = $usr['nombre'];
        $_SESSION['usuario_login'] = $usr['usuario'];
        $_SESSION['rol'] = $usr['rol'];
        $_SESSION['tenant_db'] = SONIA_DEMO_DB;
        $_SESSION['tenant_email'] = $usr['usuario'];
        $_SESSION['ultimo_acceso'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['sugerir_app_android'] = true;
        unset($_SESSION['login_form_ts']);

        return [
            'ok' => true,
            'http_code' => 200,
            'mensaje' => 'Bienvenido al demo de Sonia.',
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

    $controller = new AuthController($conexion ?? null, $db ?? null);
    $accion = $payload['accion'] ?? '';

    if ($accion === 'logout' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $res = $controller->logout();
        $destino = $res['redirect'];
        if (($payload['registro'] ?? '') === '1') {
            $destino .= '?registro=1';
        }
        header('Location: ' . $destino);
        exit;
    }

    $respuesta = match ($accion) {
        'login' => $controller->login($payload),
        'registrar' => $controller->registrar($payload),
        'demo' => $controller->demo($payload),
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
