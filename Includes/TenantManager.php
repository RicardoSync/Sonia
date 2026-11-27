<?php
/**
 * Archivo: Includes/TenantManager.php
 * Tipo: Helper de Gestión Multi-Tenant y Aprovisionamiento de Bases de Datos
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Centraliza la lectura y actualización atómica de `Includes/tenants.json`
 * (mapeo entre correo electrónico y base de datos del tenant), la administración
 * de registros pendientes de verificación por correo (expiración máxima de 5 minutos)
 * y la creación automática de nuevas bases de datos MySQL con su esquema completo
 * y su usuario administrador único.
 */

class TenantManager
{
    /** @var int Tiempo máximo de vigencia del enlace de validación (5 minutos = 300 s) */
    public const EXPIRACION_TOKEN_SEG = 300;

    /** @var string Ruta del archivo de mapeo de tenants */
    private string $tenantsFile;

    /** @var string Ruta del archivo de registros pendientes de validación */
    private string $pendingFile;

    /**
     * Constructor de TenantManager.
     */
    public function __construct()
    {
        $this->tenantsFile = __DIR__ . '/tenants.json';
        $this->pendingFile = __DIR__ . '/pending_registrations.json';
    }

    /**
     * Normaliza un correo o clave de tenant a minúsculas sin espacios.
     *
     * @param string $clave Correo o identificador
     * @return string
     */
    public static function normalizarClave(string $clave): string
    {
        return strtolower(trim($clave));
    }

    /**
     * Lee el mapa completo de `Includes/tenants.json`.
     *
     * @return array<string, string>
     */
    public function leerMapaTenants(): array
    {
        if (!file_exists($this->tenantsFile)) {
            return [];
        }
        $contenido = @file_get_contents($this->tenantsFile);
        if ($contenido === false || trim($contenido) === '') {
            return [];
        }
        $data = json_decode($contenido, true);
        return is_array($data) ? $data : [];
    }

    /**
     * Guarda el mapa actualizado en `Includes/tenants.json` con bloqueo exclusivo.
     *
     * @param array<string, string> $mapa Mapa clave => base de datos
     * @return bool
     */
    public function guardarMapaTenants(array $mapa): bool
    {
        $json = json_encode($mapa, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }
        return @file_put_contents($this->tenantsFile, $json . "\n", LOCK_EX) !== false;
    }

    /**
     * Busca la base de datos asignada a un correo electrónico en `tenants.json`.
     *
     * @param string $correo Correo electrónico del usuario
     * @return string|null Nombre de la BD o null si no está registrado
     */
    public function obtenerDbPorCorreo(string $correo): ?string
    {
        $clave = self::normalizarClave($correo);
        if ($clave === '') {
            return null;
        }
        $mapa = $this->leerMapaTenants();
        return isset($mapa[$clave]) && is_string($mapa[$clave]) && $mapa[$clave] !== ''
            ? $mapa[$clave]
            : null;
    }

    /**
     * Verifica si una base de datos pertenece a algún tenant registrado en `tenants.json`.
     *
     * @param string $dbName Nombre de la base de datos
     * @return bool
     */
    public function esDbRegistrada(string $dbName): bool
    {
        if ($dbName === '') {
            return false;
        }
        $mapa = $this->leerMapaTenants();
        return in_array($dbName, array_values($mapa), true);
    }

    /**
     * Crea o reemplaza una solicitud pendiente de verificación por correo (válida por 5 minutos).
     *
     * @param string $correo        Correo electrónico válido
     * @param string $passwordPlano Contraseña en texto plano (se cifra inmediatamente con bcrypt)
     * @return array{ok: bool, token?: string, expires_at?: int, mensaje?: string}
     */
    public function crearRegistroPendiente(string $correo, string $passwordPlano): array
    {
        $correoNorm = self::normalizarClave($correo);
        $ahora = time();
        $expiraEn = $ahora + self::EXPIRACION_TOKEN_SEG;
        $token = bin2hex(random_bytes(32));
        $passwordHash = password_hash($passwordPlano, PASSWORD_BCRYPT);

        $pendientes = $this->leerPendientesLimpios($ahora);

        // Eliminar tokens previos del mismo correo para que solo quede vigente el último
        foreach ($pendientes as $tk => $item) {
            if (($item['email'] ?? '') === $correoNorm) {
                unset($pendientes[$tk]);
            }
        }

        $pendientes[$token] = [
            'email' => $correoNorm,
            'password_hash' => $passwordHash,
            'created_at' => $ahora,
            'expires_at' => $expiraEn,
        ];

        if (!$this->guardarPendientes($pendientes)) {
            return [
                'ok' => false,
                'mensaje' => 'No se pudo guardar la solicitud de registro. Verifica los permisos del servidor.',
            ];
        }

        return [
            'ok' => true,
            'token' => $token,
            'expires_at' => $expiraEn,
        ];
    }

    /**
     * Valida y consume un token de verificación (siempre que no exceda los 5 minutos),
     * crea la base de datos del nuevo tenant y registra el mapeo en `Includes/tenants.json`.
     *
     * @param string $token Token recibido por URL
     * @param string $host  Host MySQL
     * @param string $user  Usuario MySQL con privilegio CREATE
     * @param string $pass  Contraseña MySQL
     * @return array{ok: bool, email?: string, db?: string, mensaje: string}
     */
    public function validarYProvisionarCuenta(string $token, string $host, string $user, string $pass): array
    {
        $tokenNorm = trim($token);
        if ($tokenNorm === '' || !preg_match('/^[a-f0-9]{64}$/', $tokenNorm)) {
            return [
                'ok' => false,
                'mensaje' => 'El enlace de validación no es válido.',
            ];
        }

        $ahora = time();
        $todos = $this->leerPendientesCrudos();

        if (!isset($todos[$tokenNorm])) {
            return [
                'ok' => false,
                'mensaje' => 'El enlace de validación ya fue utilizado o no existe.',
            ];
        }

        $registro = $todos[$tokenNorm];
        $expiraEn = (int) ($registro['expires_at'] ?? 0);

        if ($ahora > $expiraEn) {
            unset($todos[$tokenNorm]);
            $this->guardarPendientes($this->depurarExpirados($todos, $ahora));
            return [
                'ok' => false,
                'mensaje' => 'El enlace de validación expiró (vigencia máxima de 5 minutos). Por favor crea tu cuenta nuevamente.',
            ];
        }

        $correo = self::normalizarClave((string) ($registro['email'] ?? ''));
        $passwordHash = (string) ($registro['password_hash'] ?? '');

        if ($correo === '' || $passwordHash === '') {
            unset($todos[$tokenNorm]);
            $this->guardarPendientes($todos);
            return [
                'ok' => false,
                'mensaje' => 'Los datos de registro están incompletos. Solicita una nueva cuenta.',
            ];
        }

        $mapa = $this->leerMapaTenants();
        if (isset($mapa[$correo])) {
            unset($todos[$tokenNorm]);
            $this->guardarPendientes($todos);
            return [
                'ok' => false,
                'mensaje' => 'Este correo electrónico ya cuenta con una cuenta validada. Ya puedes iniciar sesión.',
            ];
        }

        // Aprovisionar nueva base de datos en el servidor MySQL
        $resultadoBd = $this->crearBaseDatosTenant($host, $user, $pass, $correo, $passwordHash, $mapa);
        if (!$resultadoBd['ok']) {
            return [
                'ok' => false,
                'mensaje' => $resultadoBd['mensaje'],
            ];
        }

        $dbName = $resultadoBd['db'];
        $mapa[$correo] = $dbName;

        if (!$this->guardarMapaTenants($mapa)) {
            // Revertir la BD creada si no se pudo escribir tenants.json
            $this->eliminarBaseDatosSilencioso($host, $user, $pass, $dbName);
            return [
                'ok' => false,
                'mensaje' => 'No se pudo actualizar Includes/tenants.json. Verifica permisos de escritura.',
            ];
        }

        // Consumir token solo cuando todo el aprovisionamiento fue exitoso
        unset($todos[$tokenNorm]);
        $this->guardarPendientes($this->depurarExpirados($todos, $ahora));

        return [
            'ok' => true,
            'email' => $correo,
            'db' => $dbName,
            'mensaje' => '¡Tu cuenta ha sido validada y tu espacio de trabajo en Sonia está listo! Ya puedes iniciar sesión.',
        ];
    }

    /**
     * Genera un nombre de base de datos MySQL válido, seguro y único a partir del correo.
     *
     * @param string                $correo        Correo electrónico del tenant
     * @param array<string, string> $mapaExistente Mapa actual de tenants.json
     * @param mysqli                $serverConn    Conexión al servidor MySQL
     * @return string
     */
    private function generarNombreBaseDatos(string $correo, array $mapaExistente, mysqli $serverConn): string
    {
        $slug = preg_replace('/[^a-z0-9]+/', '_', strtolower($correo)) ?? 'tenant';
        $slug = trim($slug, '_');
        if ($slug === '') {
            $slug = 'cuenta';
        }
        // MySQL permite máximo 64 caracteres para nombres de BD
        $slugCorto = substr($slug, 0, 36);
        $usadas = array_values($mapaExistente);

        for ($i = 0; $i < 10; $i++) {
            $sufijo = bin2hex(random_bytes(3));
            $candidato = 'sonia_' . $slugCorto . '_' . $sufijo;
            if (in_array($candidato, $usadas, true)) {
                continue;
            }
            $escaped = $serverConn->real_escape_string($candidato);
            $res = $serverConn->query("SHOW DATABASES LIKE '{$escaped}'");
            if ($res && $res->num_rows === 0) {
                $res->free();
                return $candidato;
            }
            if ($res) {
                $res->free();
            }
        }

        return 'sonia_' . bin2hex(random_bytes(8));
    }

    /**
     * Crea la base de datos del tenant, inicializa todas las tablas de Sonia
     * e inserta el único usuario administrador y la fila inicial de `empresa`.
     *
     * @param string                $host          Host MySQL
     * @param string                $user          Usuario MySQL
     * @param string                $pass          Contraseña MySQL
     * @param string                $correo        Correo del propietario
     * @param string                $passwordHash  Hash bcrypt de la contraseña
     * @param array<string, string> $mapaExistente Mapa actual de tenants
     * @return array{ok: bool, db?: string, mensaje: string}
     */
    private function crearBaseDatosTenant(
        string $host,
        string $user,
        string $pass,
        string $correo,
        string $passwordHash,
        array $mapaExistente
    ): array {
        $conn = @new mysqli($host, $user, $pass);
        if ($conn->connect_error) {
            error_log('TenantManager conexión MySQL fallida: ' . $conn->connect_error);
            return [
                'ok' => false,
                'mensaje' => 'No se pudo conectar al servidor de base de datos para crear tu cuenta.',
            ];
        }

        $conn->set_charset('utf8mb4');
        $dbName = $this->generarNombreBaseDatos($correo, $mapaExistente, $conn);

        if (!$conn->query("CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
            error_log("TenantManager error CREATE DATABASE {$dbName}: " . $conn->error);
            $conn->close();
            return [
                'ok' => false,
                'mensaje' => 'No se pudo crear la base de datos para tu cuenta en el servidor.',
            ];
        }

        if (!$conn->select_db($dbName)) {
            $conn->query("DROP DATABASE IF EXISTS `{$dbName}`");
            $conn->close();
            return [
                'ok' => false,
                'mensaje' => 'No se pudo seleccionar la base de datos recién creada.',
            ];
        }

        $sentencias = $this->obtenerSentenciasEsquema();
        foreach ($sentencias as $sql) {
            if (!$conn->query($sql)) {
                error_log("TenantManager error creando tabla en {$dbName}: " . $conn->error);
                $conn->query("DROP DATABASE IF EXISTS `{$dbName}`");
                $conn->close();
                return [
                    'ok' => false,
                    'mensaje' => 'Ocurrió un error al inicializar las tablas de tu espacio de trabajo.',
                ];
            }
        }

        // Nombre inicial amigable a partir del correo
        $parteLocal = explode('@', $correo)[0] ?? 'Administrador';
        $nombreInicial = ucwords(str_replace(['.', '_', '-'], ' ', $parteLocal));
        $nombreInicial = mb_substr(trim($nombreInicial) !== '' ? $nombreInicial : 'Administrador', 0, 150, 'UTF-8');

        // Insertar el usuario administrador único de esta BD
        $stmtUsr = $conn->prepare(
            "INSERT INTO usuarios (nombre, usuario, password, rol, estado) VALUES (?, ?, ?, 'admin', 1)"
        );
        if (!$stmtUsr) {
            $conn->query("DROP DATABASE IF EXISTS `{$dbName}`");
            $conn->close();
            return ['ok' => false, 'mensaje' => 'Error al registrar el usuario inicial de la cuenta.'];
        }
        $stmtUsr->bind_param('sss', $nombreInicial, $correo, $passwordHash);
        $okUsr = $stmtUsr->execute();
        $stmtUsr->close();

        if (!$okUsr) {
            $conn->query("DROP DATABASE IF EXISTS `{$dbName}`");
            $conn->close();
            return ['ok' => false, 'mensaje' => 'No se pudo guardar el usuario administrador en la base de datos.'];
        }

        // Insertar registro base en tabla empresa para evitar pantalla vacía al primer ingreso
        $stmtEmp = $conn->prepare(
            "INSERT INTO empresa (nombre, rfc, direccion, telefono, correo, ruta_logotipo) VALUES (?, ?, ?, ?, ?, ?)"
        );
        if ($stmtEmp) {
            $empNombre = 'Mi Empresa';
            $empRfc = 'XAXX010101000';
            $empDir = 'Dirección pendiente de configurar';
            $empTel = '0000000000';
            $empLogo = 'assets/img/logo.png';
            $stmtEmp->bind_param('ssssss', $empNombre, $empRfc, $empDir, $empTel, $correo, $empLogo);
            $stmtEmp->execute();
            $stmtEmp->close();
        }

        $conn->close();

        return [
            'ok' => true,
            'db' => $dbName,
            'mensaje' => 'Base de datos creada correctamente.',
        ];
    }

    /**
     * Elimina una base de datos en caso de rollback tras un error posterior.
     *
     * @param string $host   Host MySQL
     * @param string $user   Usuario MySQL
     * @param string $pass   Contraseña MySQL
     * @param string $dbName Nombre de BD
     * @return void
     */
    private function eliminarBaseDatosSilencioso(string $host, string $user, string $pass, string $dbName): void
    {
        if (!preg_match('/^[a-z0-9_]+$/', $dbName)) {
            return;
        }
        $conn = @new mysqli($host, $user, $pass);
        if (!$conn->connect_error) {
            $conn->query("DROP DATABASE IF EXISTS `{$dbName}`");
            $conn->close();
        }
    }

    /**
     * Devuelve el conjunto de sentencias DDL para inicializar una BD tenant limpia de Sonia.
     *
     * @return array<int, string>
     */
    private function obtenerSentenciasEsquema(): array
    {
        return [
            "CREATE TABLE IF NOT EXISTS empresa (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(150) NOT NULL,
                rfc VARCHAR(20) NOT NULL,
                direccion TEXT NOT NULL,
                telefono VARCHAR(20) NOT NULL,
                correo VARCHAR(100) NOT NULL,
                ruta_logotipo VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS clientes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(150) NOT NULL,
                telefono VARCHAR(20) NOT NULL,
                correo VARCHAR(100) DEFAULT NULL,
                direccion TEXT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS presupuestos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                folio VARCHAR(50) NOT NULL UNIQUE,
                cliente_id INT NOT NULL,
                fecha DATE NOT NULL,
                validez_dias INT DEFAULT 15,
                estado ENUM('pendiente', 'aprobado', 'rechazado', 'pagado') DEFAULT 'pendiente',
                subtotal DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                impuesto DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                total DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                observaciones TEXT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS productos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                codigo VARCHAR(50) NOT NULL UNIQUE,
                nombre VARCHAR(150) NOT NULL,
                descripcion TEXT DEFAULT NULL,
                tipo ENUM('producto', 'servicio') DEFAULT 'servicio',
                unidad VARCHAR(30) DEFAULT 'Servicio',
                precio DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                estado TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS presupuesto_detalles (
                id INT AUTO_INCREMENT PRIMARY KEY,
                presupuesto_id INT NOT NULL,
                producto_id INT DEFAULT NULL,
                cantidad INT NOT NULL DEFAULT 1,
                descripcion TEXT NOT NULL,
                precio_unitario DECIMAL(10, 2) NOT NULL,
                subtotal DECIMAL(10, 2) NOT NULL,
                FOREIGN KEY (presupuesto_id) REFERENCES presupuestos(id) ON DELETE CASCADE,
                FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS usuarios (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(150) NOT NULL,
                usuario VARCHAR(150) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                rol ENUM('admin', 'vendedor') NOT NULL DEFAULT 'admin',
                estado TINYINT(1) NOT NULL DEFAULT 1,
                ultimo_login DATETIME DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS login_intentos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ip VARCHAR(45) NOT NULL,
                usuario_intento VARCHAR(150) NOT NULL DEFAULT '',
                motivo VARCHAR(50) NOT NULL DEFAULT 'credenciales',
                exitoso TINYINT(1) NOT NULL DEFAULT 0,
                user_agent VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_login_ip_fecha (ip, created_at),
                INDEX idx_login_usr_fecha (usuario_intento, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS presupuesto_pagos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                folio_recibo VARCHAR(50) NOT NULL UNIQUE,
                presupuesto_id INT NOT NULL,
                usuario_id INT DEFAULT NULL,
                fecha_pago DATE NOT NULL,
                monto DECIMAL(10, 2) NOT NULL,
                periodicidad ENUM('semanal', 'quincenal', 'mensual') NOT NULL DEFAULT 'mensual',
                metodo_pago VARCHAR(50) NOT NULL DEFAULT 'Efectivo',
                referencia VARCHAR(100) DEFAULT NULL,
                notas TEXT DEFAULT NULL,
                saldo_anterior DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                saldo_restante DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (presupuesto_id) REFERENCES presupuestos(id) ON DELETE CASCADE,
                FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
                INDEX idx_pagos_presupuesto (presupuesto_id),
                INDEX idx_pagos_fecha (fecha_pago)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];
    }

    /**
     * Lee el archivo de registros pendientes sin filtrar expirados.
     *
     * @return array<string, array<string, mixed>>
     */
    private function leerPendientesCrudos(): array
    {
        if (!file_exists($this->pendingFile)) {
            return [];
        }
        $raw = @file_get_contents($this->pendingFile);
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    /**
     * Lee los registros pendientes eliminando automáticamente los ya vencidos.
     *
     * @param int $ahora Timestamp actual
     * @return array<string, array<string, mixed>>
     */
    private function leerPendientesLimpios(int $ahora): array
    {
        return $this->depurarExpirados($this->leerPendientesCrudos(), $ahora);
    }

    /**
     * Filtra los tokens cuyo `expires_at` sea menor al timestamp actual.
     *
     * @param array<string, array<string, mixed>> $pendientes Lista de tokens
     * @param int                                 $ahora      Timestamp actual
     * @return array<string, array<string, mixed>>
     */
    private function depurarExpirados(array $pendientes, int $ahora): array
    {
        return array_filter(
            $pendientes,
            static fn($item) => is_array($item) && (int) ($item['expires_at'] ?? 0) >= $ahora
        );
    }

    /**
     * Persiste la lista de registros pendientes en disco con bloqueo exclusivo.
     *
     * @param array<string, array<string, mixed>> $pendientes Lista de tokens
     * @return bool
     */
    private function guardarPendientes(array $pendientes): bool
    {
        $json = json_encode($pendientes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return false;
        }
        return @file_put_contents($this->pendingFile, $json . "\n", LOCK_EX) !== false;
    }
}

