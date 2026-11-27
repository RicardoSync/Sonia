<?php
/**
 * Archivo: UsuarioDAO.php
 * Tipo: Data Access Object (DAO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Capa de acceso a datos para las tablas `usuarios` y `login_intentos`.
 * Proporciona operaciones CRUD seguras con contraseñas cifradas mediante bcrypt,
 * filtrado por rango de fechas de alta, búsqueda por usuario para autenticación
 * y control persistente de intentos fallidos contra ataques de fuerza bruta y honeypot.
 */

require_once __DIR__ . '/../DTO/UsuarioDTO.php';

class UsuarioDAO
{
    /** @var mysqli Conexión activa MySQLi proveniente de Includes/config.php */
    private mysqli $db;

    /**
     * Constructor de UsuarioDAO.
     *
     * @param mysqli $conexion Conexión activa a la base de datos
     */
    public function __construct(mysqli $conexion)
    {
        $this->db = $conexion;
    }

    /**
     * Lista todos los usuarios registrados aplicando filtros opcionales por rango de fechas y rol.
     *
     * @param string|null $fechaInicio Fecha inicial YYYY-MM-DD sobre created_at
     * @param string|null $fechaFin    Fecha final YYYY-MM-DD sobre created_at
     * @param string|null $rol         Filtro opcional por rol ('admin' | 'vendedor')
     * @return UsuarioDTO[]
     */
    public function listar(?string $fechaInicio = null, ?string $fechaFin = null, ?string $rol = null): array
    {
        $sql = "SELECT id, nombre, usuario, rol, estado, ultimo_login, created_at
                FROM usuarios
                WHERE 1=1";

        $types = '';
        $params = [];

        if (!empty($fechaInicio)) {
            $sql .= " AND DATE(created_at) >= ?";
            $types .= 's';
            $params[] = $fechaInicio;
        }

        if (!empty($fechaFin)) {
            $sql .= " AND DATE(created_at) <= ?";
            $types .= 's';
            $params[] = $fechaFin;
        }

        if (!empty($rol) && in_array($rol, UsuarioDTO::ROLES_VALIDOS, true)) {
            $sql .= " AND rol = ?";
            $types .= 's';
            $params[] = $rol;
        }

        $sql .= " ORDER BY id DESC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $res = $stmt->get_result();

        $usuarios = [];
        while ($row = $res->fetch_assoc()) {
            $usuarios[] = UsuarioDTO::fromArray($row);
        }

        $stmt->close();
        return $usuarios;
    }

    /**
     * Obtiene un usuario por su ID primario (sin exponer hash en toArray).
     *
     * @param int $id ID del usuario
     * @return UsuarioDTO|null
     */
    public function obtenerPorId(int $id): ?UsuarioDTO
    {
        $sql = "SELECT id, nombre, usuario, password, rol, estado, ultimo_login, created_at
                FROM usuarios
                WHERE id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row ? UsuarioDTO::fromArray($row) : null;
    }

    /**
     * Busca un usuario por su identificador `usuario` (incluyendo hash de contraseña)
     * para validación de credenciales durante el inicio de sesión.
     *
     * @param string $usuario Identificador de login
     * @return UsuarioDTO|null
     */
    public function obtenerPorLogin(string $usuario): ?UsuarioDTO
    {
        $usuarioNorm = strtolower(trim($usuario));
        $sql = "SELECT id, nombre, usuario, password, rol, estado, ultimo_login, created_at
                FROM usuarios
                WHERE usuario = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('s', $usuarioNorm);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row ? UsuarioDTO::fromArray($row) : null;
    }

    /**
     * Verifica si un nombre de usuario ya existe en otro registro distinto al ID indicado.
     *
     * @param string   $usuario   Nombre de usuario a validar
     * @param int|null $excluirId ID a excluir en edición
     * @return bool True si ya está ocupado
     */
    public function existeUsuario(string $usuario, ?int $excluirId = null): bool
    {
        $usuarioNorm = strtolower(trim($usuario));
        if ($excluirId !== null) {
            $sql = "SELECT id FROM usuarios WHERE usuario = ? AND id <> ? LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('si', $usuarioNorm, $excluirId);
        } else {
            $sql = "SELECT id FROM usuarios WHERE usuario = ? LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('s', $usuarioNorm);
        }

        $stmt->execute();
        $existe = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $existe;
    }

    /**
     * Cuenta el total de usuarios registrados en la base de datos del tenant actual.
     *
     * @return int Cantidad total de registros en `usuarios`
     */
    public function contarTotal(): int
    {
        $res = $this->db->query("SELECT COUNT(*) AS c FROM usuarios");
        if (!$res) {
            return 0;
        }
        $row = $res->fetch_assoc();
        $res->free();
        return (int) ($row['c'] ?? 0);
    }

    /**
     * Actualiza únicamente la contraseña cifrada (bcrypt) de un usuario existente.
     *
     * @param int    $id            ID del usuario
     * @param string $passwordPlano Nueva contraseña en texto plano
     * @return bool True si se actualizó correctamente
     */
    public function actualizarPassword(int $id, string $passwordPlano): bool
    {
        if ($id <= 0 || $passwordPlano === '') {
            return false;
        }

        $hash = password_hash($passwordPlano, PASSWORD_BCRYPT);
        $sql = "UPDATE usuarios SET password = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('si', $hash, $id);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Cuenta cuántos usuarios administradores activos existen actualmente.
     * Se utiliza para impedir desactivar o borrar al último administrador del sistema.
     *
     * @param int|null $excluirId ID opcional a excluir del conteo
     * @return int Cantidad de administradores activos
     */
    public function contarAdminsActivos(?int $excluirId = null): int
    {
        if ($excluirId !== null) {
            $sql = "SELECT COUNT(*) AS c FROM usuarios WHERE rol = 'admin' AND estado = 1 AND id <> ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('i', $excluirId);
        } else {
            $sql = "SELECT COUNT(*) AS c FROM usuarios WHERE rol = 'admin' AND estado = 1";
            $stmt = $this->db->prepare($sql);
        }

        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return (int) ($row['c'] ?? 0);
    }

    /**
     * Crea un nuevo usuario cifrando su contraseña con PASSWORD_BCRYPT.
     *
     * @param UsuarioDTO $dto Datos del usuario con contraseña en texto plano
     * @return int|false ID autogenerado o false si ocurre error
     */
    public function crear(UsuarioDTO $dto): int|false
    {
        if ($dto->getPassword() === null || $dto->getPassword() === '') {
            return false;
        }

        $hash = password_hash($dto->getPassword(), PASSWORD_BCRYPT);

        $sql = "INSERT INTO usuarios (nombre, usuario, password, rol, estado)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $nombre = $dto->getNombre();
        $usuario = $dto->getUsuario();
        $rol = $dto->getRol();
        $estado = $dto->getEstado();

        $stmt->bind_param('ssssi', $nombre, $usuario, $hash, $rol, $estado);
        $ok = $stmt->execute();
        $insertId = $ok ? (int) $this->db->insert_id : false;
        $stmt->close();

        if ($insertId !== false) {
            $dto->setId($insertId);
        }

        return $insertId;
    }

    /**
     * Actualiza los datos de un usuario existente.
     * Si `$dto->getPassword()` contiene valor, actualiza también el hash bcrypt;
     * si es null o vacío, conserva la contraseña actual sin cambios.
     *
     * @param UsuarioDTO $dto Datos actualizados del usuario
     * @return bool True si se actualizó correctamente
     */
    public function actualizar(UsuarioDTO $dto): bool
    {
        if ($dto->getId() === null) {
            return false;
        }

        $id = $dto->getId();
        $nombre = $dto->getNombre();
        $usuario = $dto->getUsuario();
        $rol = $dto->getRol();
        $estado = $dto->getEstado();

        if ($dto->getPassword() !== null && $dto->getPassword() !== '') {
            $hash = password_hash($dto->getPassword(), PASSWORD_BCRYPT);
            $sql = "UPDATE usuarios
                    SET nombre = ?, usuario = ?, password = ?, rol = ?, estado = ?
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param('ssssii', $nombre, $usuario, $hash, $rol, $estado, $id);
        } else {
            $sql = "UPDATE usuarios
                    SET nombre = ?, usuario = ?, rol = ?, estado = ?
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param('sssii', $nombre, $usuario, $rol, $estado, $id);
        }

        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Elimina un usuario por su ID.
     *
     * @param int $id ID del usuario
     * @return bool True si el registro fue eliminado
     */
    public function eliminar(int $id): bool
    {
        $sql = "DELETE FROM usuarios WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        return $ok && $affected > 0;
    }

    /**
     * Actualiza la fecha y hora del último acceso exitoso de un usuario.
     *
     * @param int $id ID del usuario autenticado
     * @return void
     */
    public function registrarUltimoLogin(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
        }
    }

    /**
     * Registra un intento de inicio de sesión (exitoso, fallido o bloqueado por honeypot/bot)
     * en la bitácora `login_intentos`.
     *
     * @param string $ip             Dirección IP del cliente
     * @param string $usuarioIntento Nombre de usuario enviado
     * @param bool   $exitoso        True si autenticó correctamente
     * @param string $motivo         'ok', 'credenciales', 'honeypot', 'tiempo_bot', 'csrf', 'inactivo'
     * @return void
     */
    public function registrarIntentoLogin(
        string $ip,
        string $usuarioIntento,
        bool $exitoso,
        string $motivo = 'credenciales'
    ): void {
        $usuarioNorm = mb_substr(strtolower(trim($usuarioIntento)), 0, 100, 'UTF-8');
        $ua = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255, 'UTF-8');
        $exInt = $exitoso ? 1 : 0;

        $sql = "INSERT INTO login_intentos (ip, usuario_intento, motivo, exitoso, user_agent)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('sssis', $ip, $usuarioNorm, $motivo, $exInt, $ua);
            $stmt->execute();
            $stmt->close();
        }
    }

    /**
     * Evalúa si una IP o cuenta de usuario se encuentra temporalmente bloqueada por exceso
     * de intentos fallidos o activación de trampas honeypot dentro de la ventana de observación.
     *
     * @param string $ip             IP del cliente
     * @param string $usuarioIntento Usuario que intenta acceder
     * @param int    $ventanaMinutos Minutos de ventana (por defecto 15 min)
     * @param int    $maxIntentos    Máximo de fallos permitidos (por defecto 5)
     * @return array{bloqueado: bool, segundos_restantes: int, intentos: int}
     */
    public function verificarBloqueoFuerzaBruta(
        string $ip,
        string $usuarioIntento = '',
        int $ventanaMinutos = 15,
        int $maxIntentos = 5
    ): array {
        $usuarioNorm = strtolower(trim($usuarioIntento));

        // Limpieza ligera ocasional de registros antiguos (> 7 días)
        if (random_int(1, 25) === 1) {
            $this->db->query("DELETE FROM login_intentos WHERE created_at < (NOW() - INTERVAL 7 DAY)");
        }

        // Contar fallos por IP (los disparos de honeypot pesan doble penalización)
        $sqlIp = "SELECT
                    SUM(CASE WHEN motivo IN ('honeypot', 'tiempo_bot') THEN 2 ELSE 1 END) AS puntaje,
                    MAX(UNIX_TIMESTAMP(created_at)) AS ultimo_ts
                  FROM login_intentos
                  WHERE ip = ?
                    AND exitoso = 0
                    AND created_at >= (NOW() - INTERVAL ? MINUTE)";

        $puntajeIp = 0;
        $ultimoTsIp = 0;
        $stmtIp = $this->db->prepare($sqlIp);
        if ($stmtIp) {
            $stmtIp->bind_param('si', $ip, $ventanaMinutos);
            $stmtIp->execute();
            if ($r = $stmtIp->get_result()->fetch_assoc()) {
                $puntajeIp = (int) ($r['puntaje'] ?? 0);
                $ultimoTsIp = (int) ($r['ultimo_ts'] ?? 0);
            }
            $stmtIp->close();
        }

        // Contar fallos por nombre de usuario específico (protege contra ataques distribuidos)
        $puntajeUsr = 0;
        $ultimoTsUsr = 0;
        if ($usuarioNorm !== '') {
            $sqlUsr = "SELECT COUNT(*) AS fallos, MAX(UNIX_TIMESTAMP(created_at)) AS ultimo_ts
                       FROM login_intentos
                       WHERE usuario_intento = ?
                         AND exitoso = 0
                         AND created_at >= (NOW() - INTERVAL ? MINUTE)";
            $stmtUsr = $this->db->prepare($sqlUsr);
            if ($stmtUsr) {
                $stmtUsr->bind_param('si', $usuarioNorm, $ventanaMinutos);
                $stmtUsr->execute();
                if ($r = $stmtUsr->get_result()->fetch_assoc()) {
                    $puntajeUsr = (int) ($r['fallos'] ?? 0);
                    $ultimoTsUsr = (int) ($r['ultimo_ts'] ?? 0);
                }
                $stmtUsr->close();
            }
        }

        $intentosEfectivos = max($puntajeIp, $puntajeUsr);
        if ($intentosEfectivos >= $maxIntentos) {
            $ultimoFallo = max($ultimoTsIp, $ultimoTsUsr);
            $expiraEn = ($ultimoFallo + ($ventanaMinutos * 60)) - time();
            return [
                'bloqueado' => $expiraEn > 0,
                'segundos_restantes' => max(1, $expiraEn),
                'intentos' => $intentosEfectivos,
            ];
        }

        return [
            'bloqueado' => false,
            'segundos_restantes' => 0,
            'intentos' => $intentosEfectivos,
        ];
    }

    /**
     * Limpia los intentos fallidos recientes de la IP y usuario tras un inicio de sesión legítimo.
     *
     * @param string $ip      Dirección IP
     * @param string $usuario Nombre de usuario autenticado
     * @return void
     */
    public function limpiarFallosRecientes(string $ip, string $usuario): void
    {
        $usuarioNorm = strtolower(trim($usuario));
        $sql = "DELETE FROM login_intentos
                WHERE exitoso = 0
                  AND (ip = ? OR usuario_intento = ?)
                  AND created_at >= (NOW() - INTERVAL 30 MINUTE)";
        $stmt = $this->db->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('ss', $ip, $usuarioNorm);
            $stmt->execute();
            $stmt->close();
        }
    }
}

