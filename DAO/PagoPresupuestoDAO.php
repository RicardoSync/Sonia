<?php
/**
 * Archivo: PagoPresupuestoDAO.php
 * Tipo: Data Access Object (DAO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Capa de acceso a datos transaccional para `presupuesto_pagos`.
 * Registra abonos (semanales, quincenales o mensuales) exclusivamente sobre
 * presupuestos en estado 'aprobado', calcula saldos exactos y actualiza
 * automáticamente el estado del presupuesto a 'pagado' al liquidar el total.
 */

require_once __DIR__ . '/../DTO/PagoPresupuestoDTO.php';

class PagoPresupuestoDAO
{
    /** @var mysqli Conexión activa a la base de datos */
    private mysqli $db;

    public function __construct(mysqli $conexion)
    {
        $this->db = $conexion;
        $this->asegurarEsquemaPagos();
    }

    /**
     * Garantiza que la tabla `presupuesto_pagos` y la columna `periodicidad` existan
     * en bases de datos creadas con versiones anteriores de `Includes/database.sql`.
     */
    private function asegurarEsquemaPagos(): void
    {
        static $verificadoPorDb = [];
        $resDb = $this->db->query("SELECT DATABASE() AS db_actual");
        $dbKey = $resDb ? (string) (($resDb->fetch_assoc()['db_actual'] ?? 'default')) : 'default';
        if ($resDb) {
            $resDb->free();
        }
        if (isset($verificadoPorDb[$dbKey])) {
            return;
        }
        $verificadoPorDb[$dbKey] = true;

        $checkTabla = $this->db->query("SHOW TABLES LIKE 'presupuesto_pagos'");
        if (!$checkTabla || $checkTabla->num_rows === 0) {
            if ($checkTabla) {
                $checkTabla->free();
            }
            $this->db->query(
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            return;
        }
        $checkTabla->free();

        $checkCol = $this->db->query("SHOW COLUMNS FROM presupuesto_pagos LIKE 'periodicidad'");
        if ($checkCol) {
            if ($checkCol->num_rows === 0) {
                $this->db->query(
                    "ALTER TABLE presupuesto_pagos
                     ADD COLUMN periodicidad ENUM('semanal', 'quincenal', 'mensual') NOT NULL DEFAULT 'mensual' AFTER monto"
                );
            }
            $checkCol->free();
        }
    }

    /**
     * Genera automáticamente el siguiente folio consecutivo de recibo del año actual
     * con el formato REC-YYYY-NNN (ej. REC-2026-001).
     */
    public function generarSiguienteFolio(): string
    {
        $anio = date('Y');
        $prefijo = "REC-{$anio}-";
        $like = $prefijo . '%';

        $sql = "SELECT folio_recibo FROM presupuesto_pagos WHERE folio_recibo LIKE ? ORDER BY id DESC LIMIT 50";
        $stmt = $this->db->prepare($sql);
        $maxNum = 0;

        if ($stmt) {
            $stmt->bind_param('s', $like);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                if (preg_match('/REC-' . $anio . '-(\d+)$/i', $row['folio_recibo'], $m)) {
                    $num = (int) $m[1];
                    if ($num > $maxNum) {
                        $maxNum = $num;
                    }
                }
            }
            $stmt->close();
        }

        $siguiente = $maxNum + 1;
        do {
            $folio = sprintf('%s%03d', $prefijo, $siguiente);
            $siguiente++;
        } while ($this->existeFolio($folio));

        return $folio;
    }

    /**
     * Verifica si un folio de recibo ya existe.
     */
    public function existeFolio(string $folio): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM presupuesto_pagos WHERE folio_recibo = ? LIMIT 1");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('s', $folio);
        $stmt->execute();
        $existe = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $existe;
    }

    /**
     * Obtiene la suma total pagada de un presupuesto específico.
     */
    public function obtenerTotalPagado(int $presupuestoId): float
    {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(monto), 0) AS total_pagado FROM presupuesto_pagos WHERE presupuesto_id = ?");
        if (!$stmt) {
            return 0.00;
        }
        $stmt->bind_param('i', $presupuestoId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return round((float) ($row['total_pagado'] ?? 0), 2);
    }

    /**
     * Lista los pagos de un presupuesto ordenados cronológicamente (o por ID).
     *
     * @param int    $presupuestoId
     * @param string $orden 'ASC' o 'DESC'
     * @return PagoPresupuestoDTO[]
     */
    public function listarPorPresupuesto(int $presupuestoId, string $orden = 'DESC'): array
    {
        $dir = strtoupper($orden) === 'ASC' ? 'ASC' : 'DESC';
        $sql = "SELECT pg.*,
                       p.folio AS presupuesto_folio,
                       p.fecha AS presupuesto_fecha,
                       p.subtotal AS presupuesto_subtotal,
                       p.impuesto AS presupuesto_impuesto,
                       p.total AS presupuesto_total,
                       p.estado AS presupuesto_estado,
                       c.id AS cliente_id,
                       c.nombre AS cliente_nombre,
                       c.telefono AS cliente_telefono,
                       c.correo AS cliente_correo,
                       c.direccion AS cliente_direccion,
                       u.nombre AS usuario_nombre
                FROM presupuesto_pagos pg
                INNER JOIN presupuestos p ON p.id = pg.presupuesto_id
                INNER JOIN clientes c ON c.id = p.cliente_id
                LEFT JOIN usuarios u ON u.id = pg.usuario_id
                WHERE pg.presupuesto_id = ?
                ORDER BY pg.fecha_pago {$dir}, pg.id {$dir}";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param('i', $presupuestoId);
        $stmt->execute();
        $res = $stmt->get_result();

        $lista = [];
        while ($row = $res->fetch_assoc()) {
            $lista[] = PagoPresupuestoDTO::fromArray($row);
        }

        $stmt->close();
        return $lista;
    }

    /**
     * Historial de cobros de todos los presupuestos, con filtros, resumen y paginación.
     *
     * Filtros (todos opcionales):
     * - fecha_inicio / fecha_fin (Y-m-d) sobre la fecha de pago.
     * - metodo_pago: coincidencia exacta.
     * - cliente_id: pagos de los presupuestos de ese cliente.
     * - busqueda: folio del recibo, folio del presupuesto, nombre del cliente o referencia.
     *
     * @param array<string, mixed> $filtros
     * @return array{pagos: PagoPresupuestoDTO[], total: int, total_cobrado: float, por_metodo: array<int, array{metodo: string, total: float, cantidad: int}>}
     */
    public function buscarHistorial(array $filtros, int $limite, int $offset): array
    {
        $where = ' WHERE 1=1';
        $types = '';
        $params = [];

        foreach (['fecha_inicio' => '>=', 'fecha_fin' => '<='] as $campo => $op) {
            $fecha = trim((string) ($filtros[$campo] ?? ''));
            if ($fecha !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
                $where .= " AND pg.fecha_pago {$op} ?";
                $types .= 's';
                $params[] = $fecha;
            }
        }

        $metodo = trim((string) ($filtros['metodo_pago'] ?? ''));
        if ($metodo !== '') {
            $where .= ' AND pg.metodo_pago = ?';
            $types .= 's';
            $params[] = $metodo;
        }

        $clienteId = (int) ($filtros['cliente_id'] ?? 0);
        if ($clienteId > 0) {
            $where .= ' AND p.cliente_id = ?';
            $types .= 'i';
            $params[] = $clienteId;
        }

        $busqueda = trim((string) ($filtros['busqueda'] ?? ''));
        if ($busqueda !== '') {
            $like = '%' . $busqueda . '%';
            $where .= ' AND (pg.folio_recibo LIKE ? OR p.folio LIKE ? OR c.nombre LIKE ? OR pg.referencia LIKE ?)';
            $types .= 'ssss';
            array_push($params, $like, $like, $like, $like);
        }

        $from = ' FROM presupuesto_pagos pg
                  INNER JOIN presupuestos p ON p.id = pg.presupuesto_id
                  INNER JOIN clientes c ON c.id = p.cliente_id
                  LEFT JOIN usuarios u ON u.id = pg.usuario_id';

        // Totales del filtro completo (no solo de la página)
        $total = 0;
        $totalCobrado = 0.0;
        $stmt = $this->db->prepare('SELECT COUNT(*) AS cantidad, COALESCE(SUM(pg.monto), 0) AS cobrado' . $from . $where);
        if ($stmt) {
            if ($types !== '') {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc() ?: [];
            $total = (int) ($row['cantidad'] ?? 0);
            $totalCobrado = round((float) ($row['cobrado'] ?? 0), 2);
            $stmt->close();
        }

        $porMetodo = [];
        $stmt = $this->db->prepare(
            'SELECT pg.metodo_pago AS metodo, COALESCE(SUM(pg.monto), 0) AS total, COUNT(*) AS cantidad'
            . $from . $where . ' GROUP BY pg.metodo_pago ORDER BY total DESC'
        );
        if ($stmt) {
            if ($types !== '') {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $porMetodo[] = [
                    'metodo' => (string) $row['metodo'],
                    'total' => round((float) $row['total'], 2),
                    'cantidad' => (int) $row['cantidad'],
                ];
            }
            $stmt->close();
        }

        $pagos = [];
        $stmt = $this->db->prepare(
            'SELECT pg.*,
                    p.folio AS presupuesto_folio,
                    p.fecha AS presupuesto_fecha,
                    p.total AS presupuesto_total,
                    p.estado AS presupuesto_estado,
                    c.id AS cliente_id,
                    c.nombre AS cliente_nombre,
                    c.telefono AS cliente_telefono,
                    u.nombre AS usuario_nombre'
            . $from . $where . ' ORDER BY pg.fecha_pago DESC, pg.id DESC LIMIT ? OFFSET ?'
        );
        if ($stmt) {
            $typesPagina = $types . 'ii';
            $paramsPagina = array_merge($params, [$limite, $offset]);
            $stmt->bind_param($typesPagina, ...$paramsPagina);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $pagos[] = PagoPresupuestoDTO::fromArray($row);
            }
            $stmt->close();
        }

        return [
            'pagos' => $pagos,
            'total' => $total,
            'total_cobrado' => $totalCobrado,
            'por_metodo' => $porMetodo,
        ];
    }

    /**
     * Métodos de pago que ya se han usado (para las opciones de filtro).
     *
     * @return string[]
     */
    public function listarMetodosUsados(): array
    {
        $metodos = [];
        $res = $this->db->query('SELECT DISTINCT metodo_pago FROM presupuesto_pagos ORDER BY metodo_pago');
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $metodos[] = (string) $row['metodo_pago'];
            }
            $res->free();
        }
        return $metodos;
    }

    /**
     * Lista todos los pagos asociados a los presupuestos de un cliente.
     *
     * @param int $clienteId
     * @return PagoPresupuestoDTO[]
     */
    public function listarPorCliente(int $clienteId): array
    {
        $sql = "SELECT pg.*,
                       p.folio AS presupuesto_folio,
                       p.fecha AS presupuesto_fecha,
                       p.subtotal AS presupuesto_subtotal,
                       p.impuesto AS presupuesto_impuesto,
                       p.total AS presupuesto_total,
                       p.estado AS presupuesto_estado,
                       c.id AS cliente_id,
                       c.nombre AS cliente_nombre,
                       c.telefono AS cliente_telefono,
                       c.correo AS cliente_correo,
                       c.direccion AS cliente_direccion,
                       u.nombre AS usuario_nombre
                FROM presupuesto_pagos pg
                INNER JOIN presupuestos p ON p.id = pg.presupuesto_id
                INNER JOIN clientes c ON c.id = p.cliente_id
                LEFT JOIN usuarios u ON u.id = pg.usuario_id
                WHERE p.cliente_id = ?
                ORDER BY pg.fecha_pago DESC, pg.id DESC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param('i', $clienteId);
        $stmt->execute();
        $res = $stmt->get_result();

        $lista = [];
        while ($row = $res->fetch_assoc()) {
            $lista[] = PagoPresupuestoDTO::fromArray($row);
        }

        $stmt->close();
        return $lista;
    }

    /**
     * Obtiene un pago específico con toda la información del presupuesto, cliente y usuario.
     */
    public function obtenerPorId(int $id): ?PagoPresupuestoDTO
    {
        $sql = "SELECT pg.*,
                       p.folio AS presupuesto_folio,
                       p.fecha AS presupuesto_fecha,
                       p.subtotal AS presupuesto_subtotal,
                       p.impuesto AS presupuesto_impuesto,
                       p.total AS presupuesto_total,
                       p.estado AS presupuesto_estado,
                       c.id AS cliente_id,
                       c.nombre AS cliente_nombre,
                       c.telefono AS cliente_telefono,
                       c.correo AS cliente_correo,
                       c.direccion AS cliente_direccion,
                       u.nombre AS usuario_nombre
                FROM presupuesto_pagos pg
                INNER JOIN presupuestos p ON p.id = pg.presupuesto_id
                INNER JOIN clientes c ON c.id = p.cliente_id
                LEFT JOIN usuarios u ON u.id = pg.usuario_id
                WHERE pg.id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row ? PagoPresupuestoDTO::fromArray($row) : null;
    }

    /**
     * Registra un nuevo pago de forma transaccional (ACID):
     * - Verifica que el presupuesto exista y tenga estado 'aprobado'.
     * - Verifica que el monto sea positivo y no exceda el saldo pendiente.
     * - Inserta el recibo con saldo_anterior y saldo_restante calculados.
     * - Si saldo_restante <= 0.00, cambia automáticamente el presupuesto a estado 'pagado'.
     *
     * @return array<string, mixed>
     */
    public function registrarPago(
        int $presupuestoId,
        ?int $usuarioId,
        string $fechaPago,
        float $monto,
        string $periodicidad,
        string $metodoPago,
        ?string $referencia,
        ?string $notas
    ): array {
        $monto = round($monto, 2);
        if ($monto <= 0) {
            return ['ok' => false, 'mensaje' => 'El monto del pago debe ser mayor a $0.00.'];
        }

        $periodicidad = strtolower(trim($periodicidad));
        if (!in_array($periodicidad, PagoPresupuestoDTO::PERIODICIDADES_VALIDAS, true)) {
            return ['ok' => false, 'mensaje' => 'La periodicidad debe ser semanal, quincenal o mensual.'];
        }

        $this->db->begin_transaction();

        try {
            // Bloquear fila del presupuesto para evitar pagos concurrentes inconsistentes
            $stmtPres = $this->db->prepare("SELECT id, folio, total, estado FROM presupuestos WHERE id = ? FOR UPDATE");
            if (!$stmtPres) {
                throw new RuntimeException('No se pudo consultar el presupuesto.');
            }
            $stmtPres->bind_param('i', $presupuestoId);
            $stmtPres->execute();
            $pres = $stmtPres->get_result()->fetch_assoc();
            $stmtPres->close();

            if (!$pres) {
                $this->db->rollback();
                return ['ok' => false, 'mensaje' => 'El presupuesto seleccionado no existe.'];
            }

            if (strtolower((string) $pres['estado']) !== 'aprobado') {
                $this->db->rollback();
                $estadoActual = ucfirst(strtolower((string) $pres['estado']));
                return [
                    'ok' => false,
                    'mensaje' => "Solo se pueden registrar pagos en presupuestos con estado \"Aprobado\". Estado actual: {$estadoActual}.",
                ];
            }

            $totalPresupuesto = round((float) $pres['total'], 2);
            $totalPagadoPrevio = $this->obtenerTotalPagado($presupuestoId);
            $saldoAnterior = round(max(0.00, $totalPresupuesto - $totalPagadoPrevio), 2);

            if ($saldoAnterior <= 0.00) {
                $this->db->rollback();
                return ['ok' => false, 'mensaje' => 'Este presupuesto ya se encuentra liquidado en su totalidad.'];
            }

            if ($monto > $saldoAnterior + 0.001) {
                $this->db->rollback();
                return [
                    'ok' => false,
                    'mensaje' => 'El monto del pago ($' . number_format($monto, 2) . ') excede el saldo restante ($' . number_format($saldoAnterior, 2) . ').',
                ];
            }

            $saldoRestante = round(max(0.00, $saldoAnterior - $monto), 2);
            $folioRecibo = $this->generarSiguienteFolio();

            $sqlIns = "INSERT INTO presupuesto_pagos
                        (folio_recibo, presupuesto_id, usuario_id, fecha_pago, monto, periodicidad, metodo_pago, referencia, notas, saldo_anterior, saldo_restante)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtIns = $this->db->prepare($sqlIns);
            if (!$stmtIns) {
                throw new RuntimeException('No se pudo preparar el registro del pago.');
            }

            $metodoClean = trim($metodoPago) !== '' ? trim($metodoPago) : 'Efectivo';
            $refClean = $referencia !== null && trim($referencia) !== '' ? trim($referencia) : null;
            $notasClean = $notas !== null && trim($notas) !== '' ? trim($notas) : null;

            $stmtIns->bind_param(
                'siisdssssdd',
                $folioRecibo,
                $presupuestoId,
                $usuarioId,
                $fechaPago,
                $monto,
                $periodicidad,
                $metodoClean,
                $refClean,
                $notasClean,
                $saldoAnterior,
                $saldoRestante
            );

            if (!$stmtIns->execute()) {
                $stmtIns->close();
                throw new RuntimeException('Error al guardar el pago en la base de datos.');
            }

            $pagoId = (int) $this->db->insert_id;
            $stmtIns->close();

            $liquidado = $saldoRestante <= 0.00;
            $nuevoEstado = $liquidado ? 'pagado' : 'aprobado';

            if ($liquidado) {
                $stmtUpd = $this->db->prepare("UPDATE presupuestos SET estado = 'pagado' WHERE id = ?");
                if (!$stmtUpd) {
                    throw new RuntimeException('Error preparando actualización de estado del presupuesto.');
                }
                $stmtUpd->bind_param('i', $presupuestoId);
                if (!$stmtUpd->execute()) {
                    $stmtUpd->close();
                    throw new RuntimeException('No se pudo actualizar el estado del presupuesto a Pagado.');
                }
                $stmtUpd->close();
            }

            $this->db->commit();

            return [
                'ok' => true,
                'id' => $pagoId,
                'folio_recibo' => $folioRecibo,
                'presupuesto_folio' => $pres['folio'],
                'saldo_anterior' => $saldoAnterior,
                'saldo_restante' => $saldoRestante,
                'liquidado' => $liquidado,
                'nuevo_estado' => $nuevoEstado,
                'mensaje' => $liquidado
                    ? "Pago {$folioRecibo} registrado. ¡El presupuesto {$pres['folio']} ha sido liquidado y marcado como PAGADO!"
                    : "Pago {$folioRecibo} registrado correctamente. Saldo restante: $" . number_format($saldoRestante, 2) . '.',
            ];
        } catch (Throwable $e) {
            $this->db->rollback();
            error_log('Error PagoPresupuestoDAO::registrarPago - ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'Error interno al registrar el pago.'];
        }
    }

    /**
     * Elimina un pago registrado de forma transaccional y recalcula el estado del presupuesto
     * (si estaba en 'pagado' y ahora queda saldo pendiente, regresa automáticamente a 'aprobado').
     */
    public function eliminarPago(int $pagoId): array
    {
        $this->db->begin_transaction();

        try {
            $stmtSel = $this->db->prepare("SELECT id, folio_recibo, presupuesto_id FROM presupuesto_pagos WHERE id = ? FOR UPDATE");
            if (!$stmtSel) {
                throw new RuntimeException('Error consultando pago.');
            }
            $stmtSel->bind_param('i', $pagoId);
            $stmtSel->execute();
            $pago = $stmtSel->get_result()->fetch_assoc();
            $stmtSel->close();

            if (!$pago) {
                $this->db->rollback();
                return ['ok' => false, 'mensaje' => 'El pago seleccionado no existe.'];
            }

            $presupuestoId = (int) $pago['presupuesto_id'];

            $stmtDel = $this->db->prepare("DELETE FROM presupuesto_pagos WHERE id = ?");
            $stmtDel->bind_param('i', $pagoId);
            $stmtDel->execute();
            $stmtDel->close();

            // Verificar estado del presupuesto tras eliminar el pago
            $stmtPres = $this->db->prepare("SELECT total, estado FROM presupuestos WHERE id = ? FOR UPDATE");
            $stmtPres->bind_param('i', $presupuestoId);
            $stmtPres->execute();
            $pres = $stmtPres->get_result()->fetch_assoc();
            $stmtPres->close();

            if ($pres && strtolower((string) $pres['estado']) === 'pagado') {
                $pagadoActual = $this->obtenerTotalPagado($presupuestoId);
                if ($pagadoActual < round((float) $pres['total'], 2) - 0.001) {
                    $stmtUpd = $this->db->prepare("UPDATE presupuestos SET estado = 'aprobado' WHERE id = ?");
                    $stmtUpd->bind_param('i', $presupuestoId);
                    $stmtUpd->execute();
                    $stmtUpd->close();
                }
            }

            $this->db->commit();
            return [
                'ok' => true,
                'mensaje' => "Pago {$pago['folio_recibo']} eliminado correctamente.",
            ];
        } catch (Throwable $e) {
            $this->db->rollback();
            error_log('Error PagoPresupuestoDAO::eliminarPago - ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No fue posible eliminar el pago.'];
        }
    }
}

