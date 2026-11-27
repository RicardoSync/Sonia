<?php
/**
 * Archivo: ClienteController.php
 * Tipo: Controller (Controlador HTTP / AJAX)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Controlador que orquesta todas las operaciones CRUD del módulo de Clientes.
 * Valida entradas del usuario, aplica filtros por fecha de registro, construye
 * instancias de ClienteDTO y delega la persistencia en ClienteDAO.
 */

require_once __DIR__ . '/../DAO/ClienteDAO.php';
require_once __DIR__ . '/../DAO/PresupuestoDAO.php';
require_once __DIR__ . '/../DAO/PagoPresupuestoDAO.php';
require_once __DIR__ . '/../DTO/ClienteDTO.php';

class ClienteController
{
    /** @var ClienteDAO Objeto de acceso a datos de clientes */
    private ClienteDAO $clienteDAO;

    /** @var PresupuestoDAO Acceso a datos de presupuestos */
    private PresupuestoDAO $presupuestoDAO;

    /** @var PagoPresupuestoDAO Acceso a datos de pagos */
    private PagoPresupuestoDAO $pagoDAO;

    /**
     * Constructor de ClienteController.
     *
     * @param mysqli $conexion Conexión activa configurada en Includes/config.php
     */
    public function __construct(mysqli $conexion)
    {
        $this->clienteDAO = new ClienteDAO($conexion);
        $this->presupuestoDAO = new PresupuestoDAO($conexion);
        $this->pagoDAO = new PagoPresupuestoDAO($conexion);
    }

    /**
     * Lista clientes aplicando filtros opcionales de rango de fechas y texto.
     *
     * @param array<string, mixed> $filtros Parámetros GET/POST (fecha_inicio, fecha_fin, busqueda)
     * @return array<string, mixed>
     */
    public function listar(array $filtros = []): array
    {
        $fechaInicio = !empty($filtros['fecha_inicio']) ? trim((string) $filtros['fecha_inicio']) : null;
        $fechaFin = !empty($filtros['fecha_fin']) ? trim((string) $filtros['fecha_fin']) : null;
        $busqueda = !empty($filtros['busqueda']) ? trim((string) $filtros['busqueda']) : null;

        $clientes = $this->clienteDAO->listar($fechaInicio, $fechaFin, $busqueda);
        $data = array_map(static fn(ClienteDTO $c) => $c->toArray(), $clientes);

        return [
            'ok' => true,
            'data' => $data,
            'total' => count($data),
        ];
    }

    /**
     * Obtiene el detalle de un cliente por su ID.
     *
     * @param int $id ID del cliente
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de cliente inválido.'];
        }

        $cliente = $this->clienteDAO->obtenerPorId($id);
        if (!$cliente) {
            return ['ok' => false, 'mensaje' => 'El cliente solicitado no existe.'];
        }

        return [
            'ok' => true,
            'data' => $cliente->toArray(),
        ];
    }

    /**
     * Obtiene el perfil completo de un cliente: datos generales, resumen financiero,
     * lista de sus presupuestos (con saldos) e historial completo de pagos/recibos.
     *
     * @param int $id ID del cliente
     * @return array<string, mixed>
     */
    public function perfil(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de cliente inválido.'];
        }

        $cliente = $this->clienteDAO->obtenerPorId($id);
        if (!$cliente) {
            return ['ok' => false, 'mensaje' => 'El cliente solicitado no existe.'];
        }

        $presupuestos = $this->presupuestoDAO->listar(null, null, null, $id);
        $pagos = $this->pagoDAO->listarPorCliente($id);

        $presupuestosArr = [];
        $montoCotizado = 0.00;
        $montoAprobadoPagado = 0.00;
        $saldoPendiente = 0.00;
        $cantAprobados = 0;
        $cantPagados = 0;

        foreach ($presupuestos as $p) {
            $arr = $p->toArray();
            $presupuestosArr[] = $arr;
            $montoCotizado += $p->getTotal();

            if ($p->getEstado() === 'aprobado') {
                $cantAprobados++;
                $montoAprobadoPagado += $p->getTotal();
                $saldoPendiente += $p->getSaldoRestante();
            } elseif ($p->getEstado() === 'pagado') {
                $cantPagados++;
                $montoAprobadoPagado += $p->getTotal();
            }
        }

        $totalPagado = 0.00;
        $pagosArr = [];
        foreach ($pagos as $pg) {
            $totalPagado += $pg->getMonto();
            $pagosArr[] = $pg->toArray();
        }

        return [
            'ok' => true,
            'cliente' => $cliente->toArray(),
            'resumen' => [
                'total_presupuestos' => count($presupuestosArr),
                'cant_aprobados' => $cantAprobados,
                'cant_pagados' => $cantPagados,
                'monto_cotizado' => round($montoCotizado, 2),
                'monto_aprobado_pagado' => round($montoAprobadoPagado, 2),
                'total_pagado' => round($totalPagado, 2),
                'saldo_pendiente' => round($saldoPendiente, 2),
                'total_pagos' => count($pagosArr),
            ],
            'presupuestos' => $presupuestosArr,
            'pagos' => $pagosArr,
        ];
    }

    /**
     * Valida y registra un nuevo cliente.
     *
     * @param array<string, mixed> $input Datos del formulario
     * @return array<string, mixed>
     */
    public function crear(array $input): array
    {
        $dto = ClienteDTO::fromArray($input);

        if ($dto->getNombre() === '') {
            return ['ok' => false, 'mensaje' => 'El nombre del cliente es obligatorio.'];
        }

        if ($dto->getTelefono() === '') {
            return ['ok' => false, 'mensaje' => 'El teléfono del cliente es obligatorio.'];
        }

        if ($dto->getCorreo() !== null && !filter_var($dto->getCorreo(), FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'mensaje' => 'El correo electrónico proporcionado no es válido.'];
        }

        $nuevoId = $this->clienteDAO->crear($dto);
        if ($nuevoId === false) {
            return ['ok' => false, 'mensaje' => 'Error al registrar el cliente en la base de datos.'];
        }

        $creado = $this->clienteDAO->obtenerPorId($nuevoId);
        return [
            'ok' => true,
            'mensaje' => 'Cliente registrado exitosamente.',
            'data' => $creado ? $creado->toArray() : $dto->toArray(),
        ];
    }

    /**
     * Valida y actualiza un cliente existente.
     *
     * @param array<string, mixed> $input Datos del formulario incluyendo `id`
     * @return array<string, mixed>
     */
    public function actualizar(array $input): array
    {
        $dto = ClienteDTO::fromArray($input);

        if ($dto->getId() === null || $dto->getId() <= 0) {
            return ['ok' => false, 'mensaje' => 'Identificador de cliente no válido.'];
        }

        if (!$this->clienteDAO->obtenerPorId($dto->getId())) {
            return ['ok' => false, 'mensaje' => 'El cliente que intentas editar no existe.'];
        }

        if ($dto->getNombre() === '') {
            return ['ok' => false, 'mensaje' => 'El nombre del cliente es obligatorio.'];
        }

        if ($dto->getTelefono() === '') {
            return ['ok' => false, 'mensaje' => 'El teléfono del cliente es obligatorio.'];
        }

        if ($dto->getCorreo() !== null && !filter_var($dto->getCorreo(), FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'mensaje' => 'El correo electrónico proporcionado no es válido.'];
        }

        if ($this->clienteDAO->actualizar($dto)) {
            return [
                'ok' => true,
                'mensaje' => 'Datos del cliente actualizados correctamente.',
                'data' => $dto->toArray(),
            ];
        }

        return ['ok' => false, 'mensaje' => 'No se pudieron actualizar los datos del cliente.'];
    }

    /**
     * Elimina un cliente por su ID.
     *
     * @param int $id ID del cliente a eliminar
     * @return array<string, mixed>
     */
    public function eliminar(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de cliente inválido.'];
        }

        if ($this->clienteDAO->eliminar($id)) {
            return [
                'ok' => true,
                'mensaje' => 'Cliente eliminado correctamente.',
            ];
        }

        return ['ok' => false, 'mensaje' => 'No fue posible eliminar el cliente o ya no existe.'];
    }
}

// Punto de entrada HTTP/AJAX para peticiones desde assets/js/modulos/clientes/clientes.js
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_once __DIR__ . '/../Includes/config.php';
    require_once __DIR__ . '/../Includes/auth.php';
    exigirSesionApi();
    header('Content-Type: application/json; charset=utf-8');

    $rawJson = file_get_contents('php://input');
    $jsonBody = !empty($rawJson) ? (json_decode($rawJson, true) ?: []) : [];
    $payload = array_merge($_GET, $_POST, $jsonBody);

    $controller = new ClienteController($conexion);
    $accion = $payload['accion'] ?? 'listar';

    $respuesta = match ($accion) {
        'listar' => $controller->listar($payload),
        'obtener' => $controller->obtener((int) ($payload['id'] ?? 0)),
        'perfil' => $controller->perfil((int) ($payload['id'] ?? 0)),
        'crear' => $controller->crear($payload),
        'actualizar' => $controller->actualizar($payload),
        'eliminar' => $controller->eliminar((int) ($payload['id'] ?? 0)),
        default => ['ok' => false, 'mensaje' => 'Acción no válida en ClienteController.'],
    };

    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

