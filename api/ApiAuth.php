<?php
/**
 * Archivo: api/ApiAuth.php
 * Tipo: Helper de Autenticación por Token (API móvil)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Autentica a la app móvil con correo y contraseña y emite un token firmado con HMAC-SHA256
 * (sin estado en el servidor). El token guarda el correo, la base de datos de la cuenta
 * (resuelta con Includes/tenants.json), el ID del usuario y una huella del hash de la contraseña.
 * Al cambiar la contraseña o eliminar la cuenta, los tokens anteriores dejan de ser válidos.
 *
 * Requiere la variable SONIA_API_SECRET en .env (mínimo 32 caracteres).
 */

require_once __DIR__ . '/../Includes/TenantManager.php';
require_once __DIR__ . '/../DAO/UsuarioDAO.php';

class ApiAuth
{
    /** @var int Vigencia del token en segundos (30 días) */
    public const VIGENCIA_SEG = 2592000;

    /** @var int Intentos fallidos permitidos antes del bloqueo temporal */
    private const MAX_INTENTOS_FALLIDOS = 5;

    /** @var int Ventana de conteo de intentos en minutos */
    private const VENTANA_MINUTOS = 15;

    /** @var string Hash señuelo para no revelar qué correos existen */
    private const DUMMY_BCRYPT_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    private TenantManager $tenantManager;

    public function __construct()
    {
        $this->tenantManager = new TenantManager();
    }

    /**
     * Valida correo y contraseña y devuelve un token nuevo.
     *
     * @param array<string, mixed> $input `correo` (o `usuario`) y `password`
     * @return array<string, mixed> Respuesta con `http_code`
     */
    public function login(array $input): array
    {
        $correo = TenantManager::normalizarClave((string) ($input['correo'] ?? $input['usuario'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $ip = obtenerIpCliente();

        if ($correo === '' || $password === '') {
            return ['ok' => false, 'http_code' => 400, 'mensaje' => 'Ingresa tu correo electrónico y contraseña.'];
        }

        // Igual que la web (Includes/config.php): primero el correo en tenants.json;
        // si no está, la BD asignada al dominio del servidor (cuentas heredadas).
        [$claveTenant, $db] = $this->resolverTenant($correo);
        $conn = $db !== null ? conectarBaseDatosTenant($db) : null;

        if ($conn === null) {
            password_verify($password, self::DUMMY_BCRYPT_HASH);
            usleep(350000);
            return ['ok' => false, 'http_code' => 401, 'mensaje' => 'Correo o contraseña incorrectos.'];
        }

        $usuarioDAO = new UsuarioDAO($conn);

        $bloqueo = $usuarioDAO->verificarBloqueoFuerzaBruta($ip, $correo, self::VENTANA_MINUTOS, self::MAX_INTENTOS_FALLIDOS);
        if ($bloqueo['bloqueado']) {
            $conn->close();
            return $this->respuestaBloqueo((int) $bloqueo['segundos_restantes']);
        }

        $registro = $usuarioDAO->obtenerPorLogin($correo);
        $hash = ($registro && $registro->getPassword() !== null) ? $registro->getPassword() : self::DUMMY_BCRYPT_HASH;

        if (!$registro || !password_verify($password, $hash)) {
            $usuarioDAO->registrarIntentoLogin($ip, $correo, false, 'credenciales_api');
            usleep(350000);
            $post = $usuarioDAO->verificarBloqueoFuerzaBruta($ip, $correo, self::VENTANA_MINUTOS, self::MAX_INTENTOS_FALLIDOS);
            $conn->close();

            if ($post['bloqueado']) {
                return $this->respuestaBloqueo((int) $post['segundos_restantes']);
            }

            $restantes = max(0, self::MAX_INTENTOS_FALLIDOS - (int) $post['intentos']);
            return [
                'ok' => false,
                'http_code' => 401,
                'intentos_restantes' => $restantes,
                'mensaje' => "Correo o contraseña incorrectos. Intentos restantes: {$restantes}.",
            ];
        }

        if ($registro->getEstado() !== 1) {
            $usuarioDAO->registrarIntentoLogin($ip, $correo, false, 'inactivo_api');
            $conn->close();
            return ['ok' => false, 'http_code' => 403, 'mensaje' => 'Tu cuenta se encuentra desactivada.'];
        }

        $usuarioDAO->limpiarFallosRecientes($ip, $correo);
        $usuarioDAO->registrarIntentoLogin($ip, $correo, true, 'ok_api');
        $usuarioDAO->registrarUltimoLogin((int) $registro->getId());
        $conn->close();

        $ahora = time();
        $token = self::firmar([
            'sub' => (int) $registro->getId(),
            'em' => $correo,
            'tk' => $claveTenant,
            'db' => $db,
            'pv' => self::huellaPassword($hash),
            'iat' => $ahora,
            'exp' => $ahora + self::VIGENCIA_SEG,
        ]);

        return [
            'ok' => true,
            'http_code' => 200,
            'mensaje' => 'Bienvenido a Sonia, ' . $registro->getNombre() . '.',
            'token' => $token,
            'expira' => $ahora + self::VIGENCIA_SEG,
            'usuario' => $registro->toArray(),
        ];
    }

    /**
     * Valida el token Bearer de la petición, abre la conexión a la BD de la cuenta
     * y llena $_SESSION en memoria para que los controladores existentes funcionen igual que en la web.
     * No inicia una sesión PHP ni envía cookies.
     *
     * @return mysqli|null Conexión a la BD de la cuenta, o null si el token no es válido
     */
    public function autenticarPeticion(): ?mysqli
    {
        $token = self::leerTokenPeticion();
        $datos = $token !== null ? self::verificarFirma($token) : null;
        if ($datos === null || (int) ($datos['exp'] ?? 0) < time()) {
            return null;
        }

        $correo = (string) ($datos['em'] ?? '');
        $claveTenant = (string) ($datos['tk'] ?? $correo);
        $db = (string) ($datos['db'] ?? '');
        $id = (int) ($datos['sub'] ?? 0);

        // La cuenta debe seguir registrada con la misma BD (si se eliminó, el token muere)
        $mapa = $this->tenantManager->leerMapaTenants();
        if ($id <= 0 || $db === '' || ($mapa[$claveTenant] ?? null) !== $db) {
            return null;
        }

        $conn = conectarBaseDatosTenant($db);
        if ($conn === null) {
            return null;
        }

        // Si la contraseña cambió o el usuario se desactivó, el token deja de valer
        $stmt = $conn->prepare('SELECT nombre, usuario, rol, password, estado FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$fila || (int) $fila['estado'] !== 1 || !hash_equals(self::huellaPassword((string) $fila['password']), (string) ($datos['pv'] ?? ''))) {
            $conn->close();
            return null;
        }

        $_SESSION = [
            'autenticado' => true,
            'id_usuario' => $id,
            'nombre_usuario' => (string) $fila['nombre'],
            'usuario_login' => (string) $fila['usuario'],
            'rol' => (string) $fila['rol'],
            'tenant_db' => $db,
            'tenant_email' => $correo,
            'es_demo' => false,
            'es_api' => true,
        ];

        return $conn;
    }

    /**
     * Resuelve la BD de la cuenta con la misma prioridad que Includes/config.php:
     * 1) el correo registrado en tenants.json; 2) la primera parte del dominio
     * (ej. "softwarescobedo" en softwarescobedo.com.mx) para cuentas heredadas.
     *
     * @return array{0: string, 1: string|null} [clave en tenants.json, nombre de la BD]
     */
    private function resolverTenant(string $correo): array
    {
        $mapa = $this->tenantManager->leerMapaTenants();
        if ($correo !== '' && !empty($mapa[$correo]) && is_string($mapa[$correo])) {
            return [$correo, $mapa[$correo]];
        }

        $hostSinPuerto = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
        $claveHost = explode('.', $hostSinPuerto)[0] ?? '';
        if ($claveHost !== '' && !empty($mapa[$claveHost]) && is_string($mapa[$claveHost])) {
            return [$claveHost, $mapa[$claveHost]];
        }

        return ['', null];
    }

    /**
     * Obtiene el token del encabezado `Authorization: Bearer ...` (o `X-Sonia-Token` como respaldo).
     */
    private static function leerTokenPeticion(): ?string
    {
        $cabecera = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if ($cabecera === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $nombre => $valor) {
                if (strcasecmp($nombre, 'Authorization') === 0) {
                    $cabecera = (string) $valor;
                    break;
                }
            }
        }

        if (preg_match('/^Bearer\s+(\S+)$/i', trim($cabecera), $m)) {
            return $m[1];
        }

        $alterno = trim((string) ($_SERVER['HTTP_X_SONIA_TOKEN'] ?? ''));
        return $alterno !== '' ? $alterno : null;
    }

    /**
     * Huella corta del hash bcrypt para invalidar tokens al cambiar la contraseña.
     */
    private static function huellaPassword(string $hash): string
    {
        return substr(hash_hmac('sha256', $hash, self::secreto()), 0, 24);
    }

    /**
     * Firma un arreglo como `base64url(json).base64url(hmac)`.
     *
     * @param array<string, mixed> $datos
     */
    private static function firmar(array $datos): string
    {
        $cuerpo = self::b64(json_encode($datos, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        return $cuerpo . '.' . self::b64(hash_hmac('sha256', $cuerpo, self::secreto(), true));
    }

    /**
     * Verifica la firma en tiempo constante y devuelve los datos del token.
     *
     * @return array<string, mixed>|null
     */
    private static function verificarFirma(string $token): ?array
    {
        $partes = explode('.', $token);
        if (count($partes) !== 2) {
            return null;
        }

        $esperada = self::b64(hash_hmac('sha256', $partes[0], self::secreto(), true));
        if (!hash_equals($esperada, $partes[1])) {
            return null;
        }

        $json = base64_decode(strtr($partes[0], '-_', '+/'), true);
        $datos = $json !== false ? json_decode($json, true) : null;
        return is_array($datos) ? $datos : null;
    }

    /**
     * Lee el secreto de firma desde .env. Si falta o es corto, la API no puede operar.
     */
    private static function secreto(): string
    {
        $secreto = (string) (getenv('SONIA_API_SECRET') ?: '');
        if (strlen($secreto) < 32) {
            throw new RuntimeException('SONIA_API_SECRET no está configurado en .env (mínimo 32 caracteres).');
        }
        return $secreto;
    }

    private static function b64(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    /**
     * @return array<string, mixed>
     */
    private function respuestaBloqueo(int $segundos): array
    {
        $minutos = max(1, (int) ceil($segundos / 60));
        return [
            'ok' => false,
            'http_code' => 429,
            'bloqueado' => true,
            'segundos_restantes' => $segundos,
            'mensaje' => "Demasiados intentos fallidos. Intenta de nuevo en {$minutos} minuto(s).",
        ];
    }
}
