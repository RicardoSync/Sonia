<?php
/**
 * Archivo: AhorroController.php
 * Tipo: Controller (Controlador HTTP / AJAX)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Controlador del módulo de Ahorro: registro de depósitos y retiros de ahorro
 * personal, independiente de ingresos y presupuestos. Valida montos y fechas,
 * evita retiros mayores al saldo y entrega el resumen de lo que se debería tener
 * ahorrado junto con la serie mensual del saldo acumulado.
 */

require_once __DIR__ . '/../DAO/AhorroDAO.php';
require_once __DIR__ . '/../DTO/AhorroDTO.php';

class AhorroController
{
    /** @var AhorroDAO Acceso a datos de movimientos de ahorro */
    private AhorroDAO $ahorroDAO;

    /**
     * Constructor de AhorroController.
     *
     * @param mysqli $conexion Conexión activa proveniente de Includes/config.php
     */
    public function __construct(mysqli $conexion)
    {
        $this->ahorroDAO = new AhorroDAO($conexion);
    }

    /**
     * Lista los movimientos aplicando filtros de fecha y tipo.
     * Incluye los totales del rango filtrado.
     *
     * @param array<string, mixed> $filtros Parámetros de filtrado
     * @return array<string, mixed>
     */
    public function listar(array $filtros = []): array
    {
        $fechaInicio = $this->fechaValida($filtros['fecha_inicio'] ?? null);
        $fechaFin = $this->fechaValida($filtros['fecha_fin'] ?? null);
        $tipo = !empty($filtros['tipo']) ? trim((string) $filtros['tipo']) : null;

        $movimientos = $this->ahorroDAO->listar($fechaInicio, $fechaFin, $tipo);

        $depositos = 0.00;
        $retiros = 0.00;
        foreach ($movimientos as $m) {
            if ($m->getTipo() === 'retiro') {
                $retiros += $m->getMonto();
            } else {
                $depositos += $m->getMonto();
            }
        }

        return [
            'ok' => true,
            'data' => array_map(static fn(AhorroDTO $m) => $m->toArray(), $movimientos),
            'total' => count($movimientos),
            'totales_filtro' => [
                'depositos' => round($depositos, 2),
                'retiros' => round($retiros, 2),
                'neto' => round($depositos - $retiros, 2),
            ],
        ];
    }

    /**
     * Devuelve el resumen general y la serie de los últimos 12 meses.
     *
     * @return array<string, mixed>
     */
    public function resumen(): array
    {
        return [
            'ok' => true,
            'resumen' => $this->ahorroDAO->resumen(),
            'serie' => $this->ahorroDAO->serieMensual(12),
        ];
    }

    /**
     * Obtiene un movimiento por su ID.
     *
     * @param int $id ID del movimiento
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de movimiento inválido.'];
        }

        $mov = $this->ahorroDAO->obtenerPorId($id);
        if (!$mov) {
            return ['ok' => false, 'mensaje' => 'El movimiento solicitado no existe.'];
        }

        return ['ok' => true, 'data' => $mov->toArray()];
    }

    /**
     * Valida y registra un nuevo movimiento de ahorro.
     *
     * @param array<string, mixed> $input Datos del formulario
     * @return array<string, mixed>
     */
    public function crear(array $input): array
    {
        $error = $this->validar($input);
        if ($error !== null) {
            return ['ok' => false, 'mensaje' => $error];
        }

        $dto = AhorroDTO::fromArray($input);
        $dto->setId(null);

        $error = $this->validarSaldo($dto, null);
        if ($error !== null) {
            return ['ok' => false, 'mensaje' => $error];
        }

        $nuevoId = $this->ahorroDAO->crear($dto);
        if ($nuevoId === false) {
            return ['ok' => false, 'mensaje' => 'Ocurrió un error al registrar el movimiento.'];
        }

        return [
            'ok' => true,
            'mensaje' => $dto->getTipo() === 'retiro' ? 'Retiro registrado correctamente.' : 'Ahorro registrado correctamente.',
            'data' => $dto->toArray(),
        ];
    }

    /**
     * Valida y actualiza un movimiento existente.
     *
     * @param array<string, mixed> $input Datos del formulario con `id`
     * @return array<string, mixed>
     */
    public function actualizar(array $input): array
    {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0 || !$this->ahorroDAO->obtenerPorId($id)) {
            return ['ok' => false, 'mensaje' => 'El movimiento que intentas editar no existe.'];
        }

        $error = $this->validar($input);
        if ($error !== null) {
            return ['ok' => false, 'mensaje' => $error];
        }

        $dto = AhorroDTO::fromArray($input);

        $error = $this->validarSaldo($dto, $id);
        if ($error !== null) {
            return ['ok' => false, 'mensaje' => $error];
        }

        if ($this->ahorroDAO->actualizar($dto)) {
            return ['ok' => true, 'mensaje' => 'Movimiento actualizado correctamente.', 'data' => $dto->toArray()];
        }

        return ['ok' => false, 'mensaje' => 'No se pudieron guardar los cambios del movimiento.'];
    }

    /**
     * Elimina un movimiento de ahorro.
     *
     * @param int $id ID del movimiento
     * @return array<string, mixed>
     */
    public function eliminar(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID inválido para eliminar.'];
        }

        $mov = $this->ahorroDAO->obtenerPorId($id);
        if (!$mov) {
            return ['ok' => false, 'mensaje' => 'El movimiento ya no existe.'];
        }

        if ($mov->getTipo() === 'deposito' && $this->ahorroDAO->saldo($id) < -0.001) {
            return [
                'ok' => false,
                'mensaje' => 'No puedes eliminar este depósito: tu ahorro quedaría en negativo. Elimina primero los retiros correspondientes.',
            ];
        }

        if ($this->ahorroDAO->eliminar($id)) {
            return ['ok' => true, 'mensaje' => 'Movimiento eliminado correctamente.'];
        }

        return ['ok' => false, 'mensaje' => 'No fue posible eliminar el movimiento o ya no existe.'];
    }

    /**
     * Valida campos obligatorios del formulario.
     *
     * @param array<string, mixed> $input Datos del formulario
     * @return string|null Mensaje de error o null si es válido
     */
    private function validar(array $input): ?string
    {
        if ($this->fechaValida($input['fecha'] ?? null) === null) {
            return 'Indica una fecha válida para el movimiento.';
        }

        if (!in_array((string) ($input['tipo'] ?? ''), AhorroDTO::TIPOS, true)) {
            return 'Selecciona si es un depósito o un retiro.';
        }

        if (!isset($input['monto']) || !is_numeric($input['monto']) || (float) $input['monto'] <= 0) {
            return 'Ingresa un monto mayor a 0.';
        }

        return null;
    }

    /**
     * Evita que un retiro deje el saldo de ahorro en negativo.
     *
     * @param AhorroDTO $dto       Movimiento a guardar
     * @param int|null  $excluirId ID del movimiento en edición
     * @return string|null Mensaje de error o null si es válido
     */
    private function validarSaldo(AhorroDTO $dto, ?int $excluirId): ?string
    {
        $saldoSinMovimiento = $this->ahorroDAO->saldo($excluirId);
        $saldoResultante = $saldoSinMovimiento + $dto->getMontoConSigno();
        if ($saldoResultante >= -0.001) {
            return null;
        }

        if ($dto->getTipo() === 'retiro' && $saldoSinMovimiento >= 0) {
            return 'El retiro supera lo ahorrado. Saldo disponible: $' . number_format($saldoSinMovimiento, 2) . '.';
        }

        return 'Con este cambio tu ahorro quedaría en negativo ($' . number_format($saldoResultante, 2)
            . '). Ajusta o elimina primero los retiros correspondientes.';
    }

    /**
     * Normaliza una fecha YYYY-MM-DD o devuelve null si no es válida.
     *
     * @param mixed $valor Valor recibido
     * @return string|null
     */
    private function fechaValida(mixed $valor): ?string
    {
        $valor = trim((string) ($valor ?? ''));
        if ($valor === '') {
            return null;
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        return ($dt && $dt->format('Y-m-d') === $valor) ? $valor : null;
    }
}

// Punto de entrada HTTP/AJAX para peticiones desde assets/js/modulos/ahorro/ahorro.js
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_once __DIR__ . '/../Includes/config.php';
    require_once __DIR__ . '/../Includes/auth.php';
    exigirSesionApi();
    header('Content-Type: application/json; charset=utf-8');

    $rawJson = file_get_contents('php://input');
    $jsonBody = !empty($rawJson) ? (json_decode($rawJson, true) ?: []) : [];
    $payload = array_merge($_GET, $_POST, $jsonBody);

    $controller = new AhorroController($conexion);
    $accion = $payload['accion'] ?? 'listar';

    $respuesta = match ($accion) {
        'listar' => $controller->listar($payload),
        'resumen' => $controller->resumen(),
        'obtener' => $controller->obtener((int) ($payload['id'] ?? 0)),
        'crear' => $controller->crear($payload),
        'actualizar' => $controller->actualizar($payload),
        'eliminar' => $controller->eliminar((int) ($payload['id'] ?? 0)),
        default => ['ok' => false, 'mensaje' => 'Acción no reconocida en AhorroController.'],
    };

    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}
