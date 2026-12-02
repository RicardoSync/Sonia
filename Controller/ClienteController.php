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
 * También genera el estado de cuenta del cliente en PDF.
 */

require_once __DIR__ . '/../DAO/ClienteDAO.php';
require_once __DIR__ . '/../DAO/PresupuestoDAO.php';
require_once __DIR__ . '/../DAO/PagoPresupuestoDAO.php';
require_once __DIR__ . '/../DAO/EmpresaDAO.php';
require_once __DIR__ . '/../Includes/PdfHelper.php';
require_once __DIR__ . '/../DTO/ClienteDTO.php';

class ClienteController
{
    /** @var ClienteDAO Objeto de acceso a datos de clientes */
    private ClienteDAO $clienteDAO;

    /** @var PresupuestoDAO Acceso a datos de presupuestos */
    private PresupuestoDAO $presupuestoDAO;

    /** @var PagoPresupuestoDAO Acceso a datos de pagos */
    private PagoPresupuestoDAO $pagoDAO;

    /** @var EmpresaDAO Datos de la empresa emisora (encabezado del PDF) */
    private EmpresaDAO $empresaDAO;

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
        $this->empresaDAO = new EmpresaDAO($conexion);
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
     * Genera el estado de cuenta del cliente en PDF: presupuestos aprobados/pagados con
     * su saldo, cotizaciones pendientes de aprobación y el historial de abonos.
     * Usa los mismos criterios que el perfil del cliente: el saldo pendiente solo
     * considera presupuestos aprobados; los rechazados no se incluyen.
     *
     * @param int  $id        ID del cliente
     * @param bool $descargar true = descarga, false = abrir en el navegador
     * @return void
     */
    public function generarEstadoCuentaPDF(int $id, bool $descargar = false): void
    {
        $cliente = $id > 0 ? $this->clienteDAO->obtenerPorId($id) : null;
        if (!$cliente) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'El cliente solicitado no existe.';
            exit;
        }

        $empresa = $this->empresaDAO->obtenerEmpresa();
        $presupuestos = $this->presupuestoDAO->listar(null, null, null, $id);
        $pagos = array_reverse($this->pagoDAO->listarPorCliente($id)); // Orden cronológico

        $html = $this->construirHtmlEstadoCuenta($cliente->toArray(), $empresa, $presupuestos, $pagos);
        $nombre = 'Estado_de_cuenta_' . preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $cliente->getNombre())
            . '_' . date('Y-m-d') . '.pdf';

        PdfHelper::enviar($html, $nombre, $descargar);
    }

    /**
     * Construye el HTML del estado de cuenta para Dompdf.
     *
     * @param array<string, mixed> $cliente      Datos del cliente
     * @param EmpresaDTO           $empresa      Empresa emisora
     * @param PresupuestoDTO[]     $presupuestos Presupuestos del cliente
     * @param PagoPresupuestoDTO[] $pagos        Abonos en orden cronológico
     * @return string
     */
    private function construirHtmlEstadoCuenta(array $cliente, EmpresaDTO $empresa, array $presupuestos, array $pagos): string
    {
        $e = static fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $m = static fn(float $v): string => PdfHelper::moneda($v);
        $td = 'padding:7px 8px;border-bottom:1px solid #E2E8F0;';
        $th = 'padding:8px;font-size:9.5px;';

        $etiquetas = [
            'pendiente' => ['#FEF3C7', '#92400E', 'Pendiente'],
            'aprobado' => ['#D1FAE5', '#065F46', 'Aprobado'],
            'pagado' => ['#DBEAFE', '#1E40AF', 'Pagado'],
        ];
        $badge = static function (string $estado) use ($etiquetas): string {
            [$bg, $fg, $txt] = $etiquetas[$estado] ?? $etiquetas['pendiente'];
            return '<span style="padding:2px 7px;border-radius:8px;font-size:8.5px;font-weight:bold;background:' . $bg . ';color:' . $fg . ';">' . $txt . '</span>';
        };

        // 1. Presupuestos que generan cargo (aprobados y pagados)
        $filasCargo = '';
        $totalCargado = 0.00;
        $abonadoCargos = 0.00;
        $saldoPendiente = 0.00;
        $filasPendientes = '';
        $totalPorAprobar = 0.00;

        foreach ($presupuestos as $p) {
            $estado = $p->getEstado();
            if ($estado === 'aprobado' || $estado === 'pagado') {
                $saldo = $estado === 'aprobado' ? $p->getSaldoRestante() : 0.00;
                $totalCargado += $p->getTotal();
                $abonadoCargos += $p->getTotalPagado();
                $saldoPendiente += $saldo;
                $filasCargo .= '<tr>
                    <td style="' . $td . 'font-weight:bold;">' . $e($p->getFolio()) . '</td>
                    <td style="' . $td . 'text-align:center;">' . PdfHelper::fechaLatina($p->getFecha()) . '</td>
                    <td style="' . $td . 'text-align:center;">' . $badge($estado) . '</td>
                    <td style="' . $td . 'text-align:right;">' . $m($p->getTotal()) . '</td>
                    <td style="' . $td . 'text-align:right;color:#065F46;">' . $m($p->getTotalPagado()) . '</td>
                    <td style="' . $td . 'text-align:right;font-weight:bold;' . ($saldo > 0 ? 'color:#B91C1C;' : '') . '">' . $m($saldo) . '</td>
                </tr>';
            } elseif ($estado === 'pendiente') {
                $totalPorAprobar += $p->getTotal();
                $filasPendientes .= '<tr>
                    <td style="' . $td . 'font-weight:bold;">' . $e($p->getFolio()) . '</td>
                    <td style="' . $td . 'text-align:center;">' . PdfHelper::fechaLatina($p->getFecha()) . '</td>
                    <td style="' . $td . 'text-align:center;">' . PdfHelper::fechaLatina($p->getFechaVencimiento()) . '</td>
                    <td style="' . $td . 'text-align:right;">' . $m($p->getTotal()) . '</td>
                </tr>';
            }
        }

        if ($filasCargo === '') {
            $filasCargo = '<tr><td colspan="6" style="' . $td . 'text-align:center;color:#64748B;">Sin presupuestos aprobados.</td></tr>';
        } else {
            $filasCargo .= '<tr style="background-color:#F1F5F9;font-weight:bold;">
                <td colspan="3" style="padding:8px;text-align:right;">Totales:</td>
                <td style="padding:8px;text-align:right;">' . $m($totalCargado) . '</td>
                <td style="padding:8px;text-align:right;color:#065F46;">' . $m($abonadoCargos) . '</td>
                <td style="padding:8px;text-align:right;color:#B91C1C;">' . $m($saldoPendiente) . '</td>
            </tr>';
        }

        $bloquePendientes = '';
        if ($filasPendientes !== '') {
            $bloquePendientes = '
            <div style="font-size:10.5px;font-weight:bold;color:#0F172A;margin:18px 0 6px;">Cotizaciones pendientes de aprobación</div>
            <div style="font-size:9px;color:#64748B;margin-bottom:6px;">Informativo: no se suman al saldo hasta ser aprobadas.</div>
            <table>
                <thead><tr style="background-color:#E2E8F0;color:#0F172A;">
                    <th style="' . $th . 'text-align:left;width:30%;">Folio</th>
                    <th style="' . $th . 'text-align:center;width:22%;">Emisión</th>
                    <th style="' . $th . 'text-align:center;width:22%;">Vigente hasta</th>
                    <th style="' . $th . 'text-align:right;width:26%;">Total</th>
                </tr></thead>
                <tbody>' . $filasPendientes . '
                    <tr style="background-color:#F1F5F9;font-weight:bold;">
                        <td colspan="3" style="padding:8px;text-align:right;">Total por aprobar:</td>
                        <td style="padding:8px;text-align:right;">' . $m($totalPorAprobar) . '</td>
                    </tr>
                </tbody>
            </table>';
        }

        // 2. Historial de abonos
        $filasPagos = '';
        $totalAbonado = 0.00;
        foreach ($pagos as $pg) {
            $meta = $pg->getMeta();
            $totalAbonado += $pg->getMonto();
            $metodo = $e($pg->getMetodoPago()) . ($pg->getReferencia() ? '<br><span style="color:#64748B;font-size:8.5px;">Ref. ' . $e($pg->getReferencia()) . '</span>' : '');
            $filasPagos .= '<tr>
                <td style="' . $td . 'text-align:center;">' . PdfHelper::fechaLatina($pg->getFechaPago()) . '</td>
                <td style="' . $td . 'font-weight:bold;">' . $e($pg->getFolioRecibo()) . '</td>
                <td style="' . $td . '">' . $e($meta['presupuesto_folio'] ?? '') . '</td>
                <td style="' . $td . '">' . $metodo . '</td>
                <td style="' . $td . 'text-align:right;font-weight:bold;color:#065F46;">' . $m($pg->getMonto()) . '</td>
                <td style="' . $td . 'text-align:right;">' . $m($pg->getSaldoRestante()) . '</td>
            </tr>';
        }
        if ($filasPagos === '') {
            $filasPagos = '<tr><td colspan="6" style="' . $td . 'text-align:center;color:#64748B;">Sin abonos registrados.</td></tr>';
        }

        $logo = PdfHelper::logoDataUri($empresa->getRutaLogotipo());
        $bloqueLogo = $logo !== ''
            ? '<img src="' . $logo . '" style="max-height:62px;max-width:190px;margin-bottom:6px;" alt="Logo">'
            : '';

        $tarjeta = static fn(string $titulo, string $valor, string $color): string =>
            '<td style="width:25%;padding:0 4px;">
                <div style="border:1px solid #E2E8F0;border-radius:6px;padding:9px 10px;">
                    <div style="font-size:8.5px;text-transform:uppercase;color:#64748B;font-weight:bold;">' . $titulo . '</div>
                    <div style="font-size:14px;font-weight:bold;color:' . $color . ';margin-top:3px;">' . $valor . '</div>
                </div>
            </td>';

        return '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Estado de cuenta - ' . $e($cliente['nombre'] ?? '') . '</title>
    <style>
        @page { margin: 34px 38px 52px 38px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #1E293B; line-height: 1.4; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .footer-fixed { position: fixed; bottom: -30px; left: 0; right: 0; height: 24px; border-top: 1px solid #CBD5E1; padding-top: 5px; font-size: 8.5px; color: #64748B; }
    </style>
</head>
<body>
    <div class="footer-fixed">
        Documento generado con <strong>Sonia</strong> &bull; Desarrollado por <strong>Software Escobedo</strong>
    </div>

    <table style="margin-bottom:16px;border-bottom:2px solid #1D4ED8;padding-bottom:12px;">
        <tr>
            <td style="width:60%;vertical-align:top;">
                ' . $bloqueLogo . '
                <div style="font-size:13px;font-weight:bold;color:#0F172A;">' . $e($empresa->getNombre()) . '</div>
                <div style="font-size:9.5px;color:#475569;margin-top:2px;">
                    <strong>RFC:</strong> ' . $e($empresa->getRfc()) . '<br>
                    ' . $e($empresa->getDireccion()) . '<br>
                    <strong>Tel:</strong> ' . $e($empresa->getTelefono()) . ' &nbsp;|&nbsp; <strong>Correo:</strong> ' . $e($empresa->getCorreo()) . '
                </div>
            </td>
            <td style="width:40%;vertical-align:top;text-align:right;">
                <div style="font-size:19px;font-weight:bold;color:#1D4ED8;letter-spacing:0.5px;">ESTADO DE CUENTA</div>
                <div style="font-size:9.5px;color:#475569;margin-top:6px;">
                    <strong>Fecha de corte:</strong> ' . date('d/m/Y') . '
                </div>
            </td>
        </tr>
    </table>

    <table style="margin-bottom:14px;background-color:#F8FAFC;border:1px solid #E2E8F0;">
        <tr>
            <td style="padding:10px 14px;">
                <div style="font-size:9px;font-weight:bold;text-transform:uppercase;color:#2563EB;margin-bottom:3px;">Cliente</div>
                <div style="font-size:12.5px;font-weight:bold;color:#0F172A;">' . $e($cliente['nombre'] ?? '') . '</div>
                <div style="font-size:9.5px;color:#475569;margin-top:3px;">
                    <strong>Teléfono:</strong> ' . $e(($cliente['telefono'] ?? '') ?: 'N/D') . '
                    ' . (!empty($cliente['correo']) ? ' &nbsp;|&nbsp; <strong>Correo:</strong> ' . $e($cliente['correo']) : '') . '
                    ' . (!empty($cliente['direccion']) ? '<br><strong>Dirección:</strong> ' . $e($cliente['direccion']) : '') . '
                </div>
            </td>
        </tr>
    </table>

    <table style="margin:0 -4px 16px;">
        <tr>
            ' . $tarjeta('Total aprobado', $m($totalCargado), '#0F172A') . '
            ' . $tarjeta('Total abonado', $m($totalAbonado), '#065F46') . '
            ' . $tarjeta('Saldo pendiente', $m($saldoPendiente), $saldoPendiente > 0 ? '#B91C1C' : '#065F46') . '
            ' . $tarjeta('Por aprobar', $m($totalPorAprobar), '#92400E') . '
        </tr>
    </table>

    <div style="font-size:10.5px;font-weight:bold;color:#0F172A;margin-bottom:6px;">Presupuestos aprobados</div>
    <table>
        <thead><tr style="background-color:#0F172A;color:#FFFFFF;">
            <th style="' . $th . 'text-align:left;width:20%;">Folio</th>
            <th style="' . $th . 'text-align:center;width:14%;">Fecha</th>
            <th style="' . $th . 'text-align:center;width:14%;">Estado</th>
            <th style="' . $th . 'text-align:right;width:17%;">Total</th>
            <th style="' . $th . 'text-align:right;width:17%;">Abonado</th>
            <th style="' . $th . 'text-align:right;width:18%;">Saldo</th>
        </tr></thead>
        <tbody>' . $filasCargo . '</tbody>
    </table>

    ' . $bloquePendientes . '

    <div style="font-size:10.5px;font-weight:bold;color:#0F172A;margin:18px 0 6px;">Historial de abonos</div>
    <table>
        <thead><tr style="background-color:#0F172A;color:#FFFFFF;">
            <th style="' . $th . 'text-align:center;width:13%;">Fecha</th>
            <th style="' . $th . 'text-align:left;width:17%;">Recibo</th>
            <th style="' . $th . 'text-align:left;width:18%;">Presupuesto</th>
            <th style="' . $th . 'text-align:left;width:20%;">Método</th>
            <th style="' . $th . 'text-align:right;width:16%;">Monto</th>
            <th style="' . $th . 'text-align:right;width:16%;">Saldo después</th>
        </tr></thead>
        <tbody>' . $filasPagos . '</tbody>
    </table>

    <table style="margin-top:16px;">
        <tr>
            <td style="width:58%;vertical-align:top;padding-right:16px;">
                <div style="padding:9px 12px;background-color:#F1F5F9;font-size:9.5px;color:#334155;">
                    <strong>Saldo pendiente con letra:</strong><br>' . $e(PdfHelper::numeroALetrasMXN($saldoPendiente)) . '
                </div>
            </td>
            <td style="width:42%;vertical-align:top;">
                <table style="border:1px solid #E2E8F0;">
                    <tr style="background-color:#1D4ED8;color:#FFFFFF;">
                        <td style="padding:9px 10px;font-size:11.5px;font-weight:bold;">SALDO PENDIENTE:</td>
                        <td style="padding:9px 10px;text-align:right;font-size:12.5px;font-weight:bold;">' . $m($saldoPendiente) . '</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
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

    $rawJson = file_get_contents('php://input');
    $jsonBody = !empty($rawJson) ? (json_decode($rawJson, true) ?: []) : [];
    $payload = array_merge($_GET, $_POST, $jsonBody);
    $accion = $payload['accion'] ?? 'listar';

    // El PDF se abre en una pestaña nueva: sin sesión redirige al login en lugar de responder JSON
    exigirSesionApi($accion === 'estado_cuenta_pdf');

    $controller = new ClienteController($conexion);

    if ($accion === 'estado_cuenta_pdf') {
        $controller->generarEstadoCuentaPDF((int) ($payload['id'] ?? 0), !empty($payload['descargar']));
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');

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

