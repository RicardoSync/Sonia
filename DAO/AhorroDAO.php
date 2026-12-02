<?php
/**
 * Archivo: AhorroDAO.php
 * Tipo: Data Access Object (DAO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Capa de acceso a datos para la tabla `ahorros` (movimientos de ahorro personal).
 * Provee CRUD con filtros por rango de fechas y tipo, el cálculo del saldo que
 * se debería tener ahorrado y la serie mensual del saldo acumulado para la gráfica.
 * Crea la tabla automáticamente en tenants existentes que aún no la tengan.
 */

require_once __DIR__ . '/../DTO/AhorroDTO.php';

class AhorroDAO
{
    /** @var mysqli Conexión activa a la base de datos */
    private mysqli $db;

    /**
     * Constructor de AhorroDAO.
     *
     * @param mysqli $conexion Conexión MySQLi proveniente de Includes/config.php
     */
    public function __construct(mysqli $conexion)
    {
        $this->db = $conexion;
        $this->asegurarTabla();
    }

    /**
     * Garantiza que la tabla `ahorros` exista en la base de datos del tenant actual.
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
            "CREATE TABLE IF NOT EXISTS ahorros (
                id INT AUTO_INCREMENT PRIMARY KEY,
                fecha DATE NOT NULL,
                tipo ENUM('deposito', 'retiro') NOT NULL DEFAULT 'deposito',
                monto DECIMAL(10, 2) NOT NULL,
                concepto VARCHAR(150) DEFAULT NULL,
                notas TEXT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ahorros_fecha (fecha)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    /**
     * Lista los movimientos de ahorro aplicando filtros opcionales.
     *
     * @param string|null $fechaInicio Fecha inicial YYYY-MM-DD sobre `fecha`
     * @param string|null $fechaFin    Fecha final YYYY-MM-DD sobre `fecha`
     * @param string|null $tipo        'deposito' o 'retiro'
     * @return AhorroDTO[]
     */
    public function listar(?string $fechaInicio = null, ?string $fechaFin = null, ?string $tipo = null): array
    {
        $sql = "SELECT id, fecha, tipo, monto, concepto, notas, created_at
                FROM ahorros
                WHERE 1=1";

        $types = '';
        $params = [];

        if (!empty($fechaInicio)) {
            $sql .= " AND fecha >= ?";
            $types .= 's';
            $params[] = $fechaInicio;
        }

        if (!empty($fechaFin)) {
            $sql .= " AND fecha <= ?";
            $types .= 's';
            $params[] = $fechaFin;
        }

        if (!empty($tipo) && in_array($tipo, AhorroDTO::TIPOS, true)) {
            $sql .= " AND tipo = ?";
            $types .= 's';
            $params[] = $tipo;
        }

        $sql .= " ORDER BY fecha DESC, id DESC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $movimientos = [];
        while ($row = $result->fetch_assoc()) {
            $movimientos[] = AhorroDTO::fromArray($row);
        }

        $stmt->close();
        return $movimientos;
    }

    /**
     * Obtiene un movimiento de ahorro por su ID.
     *
     * @param int $id Identificador único
     * @return AhorroDTO|null
     */
    public function obtenerPorId(int $id): ?AhorroDTO
    {
        $sql = "SELECT id, fecha, tipo, monto, concepto, notas, created_at
                FROM ahorros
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

        return $row ? AhorroDTO::fromArray($row) : null;
    }

    /**
     * Calcula el saldo total (depósitos - retiros), opcionalmente excluyendo un movimiento.
     *
     * @param int|null $excluirId ID a excluir (para validar ediciones)
     * @return float
     */
    public function saldo(?int $excluirId = null): float
    {
        $sql = "SELECT COALESCE(SUM(CASE WHEN tipo = 'retiro' THEN -monto ELSE monto END), 0) AS saldo
                FROM ahorros";
        if ($excluirId !== null) {
            $sql .= " WHERE id <> ?";
        }

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return 0.00;
        }
        if ($excluirId !== null) {
            $stmt->bind_param('i', $excluirId);
        }
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return round((float) ($row['saldo'] ?? 0), 2);
    }

    /**
     * Obtiene los indicadores generales del ahorro (sin filtros de fecha).
     *
     * @return array<string, mixed>
     */
    public function resumen(): array
    {
        $inicioMes = date('Y-m-01');
        $sql = "SELECT
                    COALESCE(SUM(CASE WHEN tipo = 'deposito' THEN monto ELSE 0 END), 0) AS total_depositado,
                    COALESCE(SUM(CASE WHEN tipo = 'retiro' THEN monto ELSE 0 END), 0) AS total_retirado,
                    COALESCE(SUM(CASE WHEN fecha >= ? THEN (CASE WHEN tipo = 'retiro' THEN -monto ELSE monto END) ELSE 0 END), 0) AS neto_mes,
                    COUNT(*) AS movimientos,
                    MIN(fecha) AS primera_fecha,
                    MAX(fecha) AS ultima_fecha
                FROM ahorros";

        $stmt = $this->db->prepare($sql);
        $row = [];
        if ($stmt) {
            $stmt->bind_param('s', $inicioMes);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc() ?: [];
            $stmt->close();
        }

        $depositado = round((float) ($row['total_depositado'] ?? 0), 2);
        $retirado = round((float) ($row['total_retirado'] ?? 0), 2);
        $saldo = round($depositado - $retirado, 2);

        // Promedio mensual de ahorro neto desde el primer movimiento hasta el mes actual
        $promedioMensual = 0.00;
        if (!empty($row['primera_fecha'])) {
            $primera = new DateTimeImmutable(substr((string) $row['primera_fecha'], 0, 7) . '-01');
            $actual = new DateTimeImmutable(date('Y-m-01'));
            $diff = $primera->diff($actual);
            $meses = max(1, ($diff->y * 12) + $diff->m + 1);
            $promedioMensual = round($saldo / $meses, 2);
        }

        return [
            'saldo' => $saldo,
            'total_depositado' => $depositado,
            'total_retirado' => $retirado,
            'neto_mes' => round((float) ($row['neto_mes'] ?? 0), 2),
            'promedio_mensual' => $promedioMensual,
            'movimientos' => (int) ($row['movimientos'] ?? 0),
            'ultima_fecha' => $row['ultima_fecha'] ?? null,
        ];
    }

    /**
     * Serie mensual del saldo acumulado de los últimos N meses (incluye el actual).
     *
     * @param int $meses Cantidad de meses a devolver
     * @return array<int, array<string, mixed>>
     */
    public function serieMensual(int $meses = 12): array
    {
        $meses = max(1, min(36, $meses));
        $inicio = (new DateTimeImmutable(date('Y-m-01')))->modify('-' . ($meses - 1) . ' months');
        $inicioStr = $inicio->format('Y-m-d');

        // Saldo acumulado antes del periodo
        $saldoPrevio = 0.00;
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(CASE WHEN tipo = 'retiro' THEN -monto ELSE monto END), 0) AS saldo
             FROM ahorros WHERE fecha < ?"
        );
        if ($stmt) {
            $stmt->bind_param('s', $inicioStr);
            $stmt->execute();
            $saldoPrevio = (float) ($stmt->get_result()->fetch_assoc()['saldo'] ?? 0);
            $stmt->close();
        }

        // Movimientos netos por mes dentro del periodo
        $porMes = [];
        $stmt = $this->db->prepare(
            "SELECT DATE_FORMAT(fecha, '%Y-%m') AS mes,
                    SUM(CASE WHEN tipo = 'deposito' THEN monto ELSE 0 END) AS depositos,
                    SUM(CASE WHEN tipo = 'retiro' THEN monto ELSE 0 END) AS retiros
             FROM ahorros
             WHERE fecha >= ?
             GROUP BY mes"
        );
        if ($stmt) {
            $stmt->bind_param('s', $inicioStr);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                $porMes[$r['mes']] = $r;
            }
            $stmt->close();
        }

        $nombresMes = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $serie = [];
        $acumulado = $saldoPrevio;

        for ($i = 0; $i < $meses; $i++) {
            $mesDt = $inicio->modify("+{$i} months");
            $clave = $mesDt->format('Y-m');
            $depositos = (float) ($porMes[$clave]['depositos'] ?? 0);
            $retiros = (float) ($porMes[$clave]['retiros'] ?? 0);
            $acumulado += $depositos - $retiros;

            $serie[] = [
                'mes' => $clave,
                'etiqueta' => $nombresMes[(int) $mesDt->format('n') - 1] . ' ' . $mesDt->format('y'),
                'depositos' => round($depositos, 2),
                'retiros' => round($retiros, 2),
                'saldo' => round($acumulado, 2),
            ];
        }

        return $serie;
    }

    /**
     * Inserta un nuevo movimiento de ahorro.
     *
     * @param AhorroDTO $dto Datos del movimiento
     * @return int|false Nuevo ID o false si falla
     */
    public function crear(AhorroDTO $dto): int|false
    {
        $sql = "INSERT INTO ahorros (fecha, tipo, monto, concepto, notas) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $fecha = $dto->getFecha();
        $tipo = $dto->getTipo();
        $monto = $dto->getMonto();
        $concepto = $dto->getConcepto();
        $notas = $dto->getNotas();

        $stmt->bind_param('ssdss', $fecha, $tipo, $monto, $concepto, $notas);
        $ok = $stmt->execute();
        $insertId = $ok ? (int) $this->db->insert_id : false;
        $stmt->close();

        if ($insertId !== false) {
            $dto->setId($insertId);
        }

        return $insertId;
    }

    /**
     * Actualiza un movimiento de ahorro existente.
     *
     * @param AhorroDTO $dto Objeto con los valores actualizados
     * @return bool
     */
    public function actualizar(AhorroDTO $dto): bool
    {
        if ($dto->getId() === null) {
            return false;
        }

        $sql = "UPDATE ahorros SET fecha = ?, tipo = ?, monto = ?, concepto = ?, notas = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $fecha = $dto->getFecha();
        $tipo = $dto->getTipo();
        $monto = $dto->getMonto();
        $concepto = $dto->getConcepto();
        $notas = $dto->getNotas();
        $id = $dto->getId();

        $stmt->bind_param('ssdssi', $fecha, $tipo, $monto, $concepto, $notas, $id);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Elimina un movimiento de ahorro por su ID.
     *
     * @param int $id ID del movimiento
     * @return bool
     */
    public function eliminar(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM ahorros WHERE id = ?");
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
