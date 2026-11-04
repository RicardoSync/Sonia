<?php
/**
 * Archivo: ClienteDAO.php
 * Tipo: Data Access Object (DAO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Capa de acceso a datos para la entidad `clientes`.
 * Ejecuta las operaciones CRUD completas (listar con filtro por rango de fechas,
 * obtener por ID, crear, actualizar y eliminar) mediante sentencias preparadas MySQLi.
 */

require_once __DIR__ . '/../DTO/ClienteDTO.php';

class ClienteDAO
{
    /** @var mysqli Conexión activa a la base de datos */
    private mysqli $db;

    /**
     * Constructor de ClienteDAO.
     *
     * @param mysqli $conexion Conexión MySQLi configurada en Includes/config.php
     */
    public function __construct(mysqli $conexion)
    {
        $this->db = $conexion;
    }

    /**
     * Lista todos los clientes aplicando filtros opcionales de rango de fechas de registro y búsqueda.
     * Incluye el conteo de presupuestos emitidos a cada cliente.
     *
     * @param string|null $fechaInicio Fecha inicial en formato YYYY-MM-DD (opcional)
     * @param string|null $fechaFin    Fecha final en formato YYYY-MM-DD (opcional)
     * @param string|null $busqueda    Término opcional de búsqueda por nombre, teléfono o correo
     * @return ClienteDTO[] Arreglo de objetos ClienteDTO
     */
    public function listar(?string $fechaInicio = null, ?string $fechaFin = null, ?string $busqueda = null): array
    {
        $sql = "SELECT c.id, c.nombre, c.telefono, c.correo, c.direccion, c.created_at,
                       COUNT(p.id) AS total_presupuestos
                FROM clientes c
                LEFT JOIN presupuestos p ON p.cliente_id = c.id
                WHERE 1=1";

        $types = '';
        $params = [];

        if (!empty($fechaInicio)) {
            $sql .= " AND DATE(c.created_at) >= ?";
            $types .= 's';
            $params[] = $fechaInicio;
        }

        if (!empty($fechaFin)) {
            $sql .= " AND DATE(c.created_at) <= ?";
            $types .= 's';
            $params[] = $fechaFin;
        }

        if (!empty($busqueda)) {
            $sql .= " AND (c.nombre LIKE ? OR c.telefono LIKE ? OR c.correo LIKE ?)";
            $like = '%' . trim($busqueda) . '%';
            $types .= 'sss';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= " GROUP BY c.id ORDER BY c.id DESC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $clientes = [];
        while ($row = $result->fetch_assoc()) {
            $clientes[] = ClienteDTO::fromArray($row);
        }

        $stmt->close();
        return $clientes;
    }

    /**
     * Busca y retorna un cliente específico por su ID primario.
     *
     * @param int $id Identificador único del cliente
     * @return ClienteDTO|null Objeto ClienteDTO si existe, o null si no se encontró
     */
    public function obtenerPorId(int $id): ?ClienteDTO
    {
        $sql = "SELECT c.id, c.nombre, c.telefono, c.correo, c.direccion, c.created_at,
                       COUNT(p.id) AS total_presupuestos
                FROM clientes c
                LEFT JOIN presupuestos p ON p.cliente_id = c.id
                WHERE c.id = ?
                GROUP BY c.id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();

        return $row ? ClienteDTO::fromArray($row) : null;
    }

    /**
     * Inserta un nuevo cliente en la base de datos.
     *
     * @param ClienteDTO $dto Datos del cliente a registrar
     * @return int|false ID autogenerado del nuevo cliente o false si falla
     */
    public function crear(ClienteDTO $dto): int|false
    {
        $sql = "INSERT INTO clientes (nombre, telefono, correo, direccion)
                VALUES (?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $nombre = $dto->getNombre();
        $telefono = $dto->getTelefono();
        $correo = $dto->getCorreo();
        $direccion = $dto->getDireccion();

        $stmt->bind_param('ssss', $nombre, $telefono, $correo, $direccion);
        $ok = $stmt->execute();
        $insertId = $ok ? (int) $this->db->insert_id : false;
        $stmt->close();

        if ($insertId !== false) {
            $dto->setId($insertId);
        }

        return $insertId;
    }

    /**
     * Actualiza los datos de un cliente existente.
     *
     * @param ClienteDTO $dto Datos actualizados del cliente (debe contener ID)
     * @return bool True si la sentencia se ejecutó correctamente
     */
    public function actualizar(ClienteDTO $dto): bool
    {
        if ($dto->getId() === null) {
            return false;
        }

        $sql = "UPDATE clientes
                SET nombre = ?, telefono = ?, correo = ?, direccion = ?
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $nombre = $dto->getNombre();
        $telefono = $dto->getTelefono();
        $correo = $dto->getCorreo();
        $direccion = $dto->getDireccion();
        $id = $dto->getId();

        $stmt->bind_param('ssssi', $nombre, $telefono, $correo, $direccion, $id);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Elimina un cliente por su ID.
     * Nota: Por integridad referencial ON DELETE CASCADE en `presupuestos`, también
     * se eliminarán sus presupuestos asociados si se confirma la operación.
     *
     * @param int $id ID del cliente a eliminar
     * @return bool True si se eliminó correctamente
     */
    public function eliminar(int $id): bool
    {
        $sql = "DELETE FROM clientes WHERE id = ?";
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
}

