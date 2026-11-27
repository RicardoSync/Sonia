<?php
/**
 * Archivo: DAO/AdminwispApiDAO.php
 * Tipo: Data Access Object (DAO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Capa de acceso a datos para `api_adminwisp` (limitada estrictamente a 1 solo registro con `id = 1`).
 * Incluye auto-creación idempotente de la tabla para bases de datos ya existentes.
 */

require_once __DIR__ . '/../DTO/AdminwispApiDTO.php';

class AdminwispApiDAO
{
    /** @var mysqli Conexión activa MySQLi */
    private mysqli $db;

    public function __construct(mysqli $conexion)
    {
        $this->db = $conexion;
        $this->asegurarTabla();
    }

    /**
     * Garantiza que la tabla `api_adminwisp` exista en la base de datos del tenant actual.
     */
    private function asegurarTabla(): void
    {
        static $verificado = [];
        $resDb = $this->db->query("SELECT DATABASE() AS db_actual");
        $dbKey = $resDb ? (string) (($resDb->fetch_assoc()['db_actual'] ?? 'default')) : 'default';
        if ($resDb) {
            $resDb->free();
        }
        if (isset($verificado[$dbKey])) {
            return;
        }
        $verificado[$dbKey] = true;

        $this->db->query(
            "CREATE TABLE IF NOT EXISTS api_adminwisp (
                id INT PRIMARY KEY DEFAULT 1,
                endpoint VARCHAR(255) NOT NULL,
                token VARCHAR(255) NOT NULL,
                subdominio VARCHAR(100) NOT NULL,
                id_usuario_admin INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    /**
     * Obtiene la configuración única (id = 1) o null si aún no ha sido creada.
     *
     * @return AdminwispApiDTO|null
     */
    public function obtener(): ?AdminwispApiDTO
    {
        $sql = "SELECT id, endpoint, token, subdominio, id_usuario_admin, created_at, updated_at
                FROM api_adminwisp
                WHERE id = 1
                LIMIT 1";
        $res = $this->db->query($sql);
        if (!$res) {
            return null;
        }
        $row = $res->fetch_assoc();
        $res->free();

        return $row ? AdminwispApiDTO::fromArray($row) : null;
    }

    /**
     * Crea el registro único (`id = 1`). Falla si ya existe.
     *
     * @param AdminwispApiDTO $dto Datos de configuración
     * @return bool
     */
    public function crear(AdminwispApiDTO $dto): bool
    {
        if ($this->obtener() !== null) {
            return false;
        }

        $sql = "INSERT INTO api_adminwisp (id, endpoint, token, subdominio, id_usuario_admin)
                VALUES (1, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $endpoint = $dto->getEndpoint();
        $token = $dto->getToken();
        $subdominio = $dto->getSubdominio();
        $idAdmin = $dto->getIdUsuarioAdmin();

        $stmt->bind_param('sssi', $endpoint, $token, $subdominio, $idAdmin);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Actualiza el registro único (`id = 1`).
     *
     * @param AdminwispApiDTO $dto Datos actualizados
     * @return bool
     */
    public function actualizar(AdminwispApiDTO $dto): bool
    {
        $sql = "UPDATE api_adminwisp
                SET endpoint = ?, token = ?, subdominio = ?, id_usuario_admin = ?
                WHERE id = 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $endpoint = $dto->getEndpoint();
        $token = $dto->getToken();
        $subdominio = $dto->getSubdominio();
        $idAdmin = $dto->getIdUsuarioAdmin();

        $stmt->bind_param('sssi', $endpoint, $token, $subdominio, $idAdmin);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }
}

