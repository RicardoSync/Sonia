<?php
/**
 * Archivo: PresupuestoDAO.php
 * Tipo: Data Access Object (DAO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Capa de acceso a datos transaccional para las tablas `presupuestos` y `presupuesto_detalles`.
 * Gestiona el CRUD maestro-detalle completo con transacciones ACID, generación automática
 * de folios consecutivos, filtros por rango de fechas y estado, duplicación de cotizaciones
 * e indicadores estadísticos para el Dashboard de Sonia.
 */

require_once __DIR__ . '/../DTO/PresupuestoDTO.php';
require_once __DIR__ . '/../DTO/PresupuestoDetalleDTO.php';

class PresupuestoDAO
{
    /** @var mysqli Conexión activa a la base de datos */
    private mysqli $db;

    /**
     * Constructor de PresupuestoDAO.
     *
     * @param mysqli $conexion Conexión MySQLi proveniente de Includes/config.php
     */
    public function __construct(mysqli $conexion)
    {
        $this->db = $conexion;
        $this->asegurarEsquemaDescuento();
    }

    /**
     * Agrega las columnas de descuento general a `presupuestos` en bases de datos
     * creadas con versiones anteriores de `Includes/database.sql` (se verifica una vez por BD).
     *
     * @return void
     */
    private function asegurarEsquemaDescuento(): void
    {
        static $verificadoPorDb = [];
        $resDb = $this->db->query("SELECT DATABASE() AS db_actual");
        $dbKey = $resDb ? (string) ($resDb->fetch_assoc()['db_actual'] ?? 'default') : 'default';
        if ($resDb) {
            $resDb->free();
        }
        if (isset($verificadoPorDb[$dbKey])) {
            return;
        }
        $verificadoPorDb[$dbKey] = true;

        $check = $this->db->query("SHOW COLUMNS FROM presupuestos LIKE 'descuento'");
        if (!$check) {
            return;
        }
        $falta = $check->num_rows === 0;
        $check->free();

        if ($falta) {
            $this->db->query(
                "ALTER TABLE presupuestos
                 ADD COLUMN descuento_tipo ENUM('porcentaje', 'monto') NOT NULL DEFAULT 'porcentaje' AFTER subtotal,
                 ADD COLUMN descuento_valor DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER descuento_tipo,
                 ADD COLUMN descuento DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER descuento_valor"
            );
        }
    }

    /**
     * Lista los presupuestos con información del cliente y filtros opcionales por rango
     * de fechas de emisión, estado y cliente.
     *
     * @param string|null $fechaInicio Fecha inicial YYYY-MM-DD (columna `fecha`)
     * @param string|null $fechaFin    Fecha final YYYY-MM-DD (columna `fecha`)
     * @param string|null $estado      Estado específico ('pendiente', 'aprobado', 'rechazado', 'pagado')
     * @param int|null    $clienteId   Filtro opcional por ID de cliente
     * @param int|null    $limite      Límite opcional de registros
     * @return PresupuestoDTO[] Arreglo de encabezados PresupuestoDTO
     */
    public function listar(
        ?string $fechaInicio = null,
        ?string $fechaFin = null,
        ?string $estado = null,
        ?int $clienteId = null,
        ?int $limite = null
    ): array {
        $sql = "SELECT p.id, p.folio, p.cliente_id, p.fecha, p.validez_dias, p.estado,
                       p.subtotal, p.descuento_tipo, p.descuento_valor, p.descuento,
                       p.impuesto, p.total, p.observaciones, p.created_at,
                       c.nombre AS cliente_nombre, c.telefono AS cliente_telefono,
                       c.correo AS cliente_correo, c.direccion AS cliente_direccion,
                       COALESCE(pg.total_pagado, 0) AS total_pagado,
                       COALESCE(pg.cantidad_pagos, 0) AS cantidad_pagos
                FROM presupuestos p
                INNER JOIN clientes c ON c.id = p.cliente_id
                LEFT JOIN (
                    SELECT presupuesto_id, SUM(monto) AS total_pagado, COUNT(*) AS cantidad_pagos
                    FROM presupuesto_pagos
                    GROUP BY presupuesto_id
                ) pg ON pg.presupuesto_id = p.id
                WHERE 1=1";

        $types = '';
        $params = [];

        if (!empty($fechaInicio)) {
            $sql .= " AND p.fecha >= ?";
            $types .= 's';
            $params[] = $fechaInicio;
        }

        if (!empty($fechaFin)) {
            $sql .= " AND p.fecha <= ?";
            $types .= 's';
            $params[] = $fechaFin;
        }

        if (!empty($estado) && in_array($estado, PresupuestoDTO::ESTADOS_VALIDOS, true)) {
            $sql .= " AND p.estado = ?";
            $types .= 's';
            $params[] = $estado;
        }

        if ($clienteId !== null && $clienteId > 0) {
            $sql .= " AND p.cliente_id = ?";
            $types .= 'i';
            $params[] = $clienteId;
        }

        $sql .= " ORDER BY p.fecha DESC, p.id DESC";

        if ($limite !== null && $limite > 0) {
            $sql .= " LIMIT ?";
            $types .= 'i';
            $params[] = $limite;
        }

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $lista = [];
        while ($row = $result->fetch_assoc()) {
            $lista[] = PresupuestoDTO::fromArray($row);
        }

        $stmt->close();
        return $lista;
    }

    /**
     * Obtiene un presupuesto completo por su ID incluyendo los datos del cliente
     * y todas sus partidas de `presupuesto_detalles`.
     *
     * @param int $id ID del presupuesto
     * @return PresupuestoDTO|null
     */
    public function obtenerPorId(int $id): ?PresupuestoDTO
    {
        $sql = "SELECT p.id, p.folio, p.cliente_id, p.fecha, p.validez_dias, p.estado,
                       p.subtotal, p.descuento_tipo, p.descuento_valor, p.descuento,
                       p.impuesto, p.total, p.observaciones, p.created_at,
                       c.nombre AS cliente_nombre, c.telefono AS cliente_telefono,
                       c.correo AS cliente_correo, c.direccion AS cliente_direccion,
                       COALESCE(pg.total_pagado, 0) AS total_pagado,
                       COALESCE(pg.cantidad_pagos, 0) AS cantidad_pagos
                FROM presupuestos p
                INNER JOIN clientes c ON c.id = p.cliente_id
                LEFT JOIN (
                    SELECT presupuesto_id, SUM(monto) AS total_pagado, COUNT(*) AS cantidad_pagos
                    FROM presupuesto_pagos
                    GROUP BY presupuesto_id
                ) pg ON pg.presupuesto_id = p.id
                WHERE p.id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return null;
        }

        $row['detalles'] = $this->obtenerDetallesPorPresupuesto($id);
        // Preservar los montos exactos almacenados en BD al hidratar desde lectura
        $dto = new PresupuestoDTO(
            (int) $row['id'],
            (string) $row['folio'],
            (int) $row['cliente_id'],
            (string) $row['fecha'],
            (int) $row['validez_dias'],
            (string) $row['estado'],
            (float) $row['subtotal'],
            (float) $row['impuesto'],
            (float) $row['total'],
            $row['observaciones'] !== null ? (string) $row['observaciones'] : null,
            (string) $row['created_at'],
            $row['detalles'],
            [
                'nombre' => $row['cliente_nombre'],
                'telefono' => $row['cliente_telefono'] ?? '',
                'correo' => $row['cliente_correo'] ?? '',
                'direccion' => $row['cliente_direccion'] ?? '',
            ],
            (float) ($row['total_pagado'] ?? 0),
            (int) ($row['cantidad_pagos'] ?? 0),
            (string) ($row['descuento_tipo'] ?? 'porcentaje'),
            (float) ($row['descuento_valor'] ?? 0),
            (float) ($row['descuento'] ?? 0)
        );

        return $dto;
    }

    /**
     * Obtiene todas las partidas asociadas a un presupuesto específico.
     *
     * @param int $presupuestoId ID del presupuesto padre
     * @return PresupuestoDetalleDTO[]
     */
    public function obtenerDetallesPorPresupuesto(int $presupuestoId): array
    {
        $sql = "SELECT d.id, d.presupuesto_id, d.producto_id, d.cantidad, d.descripcion,
                       d.precio_unitario, d.subtotal, pr.codigo AS producto_codigo
                FROM presupuesto_detalles d
                LEFT JOIN productos pr ON pr.id = d.producto_id
                WHERE d.presupuesto_id = ?
                ORDER BY d.id ASC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param('i', $presupuestoId);
        $stmt->execute();
        $res = $stmt->get_result();

        $detalles = [];
        while ($row = $res->fetch_assoc()) {
            $detalles[] = new PresupuestoDetalleDTO(
                (int) $row['id'],
                (int) $row['presupuesto_id'],
                $row['producto_id'] !== null ? (int) $row['producto_id'] : null,
                (int) $row['cantidad'],
                (string) $row['descripcion'],
                (float) $row['precio_unitario'],
                (float) $row['subtotal'],
                $row['producto_codigo']
            );
        }

        $stmt->close();
        return $detalles;
    }

    /**
     * Verifica si un folio ya se encuentra registrado en otro presupuesto.
     *
     * @param string   $folio     Folio a validar
     * @param int|null $excluirId ID a excluir cuando se edita un presupuesto
     * @return bool True si el folio ya existe
     */
    public function existeFolio(string $folio, ?int $excluirId = null): bool
    {
        $folio = strtoupper(trim($folio));
        if ($excluirId !== null) {
            $sql = "SELECT id FROM presupuestos WHERE folio = ? AND id <> ? LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('si', $folio, $excluirId);
        } else {
            $sql = "SELECT id FROM presupuestos WHERE folio = ? LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('s', $folio);
        }

        $stmt->execute();
        $existe = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $existe;
    }

    /**
     * Genera automáticamente el siguiente folio consecutivo disponible del año actual
     * con el formato PRES-YYYY-NNN (ej. PRES-2026-002).
     *
     * @return string Folio único disponible
     */
    public function generarSiguienteFolio(): string
    {
        $anio = date('Y');
        $prefijo = "PRES-{$anio}-";
        $like = $prefijo . '%';

        $sql = "SELECT folio FROM presupuestos WHERE folio LIKE ? ORDER BY id DESC LIMIT 50";
        $stmt = $this->db->prepare($sql);
        $maxNum = 0;

        if ($stmt) {
            $stmt->bind_param('s', $like);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                if (preg_match('/PRES-' . $anio . '-(\d+)$/i', $row['folio'], $m)) {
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
     * Crea de forma transaccional un nuevo presupuesto junto con todas sus partidas.
     *
     * @param PresupuestoDTO $dto Objeto con encabezado y arreglo de PresupuestoDetalleDTO
     * @return int|false ID del nuevo presupuesto creado o false si ocurre un fallo
     */
    public function crear(PresupuestoDTO $dto): int|false
    {
        if (empty($dto->getDetalles())) {
            return false;
        }

        $this->db->begin_transaction();

        try {
            $sqlEnc = "INSERT INTO presupuestos
                        (folio, cliente_id, fecha, validez_dias, estado, subtotal,
                         descuento_tipo, descuento_valor, descuento, impuesto, total, observaciones)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmtEnc = $this->db->prepare($sqlEnc);
            if (!$stmtEnc) {
                throw new RuntimeException('No se pudo preparar la inserción del presupuesto.');
            }

            $folio = $dto->getFolio();
            $clienteId = $dto->getClienteId();
            $fecha = $dto->getFecha();
            $validez = $dto->getValidezDias();
            $estado = $dto->getEstado();
            $subtotal = $dto->getSubtotal();
            $impuesto = $dto->getImpuesto();
            $total = $dto->getTotal();
            $obs = $dto->getObservaciones();
            $descTipo = $dto->getDescuentoTipo();
            $descValor = $dto->getDescuentoValor();
            $descuento = $dto->getDescuento();

            $stmtEnc->bind_param(
                'sisisdsdddds',
                $folio,
                $clienteId,
                $fecha,
                $validez,
                $estado,
                $subtotal,
                $descTipo,
                $descValor,
                $descuento,
                $impuesto,
                $total,
                $obs
            );

            if (!$stmtEnc->execute()) {
                $stmtEnc->close();
                throw new RuntimeException('Error al guardar el encabezado del presupuesto.');
            }

            $presupuestoId = (int) $this->db->insert_id;
            $stmtEnc->close();

            $this->insertarDetalles($presupuestoId, $dto->getDetalles());

            $this->db->commit();
            $dto->setId($presupuestoId);
            return $presupuestoId;
        } catch (Throwable $e) {
            $this->db->rollback();
            error_log('Error PresupuestoDAO::crear - ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Actualiza de forma transaccional el encabezado y reemplaza las partidas de un presupuesto.
     *
     * @param PresupuestoDTO $dto Presupuesto con ID y nuevas partidas
     * @return bool True si la transacción completó exitosamente
     */
    public function actualizar(PresupuestoDTO $dto): bool
    {
        if ($dto->getId() === null || empty($dto->getDetalles())) {
            return false;
        }

        $this->db->begin_transaction();

        try {
            $sqlEnc = "UPDATE presupuestos
                       SET folio = ?, cliente_id = ?, fecha = ?, validez_dias = ?, estado = ?,
                           subtotal = ?, descuento_tipo = ?, descuento_valor = ?, descuento = ?,
                           impuesto = ?, total = ?, observaciones = ?
                       WHERE id = ?";

            $stmtEnc = $this->db->prepare($sqlEnc);
            if (!$stmtEnc) {
                throw new RuntimeException('No se pudo preparar la actualización del presupuesto.');
            }

            $folio = $dto->getFolio();
            $clienteId = $dto->getClienteId();
            $fecha = $dto->getFecha();
            $validez = $dto->getValidezDias();
            $estado = $dto->getEstado();
            $subtotal = $dto->getSubtotal();
            $impuesto = $dto->getImpuesto();
            $total = $dto->getTotal();
            $obs = $dto->getObservaciones();
            $id = $dto->getId();
            $descTipo = $dto->getDescuentoTipo();
            $descValor = $dto->getDescuentoValor();
            $descuento = $dto->getDescuento();

            $stmtEnc->bind_param(
                'sisisdsddddsi',
                $folio,
                $clienteId,
                $fecha,
                $validez,
                $estado,
                $subtotal,
                $descTipo,
                $descValor,
                $descuento,
                $impuesto,
                $total,
                $obs,
                $id
            );

            if (!$stmtEnc->execute()) {
                $stmtEnc->close();
                throw new RuntimeException('Error al actualizar el encabezado del presupuesto.');
            }
            $stmtEnc->close();

            // Eliminar detalles previos y registrar las partidas vigentes
            $stmtDel = $this->db->prepare("DELETE FROM presupuesto_detalles WHERE presupuesto_id = ?");
            if (!$stmtDel) {
                throw new RuntimeException('Error preparando limpieza de partidas.');
            }
            $stmtDel->bind_param('i', $id);
            if (!$stmtDel->execute()) {
                $stmtDel->close();
                throw new RuntimeException('No se pudieron limpiar las partidas anteriores.');
            }
            $stmtDel->close();

            $this->insertarDetalles($id, $dto->getDetalles());

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollback();
            error_log('Error PresupuestoDAO::actualizar - ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Método auxiliar privado para insertar partidas en `presupuesto_detalles`.
     *
     * @param int                     $presupuestoId ID del encabezado
     * @param PresupuestoDetalleDTO[] $detalles      Partidas a registrar
     * @return void
     * @throws RuntimeException Si falla alguna inserción
     */
    private function insertarDetalles(int $presupuestoId, array $detalles): void
    {
        $sqlDet = "INSERT INTO presupuesto_detalles
                    (presupuesto_id, producto_id, cantidad, descripcion, precio_unitario, subtotal)
                   VALUES (?, ?, ?, ?, ?, ?)";

        $stmtDet = $this->db->prepare($sqlDet);
        if (!$stmtDet) {
            throw new RuntimeException('No se pudo preparar la inserción de detalles.');
        }

        foreach ($detalles as $item) {
            $prodId = $item->getProductoId();
            $cantidad = $item->getCantidad();
            $descripcion = $item->getDescripcion();
            $precioUnit = $item->getPrecioUnitario();
            $subItem = $item->getSubtotal();

            $stmtDet->bind_param(
                'iiisdd',
                $presupuestoId,
                $prodId,
                $cantidad,
                $descripcion,
                $precioUnit,
                $subItem
            );

            if (!$stmtDet->execute()) {
                $stmtDet->close();
                throw new RuntimeException('Fallo al insertar una partida del presupuesto.');
            }
        }

        $stmtDet->close();
    }

    /**
     * Actualiza únicamente el estado de un presupuesto ('pendiente', 'aprobado', 'rechazado', 'pagado').
     *
     * @param int    $id     ID del presupuesto
     * @param string $estado Nuevo estado válido
     * @return bool True si se actualizó correctamente
     */
    public function cambiarEstado(int $id, string $estado): bool
    {
        $estado = strtolower(trim($estado));
        if (!in_array($estado, PresupuestoDTO::ESTADOS_VALIDOS, true)) {
            return false;
        }

        $sql = "UPDATE presupuestos SET estado = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('si', $estado, $id);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Duplica un presupuesto existente asignándole un nuevo folio consecutivo,
     * fecha actual y estado 'pendiente'.
     *
     * @param int $idOriginal ID del presupuesto base a clonar
     * @return int|false Nuevo ID generado o false si falla
     */
    public function duplicar(int $idOriginal): int|false
    {
        $original = $this->obtenerPorId($idOriginal);
        if (!$original) {
            return false;
        }

        $nuevoDto = new PresupuestoDTO(
            null,
            $this->generarSiguienteFolio(),
            $original->getClienteId(),
            date('Y-m-d'),
            $original->getValidezDias(),
            'pendiente',
            $original->getSubtotal(),
            $original->getImpuesto(),
            $original->getTotal(),
            $original->getObservaciones(),
            null,
            $original->getDetalles(),
            [],
            0.00,
            0,
            $original->getDescuentoTipo(),
            $original->getDescuentoValor(),
            $original->getDescuento()
        );

        return $this->crear($nuevoDto);
    }

    /**
     * Elimina un presupuesto y sus detalles asociados (ON DELETE CASCADE).
     *
     * @param int $id ID del presupuesto a eliminar
     * @return bool True si el registro fue eliminado
     */
    public function eliminar(int $id): bool
    {
        $sql = "DELETE FROM presupuestos WHERE id = ?";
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
     * Calcula los indicadores clave (KPIs) y desglose por estado para el Dashboard
     * y encabezados resumen, respetando filtros opcionales por rango de fechas.
     *
     * @param string|null $fechaInicio Fecha inicial YYYY-MM-DD
     * @param string|null $fechaFin    Fecha final YYYY-MM-DD
     * @return array<string, mixed> Arreglo asociativo de métricas
     */
    public function obtenerMetricas(?string $fechaInicio = null, ?string $fechaFin = null): array
    {
        $sql = "SELECT
                    COUNT(*) AS total_presupuestos,
                    COALESCE(SUM(total), 0) AS monto_total_cotizado,
                    SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) AS cant_pendientes,
                    COALESCE(SUM(CASE WHEN estado = 'pendiente' THEN total ELSE 0 END), 0) AS monto_pendientes,
                    SUM(CASE WHEN estado = 'aprobado' THEN 1 ELSE 0 END) AS cant_aprobados,
                    COALESCE(SUM(CASE WHEN estado = 'aprobado' THEN total ELSE 0 END), 0) AS monto_aprobados,
                    SUM(CASE WHEN estado = 'pagado' THEN 1 ELSE 0 END) AS cant_pagados,
                    COALESCE(SUM(CASE WHEN estado = 'pagado' THEN total ELSE 0 END), 0) AS monto_pagados,
                    SUM(CASE WHEN estado = 'rechazado' THEN 1 ELSE 0 END) AS cant_rechazados,
                    COALESCE(SUM(CASE WHEN estado = 'rechazado' THEN total ELSE 0 END), 0) AS monto_rechazados
                FROM presupuestos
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

        $stmt = $this->db->prepare($sql);
        $metricas = [
            'total_presupuestos' => 0,
            'monto_total_cotizado' => 0.00,
            'cant_pendientes' => 0,
            'monto_pendientes' => 0.00,
            'cant_aprobados' => 0,
            'monto_aprobados' => 0.00,
            'cant_pagados' => 0,
            'monto_pagados' => 0.00,
            'cant_rechazados' => 0,
            'monto_rechazados' => 0.00,
            'total_clientes' => 0,
            'total_productos' => 0,
        ];

        if ($stmt) {
            if ($types !== '') {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            if ($row = $stmt->get_result()->fetch_assoc()) {
                foreach ($row as $k => $v) {
                    $metricas[$k] = str_starts_with($k, 'monto_') ? round((float) $v, 2) : (int) $v;
                }
            }
            $stmt->close();
        }

        $resCli = $this->db->query("SELECT COUNT(*) AS c FROM clientes");
        if ($resCli && $r = $resCli->fetch_assoc()) {
            $metricas['total_clientes'] = (int) $r['c'];
        }

        $resProd = $this->db->query("SELECT COUNT(*) AS c FROM productos WHERE estado = 1");
        if ($resProd && $r = $resProd->fetch_assoc()) {
            $metricas['total_productos'] = (int) $r['c'];
        }

        return $metricas;
    }

    /**
     * Obtiene las estadísticas mensuales consolidadas de los últimos N meses (por defecto 3):
     * monto cotizado, monto aprobado/pagado, monto cobrado en pagos y cantidad de presupuestos.
     *
     * @param int $meses Número de meses recientes a incluir (incluyendo el mes actual)
     * @return array<int, array<string, mixed>>
     */
    public function obtenerEstadisticasUltimosMeses(int $meses = 3): array
    {
        $meses = max(1, min(12, $meses));
        $nombresMes = [
            1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
            5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
        ];

        $hoy = new DateTimeImmutable('first day of this month');
        $inicioObj = $hoy->modify('-' . ($meses - 1) . ' months');
        $fechaInicio = $inicioObj->format('Y-m-01');

        $serie = [];
        for ($i = 0; $i < $meses; $i++) {
            $m = $inicioObj->modify("+{$i} months");
            $clave = $m->format('Y-m');
            $numMes = (int) $m->format('n');
            $serie[$clave] = [
                'mes_clave' => $clave,
                'etiqueta' => ($nombresMes[$numMes] ?? $m->format('M')) . ' ' . $m->format('Y'),
                'cantidad' => 0,
                'monto_cotizado' => 0.00,
                'monto_aprobado_pagado' => 0.00,
                'monto_cobrado' => 0.00,
            ];
        }

        $sqlPres = "SELECT DATE_FORMAT(fecha, '%Y-%m') AS mes,
                           COUNT(*) AS cantidad,
                           COALESCE(SUM(total), 0) AS monto_cotizado,
                           COALESCE(SUM(CASE WHEN estado IN ('aprobado', 'pagado') THEN total ELSE 0 END), 0) AS monto_aprobado_pagado
                    FROM presupuestos
                    WHERE fecha >= ?
                    GROUP BY DATE_FORMAT(fecha, '%Y-%m')
                    ORDER BY mes ASC";
        $stmtP = $this->db->prepare($sqlPres);
        if ($stmtP) {
            $stmtP->bind_param('s', $fechaInicio);
            $stmtP->execute();
            $resP = $stmtP->get_result();
            while ($r = $resP->fetch_assoc()) {
                $clave = (string) ($r['mes'] ?? '');
                if (isset($serie[$clave])) {
                    $serie[$clave]['cantidad'] = (int) ($r['cantidad'] ?? 0);
                    $serie[$clave]['monto_cotizado'] = round((float) ($r['monto_cotizado'] ?? 0), 2);
                    $serie[$clave]['monto_aprobado_pagado'] = round((float) ($r['monto_aprobado_pagado'] ?? 0), 2);
                }
            }
            $stmtP->close();
        }

        $checkPagos = $this->db->query("SHOW TABLES LIKE 'presupuesto_pagos'");
        if ($checkPagos && $checkPagos->num_rows > 0) {
            $checkPagos->free();
            $sqlPagos = "SELECT DATE_FORMAT(fecha_pago, '%Y-%m') AS mes,
                                COALESCE(SUM(monto), 0) AS monto_cobrado
                         FROM presupuesto_pagos
                         WHERE fecha_pago >= ?
                         GROUP BY DATE_FORMAT(fecha_pago, '%Y-%m')
                         ORDER BY mes ASC";
            $stmtPg = $this->db->prepare($sqlPagos);
            if ($stmtPg) {
                $stmtPg->bind_param('s', $fechaInicio);
                $stmtPg->execute();
                $resPg = $stmtPg->get_result();
                while ($r = $resPg->fetch_assoc()) {
                    $clave = (string) ($r['mes'] ?? '');
                    if (isset($serie[$clave])) {
                        $serie[$clave]['monto_cobrado'] = round((float) ($r['monto_cobrado'] ?? 0), 2);
                    }
                }
                $stmtPg->close();
            }
        } elseif ($checkPagos) {
            $checkPagos->free();
        }

        return array_values($serie);
    }
}

