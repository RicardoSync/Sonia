<?php
/**
 * Archivo: ProductoDAO.php
 * Tipo: Data Access Object (DAO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Capa de acceso a datos para la tabla `productos` (catálogo de productos y servicios).
 * Provee métodos CRUD completos con soporte para filtrado por rango de fechas,
 * clasificación (producto/servicio), estado activo y validación de códigos SKU únicos.
 */

require_once __DIR__ . '/../DTO/ProductoDTO.php';

class ProductoDAO
{
    /** @var mysqli Conexión activa a la base de datos */
    private mysqli $db;

    /**
     * Constructor de ProductoDAO.
     *
     * @param mysqli $conexion Conexión MySQLi proveniente de Includes/config.php
     */
    public function __construct(mysqli $conexion)
    {
        $this->db = $conexion;
    }

    /**
     * Lista los productos y servicios registrados aplicando filtros opcionales.
     *
     * @param string|null $fechaInicio Fecha inicial YYYY-MM-DD sobre created_at
     * @param string|null $fechaFin    Fecha final YYYY-MM-DD sobre created_at
     * @param string|null $tipo        Filtro por tipo ('producto' o 'servicio')
     * @param bool        $soloActivos Si es true, devuelve únicamente ítems con estado = 1
     * @return ProductoDTO[] Arreglo de objetos ProductoDTO
     */
    public function listar(
        ?string $fechaInicio = null,
        ?string $fechaFin = null,
        ?string $tipo = null,
        bool $soloActivos = false
    ): array {
        $sql = "SELECT id, codigo, nombre, descripcion, tipo, unidad, precio, estado, created_at
                FROM productos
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

        if (!empty($tipo) && in_array($tipo, ['producto', 'servicio'], true)) {
            $sql .= " AND tipo = ?";
            $types .= 's';
            $params[] = $tipo;
        }

        if ($soloActivos) {
            $sql .= " AND estado = 1";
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
        $result = $stmt->get_result();

        $productos = [];
        while ($row = $result->fetch_assoc()) {
            $productos[] = ProductoDTO::fromArray($row);
        }

        $stmt->close();
        return $productos;
    }

    /**
     * Obtiene un producto o servicio específico por su ID.
     *
     * @param int $id Identificador único
     * @return ProductoDTO|null
     */
    public function obtenerPorId(int $id): ?ProductoDTO
    {
        $sql = "SELECT id, codigo, nombre, descripcion, tipo, unidad, precio, estado, created_at
                FROM productos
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

        return $row ? ProductoDTO::fromArray($row) : null;
    }

    /**
     * Verifica si ya existe un código SKU registrado en otro producto distinto al ID indicado.
     *
     * @param string   $codigo    Código a verificar
     * @param int|null $excluirId ID a excluir en modo edición
     * @return bool True si el código ya está en uso
     */
    public function existeCodigo(string $codigo, ?int $excluirId = null): bool
    {
        $codigo = strtoupper(trim($codigo));
        if ($excluirId !== null) {
            $sql = "SELECT id FROM productos WHERE codigo = ? AND id <> ? LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('si', $codigo, $excluirId);
        } else {
            $sql = "SELECT id FROM productos WHERE codigo = ? LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('s', $codigo);
        }

        $stmt->execute();
        $existe = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $existe;
    }

    /**
     * Genera un código sugerido automático para un nuevo producto o servicio (ej. SRV-004 o PRD-002).
     *
     * @param string $tipo 'servicio' o 'producto'
     * @return string Código sugerido disponible
     */
    public function sugerirCodigo(string $tipo = 'servicio'): string
    {
        $prefijo = strtolower($tipo) === 'producto' ? 'PRD' : 'SRV';
        $like = $prefijo . '-%';

        $sql = "SELECT codigo FROM productos WHERE codigo LIKE ? ORDER BY id DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $consecutivo = 1;

        if ($stmt) {
            $stmt->bind_param('s', $like);
            $stmt->execute();
            if ($row = $stmt->get_result()->fetch_assoc()) {
                if (preg_match('/(\d+)$/', $row['codigo'], $m)) {
                    $consecutivo = ((int) $m[1]) + 1;
                }
            }
            $stmt->close();
        }

        do {
            $candidato = sprintf('%s-%03d', $prefijo, $consecutivo);
            $consecutivo++;
        } while ($this->existeCodigo($candidato));

        return $candidato;
    }

    /**
     * Inserta un nuevo producto o servicio en el catálogo.
     *
     * @param ProductoDTO $dto Datos del producto/servicio
     * @return int|false Nuevo ID insertado o false si ocurre error
     */
    public function crear(ProductoDTO $dto): int|false
    {
        $sql = "INSERT INTO productos (codigo, nombre, descripcion, tipo, unidad, precio, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $codigo = $dto->getCodigo();
        $nombre = $dto->getNombre();
        $descripcion = $dto->getDescripcion();
        $tipo = $dto->getTipo();
        $unidad = $dto->getUnidad();
        $precio = $dto->getPrecio();
        $estado = $dto->getEstado();

        $stmt->bind_param('sssssdi', $codigo, $nombre, $descripcion, $tipo, $unidad, $precio, $estado);
        $ok = $stmt->execute();
        $insertId = $ok ? (int) $this->db->insert_id : false;
        $stmt->close();

        if ($insertId !== false) {
            $dto->setId($insertId);
        }

        return $insertId;
    }

    /**
     * Actualiza un producto o servicio existente en la base de datos.
     *
     * @param ProductoDTO $dto Objeto con los valores actualizados
     * @return bool True en caso de éxito
     */
    public function actualizar(ProductoDTO $dto): bool
    {
        if ($dto->getId() === null) {
            return false;
        }

        $sql = "UPDATE productos
                SET codigo = ?, nombre = ?, descripcion = ?, tipo = ?, unidad = ?, precio = ?, estado = ?
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $codigo = $dto->getCodigo();
        $nombre = $dto->getNombre();
        $descripcion = $dto->getDescripcion();
        $tipo = $dto->getTipo();
        $unidad = $dto->getUnidad();
        $precio = $dto->getPrecio();
        $estado = $dto->getEstado();
        $id = $dto->getId();

        $stmt->bind_param('sssssdii', $codigo, $nombre, $descripcion, $tipo, $unidad, $precio, $estado, $id);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Elimina un producto o servicio del catálogo por su ID.
     * Las partidas históricas en `presupuesto_detalles` conservan su descripción y precio
     * gracias a ON DELETE SET NULL en `producto_id`.
     *
     * @param int $id ID del producto a eliminar
     * @return bool True si se eliminó el registro
     */
    public function eliminar(int $id): bool
    {
        $sql = "DELETE FROM productos WHERE id = ?";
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

