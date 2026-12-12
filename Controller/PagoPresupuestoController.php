<?php
/**
 * Archivo: PagoPresupuestoController.php
 * Tipo: Controller (Controlador HTTP / AJAX / Generador de Comprobante PDF)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Gestiona el registro, consulta y eliminación de pagos de presupuestos aprobados
 * (periodicidad semanal, quincenal o mensual) y genera comprobantes profesionales
 * de recibo en PDF mediante Dompdf con estado de cuenta, saldo restante y logotipo.
 */

require_once __DIR__ . '/../DAO/PagoPresupuestoDAO.php';
require_once __DIR__ . '/../DAO/PresupuestoDAO.php';
require_once __DIR__ . '/../DAO/EmpresaDAO.php';
require_once __DIR__ . '/../DTO/PagoPresupuestoDTO.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class PagoPresupuestoController
{
    private PagoPresupuestoDAO $pagoDAO;
    private PresupuestoDAO $presupuestoDAO;
    private EmpresaDAO $empresaDAO;

    public function __construct(mysqli $conexion)
    {
        $this->pagoDAO = new PagoPresupuestoDAO($conexion);
        $this->presupuestoDAO = new PresupuestoDAO($conexion);
        $this->empresaDAO = new EmpresaDAO($conexion);
    }

    /**
     * Lista pagos filtrados por presupuesto_id o cliente_id.
     */
    public function listar(array $filtros = []): array
    {
        $presupuestoId = !empty($filtros['presupuesto_id']) ? (int) $filtros['presupuesto_id'] : 0;
        $clienteId = !empty($filtros['cliente_id']) ? (int) $filtros['cliente_id'] : 0;

        if ($presupuestoId > 0) {
            $pagos = $this->pagoDAO->listarPorPresupuesto($presupuestoId);
        } elseif ($clienteId > 0) {
            $pagos = $this->pagoDAO->listarPorCliente($clienteId);
        } else {
            return ['ok' => false, 'mensaje' => 'Debes indicar un presupuesto o cliente para consultar pagos.'];
        }

        $data = array_map(static fn(PagoPresupuestoDTO $p) => $p->toArray(), $pagos);
        return [
            'ok' => true,
            'data' => $data,
            'total' => count($data),
        ];
    }

    /**
     * Historial de cobros con filtros (fecha_inicio, fecha_fin, metodo_pago, cliente_id, busqueda),
     * resumen del filtro completo (total cobrado, cantidad, promedio, desglose por método) y paginación
     * (pagina desde 1, por_pagina de 1 a 100, 30 por defecto).
     */
    public function historial(array $filtros = []): array
    {
        $pagina = max(1, (int) ($filtros['pagina'] ?? 1));
        $porPagina = (int) ($filtros['por_pagina'] ?? 30);
        $porPagina = $porPagina >= 1 && $porPagina <= 100 ? $porPagina : 30;

        $inicio = trim((string) ($filtros['fecha_inicio'] ?? ''));
        $fin = trim((string) ($filtros['fecha_fin'] ?? ''));
        if ($inicio !== '' && $fin !== '' && $inicio > $fin) {
            return ['ok' => false, 'mensaje' => 'La fecha inicial no puede ser posterior a la final.'];
        }

        $r = $this->pagoDAO->buscarHistorial($filtros, $porPagina, ($pagina - 1) * $porPagina);
        $data = array_map(static fn(PagoPresupuestoDTO $p) => $p->toArray(), $r['pagos']);

        return [
            'ok' => true,
            'data' => $data,
            'resumen' => [
                'total_cobrado' => $r['total_cobrado'],
                'cantidad' => $r['total'],
                'promedio' => $r['total'] > 0 ? round($r['total_cobrado'] / $r['total'], 2) : 0.0,
                'por_metodo' => $r['por_metodo'],
            ],
            'paginacion' => [
                'pagina' => $pagina,
                'por_pagina' => $porPagina,
                'total' => $r['total'],
                'hay_mas' => $pagina * $porPagina < $r['total'],
            ],
            'metodos' => $this->pagoDAO->listarMetodosUsados(),
        ];
    }

    /**
     * Obtiene un pago específico por ID.
     */
    public function obtener(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de pago inválido.'];
        }
        $pago = $this->pagoDAO->obtenerPorId($id);
        if (!$pago) {
            return ['ok' => false, 'mensaje' => 'El recibo de pago solicitado no existe.'];
        }
        return [
            'ok' => true,
            'data' => $pago->toArray(),
        ];
    }

    /**
     * Valida y registra un nuevo pago sobre un presupuesto en estado 'aprobado'.
     */
    public function registrar(array $input): array
    {
        $presupuestoId = (int) ($input['presupuesto_id'] ?? 0);
        if ($presupuestoId <= 0) {
            return ['ok' => false, 'mensaje' => 'Debes seleccionar un presupuesto válido.'];
        }

        $fechaPago = trim((string) ($input['fecha_pago'] ?? ''));
        if ($fechaPago === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaPago)) {
            $fechaPago = date('Y-m-d');
        }

        $monto = (float) ($input['monto'] ?? 0);
        $periodicidad = (string) ($input['periodicidad'] ?? 'mensual');
        $metodoPago = trim((string) ($input['metodo_pago'] ?? 'Efectivo'));
        $referencia = isset($input['referencia']) ? (string) $input['referencia'] : null;
        $notas = isset($input['notas']) ? (string) $input['notas'] : null;
        $usuarioId = !empty($_SESSION['id_usuario']) ? (int) $_SESSION['id_usuario'] : null;

        return $this->pagoDAO->registrarPago(
            $presupuestoId,
            $usuarioId,
            $fechaPago,
            $monto,
            $periodicidad,
            $metodoPago,
            $referencia,
            $notas
        );
    }

    /**
     * Elimina un pago registrado.
     */
    public function eliminar(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de pago inválido.'];
        }
        return $this->pagoDAO->eliminarPago($id);
    }

    /**
     * Genera y envía al navegador el comprobante oficial de pago en formato PDF.
     */
    public function generarComprobantePDF(int $pagoId, bool $descargar = false): void
    {
        $pago = $this->pagoDAO->obtenerPorId($pagoId);
        if (!$pago) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'El comprobante de pago solicitado no existe.';
            exit;
        }

        $empresa = $this->empresaDAO->obtenerEmpresa();
        $historialPagos = $this->pagoDAO->listarPorPresupuesto($pago->getPresupuestoId(), 'ASC');

        $html = $this->construirHtmlComprobantePDF($pago, $empresa, $historialPagos);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $canvas->page_text(
            500,
            760,
            "Página {PAGE_NUM} de {PAGE_COUNT}",
            $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal'),
            8,
            [0.42, 0.45, 0.50]
        );

        header_remove('Content-Security-Policy');
        header_remove('X-XSS-Protection');

        $nombreArchivo = 'Recibo_' . preg_replace('/[^A-Za-z0-9\-_]/', '_', $pago->getFolioRecibo()) . '.pdf';
        $dompdf->stream($nombreArchivo, ['Attachment' => $descargar]);
        exit;
    }

    /**
     * Construye la plantilla HTML/CSS profesional del Comprobante de Pago para Dompdf.
     *
     * @param PagoPresupuestoDTO   $pago
     * @param EmpresaDTO           $empresa
     * @param PagoPresupuestoDTO[] $historialPagos
     * @return string
     */
    private function construirHtmlComprobantePDF(
        PagoPresupuestoDTO $pago,
        EmpresaDTO $empresa,
        array $historialPagos
    ): string {
        $raizProyecto = realpath(__DIR__ . '/..') ?: (__DIR__ . '/..');
        $rutaRelLogo = ltrim((string) ($empresa->getRutaLogotipo() ?: 'assets/img/logo.png'), '/');
        $rutaAbsLogo = $raizProyecto . '/' . $rutaRelLogo;

        if (!is_file($rutaAbsLogo)) {
            $rutaAbsLogo = $raizProyecto . '/assets/img/logo.png';
        }

        $logoDataUri = '';
        if (is_file($rutaAbsLogo)) {
            $mime = mime_content_type($rutaAbsLogo) ?: 'image/png';
            $contenido = file_get_contents($rutaAbsLogo);
            if ($contenido !== false) {
                $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode($contenido);
            }
        }

        $e = static fn(?string $s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $meta = $pago->getMeta();

        $totalPresupuesto = round((float) ($meta['presupuesto_total'] ?? 0), 2);
        $saldoAnterior = $pago->getSaldoAnterior();
        $montoActual = $pago->getMonto();
        $saldoRestante = $pago->getSaldoRestante();
        $pagosAnteriores = round(max(0.00, $totalPresupuesto - $saldoAnterior), 2);
        $totalPagadoAcumulado = round(max(0.00, $totalPresupuesto - $saldoRestante), 2);
        $porcentajeAvance = $totalPresupuesto > 0
            ? min(100, round(($totalPagadoAcumulado / $totalPresupuesto) * 100, 1))
            : 100;

        $liquidado = $saldoRestante <= 0.00;
        $badgeBg = $liquidado ? '#D1FAE5' : '#DBEAFE';
        $badgeText = $liquidado ? '#065F46' : '#1E40AF';
        $badgeLabel = $liquidado ? 'LIQUIDADO' : 'ABONO PARCIAL';

        $fechaPagoFmt = $this->formatearFechaLatina($pago->getFechaPago());
        $fechaPresFmt = $this->formatearFechaLatina((string) ($meta['presupuesto_fecha'] ?? ''));
        $fechaProx = $pago->getFechaProximoPago();
        $fechaProxFmt = $fechaProx ? $this->formatearFechaLatina($fechaProx) : 'Liquidado';
        $importeLetra = $this->numeroALetrasMXN($montoActual);

        $bloqueLogo = $logoDataUri !== ''
            ? '<img src="' . $logoDataUri . '" style="max-height:58px;max-width:185px;margin-bottom:6px;" alt="Logo">'
            : '<div style="font-size:22px;font-weight:bold;color:#0F766E;margin-bottom:6px;">Sonia</div>';

        // Historial compacto de pagos hasta este recibo
        $filasHistorial = '';
        $num = 0;
        foreach ($historialPagos as $item) {
            if ($item->getId() > $pago->getId()) {
                continue;
            }
            $num++;
            $esActual = ($item->getId() === $pago->getId());
            $bgRow = $esActual ? 'background-color:#EFF6FF;font-weight:bold;' : (($num % 2 === 0) ? 'background-color:#F8FAFC;' : '');
            $marcaActual = $esActual ? ' <span style="font-size:8px;background:#1D4ED8;color:#FFF;padding:1px 5px;border-radius:3px;">ESTE RECIBO</span>' : '';

            $filasHistorial .= '<tr style="' . $bgRow . '">
                <td style="padding:7px 8px;border-bottom:1px solid #E2E8F0;text-align:center;color:#64748B;">' . $num . '</td>
                <td style="padding:7px 8px;border-bottom:1px solid #E2E8F0;">' . $e($item->getFolioRecibo()) . $marcaActual . '</td>
                <td style="padding:7px 8px;border-bottom:1px solid #E2E8F0;text-align:center;">' . $this->formatearFechaLatina($item->getFechaPago()) . '</td>
                <td style="padding:7px 8px;border-bottom:1px solid #E2E8F0;text-align:center;">' . $e($item->getPeriodicidadLabel()) . '</td>
                <td style="padding:7px 8px;border-bottom:1px solid #E2E8F0;">' . $e($item->getMetodoPago()) . '</td>
                <td style="padding:7px 8px;border-bottom:1px solid #E2E8F0;text-align:right;color:#0F172A;">$' . number_format($item->getMonto(), 2) . '</td>
                <td style="padding:7px 8px;border-bottom:1px solid #E2E8F0;text-align:right;color:#475569;">$' . number_format($item->getSaldoRestante(), 2) . '</td>
            </tr>';
        }

        $notasHtml = '';
        if ($pago->getNotas()) {
            $notasHtml = '
            <div style="margin-top:14px;padding:10px 13px;background-color:#F8FAFC;border-left:4px solid #0F766E;border-radius:4px;">
                <div style="font-size:9.5px;font-weight:bold;text-transform:uppercase;color:#0F766E;margin-bottom:3px;">Notas / Observaciones del Pago</div>
                <div style="font-size:10px;color:#334155;line-height:1.45;">' . nl2br($e($pago->getNotas())) . '</div>
            </div>';
        }

        $referenciaHtml = $pago->getReferencia()
            ? ' &nbsp;|&nbsp; <strong>Referencia:</strong> ' . $e($pago->getReferencia())
            : '';

        $atendidoPor = !empty($meta['usuario_nombre'])
            ? $e((string) $meta['usuario_nombre'])
            : 'Administración';

        $colorRestanteBg = $liquidado ? '#059669' : '#0F172A';
        $textoRestanteLabel = $liquidado ? 'SALDO RESTANTE (LIQUIDADO):' : 'SALDO RESTANTE POR PAGAR:';

        return '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante de Pago ' . $e($pago->getFolioRecibo()) . ' - Sonia</title>
    <style>
        @page { margin: 32px 36px 50px 36px; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10.5px;
            color: #1E293B;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .footer-fixed {
            position: fixed;
            bottom: -28px;
            left: 0;
            right: 0;
            height: 24px;
            border-top: 1px solid #CBD5E1;
            padding-top: 5px;
            font-size: 8.5px;
            color: #64748B;
        }
    </style>
</head>
<body>
    <div class="footer-fixed">
        Comprobante oficial generado con <strong>Sonia</strong> &bull; Desarrollado por <strong>Software Escobedo</strong>
    </div>

    <!-- Encabezado Corporativo -->
    <table style="margin-bottom:16px;border-bottom:2.5px solid #0F766E;padding-bottom:12px;">
        <tr>
            <td style="width:58%;vertical-align:top;">
                ' . $bloqueLogo . '
                <div style="font-size:13px;font-weight:bold;color:#0F172A;">' . $e($empresa->getNombre()) . '</div>
                <div style="font-size:9.5px;color:#475569;margin-top:2px;">
                    <strong>RFC:</strong> ' . $e($empresa->getRfc()) . '<br>
                    ' . $e($empresa->getDireccion()) . '<br>
                    <strong>Tel:</strong> ' . $e($empresa->getTelefono()) . ' &nbsp;|&nbsp; <strong>Correo:</strong> ' . $e($empresa->getCorreo()) . '
                </div>
            </td>
            <td style="width:42%;vertical-align:top;text-align:right;">
                <div style="font-size:17px;font-weight:bold;color:#0F766E;letter-spacing:0.4px;">COMPROBANTE DE PAGO</div>
                <div style="font-size:12.5px;font-weight:bold;color:#0F172A;margin-top:3px;">Recibo: ' . $e($pago->getFolioRecibo()) . '</div>
                <div style="margin-top:6px;">
                    <span style="display:inline-block;padding:3px 10px;border-radius:10px;font-size:9px;font-weight:bold;background-color:' . $badgeBg . ';color:' . $badgeText . ';">
                        ' . $badgeLabel . '
                    </span>
                </div>
                <div style="font-size:9.5px;color:#475569;margin-top:7px;">
                    <strong>Fecha de pago:</strong> ' . $fechaPagoFmt . '<br>
                    <strong>Atendido por:</strong> ' . $atendidoPor . '
                </div>
            </td>
        </tr>
    </table>

    <!-- Información de Cliente y Presupuesto en 2 Columnas -->
    <table style="margin-bottom:14px;">
        <tr>
            <td style="width:49%;vertical-align:top;background-color:#F8FAFC;border:1px solid #E2E8F0;padding:10px 12px;">
                <div style="font-size:9px;font-weight:bold;text-transform:uppercase;color:#0F766E;margin-bottom:4px;">Recibido de (Cliente)</div>
                <div style="font-size:12px;font-weight:bold;color:#0F172A;">' . $e((string) ($meta['cliente_nombre'] ?? '')) . '</div>
                <div style="font-size:9.5px;color:#475569;margin-top:3px;">
                    <strong>Tel:</strong> ' . $e((string) ($meta['cliente_telefono'] ?? 'N/D')) . '<br>
                    ' . (!empty($meta['cliente_correo']) ? '<strong>Correo:</strong> ' . $e((string) $meta['cliente_correo']) . '<br>' : '') . '
                    ' . (!empty($meta['cliente_direccion']) ? '<strong>Dirección:</strong> ' . $e((string) $meta['cliente_direccion']) : '') . '
                </div>
            </td>
            <td style="width:2%;"></td>
            <td style="width:49%;vertical-align:top;background-color:#F8FAFC;border:1px solid #E2E8F0;padding:10px 12px;">
                <div style="font-size:9px;font-weight:bold;text-transform:uppercase;color:#1D4ED8;margin-bottom:4px;">Referencia del Presupuesto</div>
                <div style="font-size:12px;font-weight:bold;color:#0F172A;">Folio: ' . $e((string) ($meta['presupuesto_folio'] ?? '')) . '</div>
                <div style="font-size:9.5px;color:#475569;margin-top:3px;">
                    <strong>Emisión presupuesto:</strong> ' . $fechaPresFmt . '<br>
                    <strong>Plan / Periodicidad:</strong> ' . $e($pago->getPeriodicidadLabel()) . '<br>
                    <strong>Próximo pago sugerido:</strong> ' . $e($fechaProxFmt) . '
                </div>
            </td>
        </tr>
    </table>

    <!-- Bloque Destacado del Monto Pagado -->
    <table style="margin-bottom:16px;background-color:#F0FDFA;border:1.5px solid #0F766E;">
        <tr>
            <td style="padding:12px 14px;width:62%;vertical-align:middle;">
                <div style="font-size:9px;font-weight:bold;text-transform:uppercase;color:#0F766E;">Concepto y Forma de Pago</div>
                <div style="font-size:11px;color:#0F172A;margin-top:3px;">
                    Abono (' . $e($pago->getPeriodicidadLabel()) . ') aplicado al presupuesto <strong>' . $e((string) ($meta['presupuesto_folio'] ?? '')) . '</strong>.
                </div>
                <div style="font-size:9.5px;color:#475569;margin-top:4px;">
                    <strong>Método de pago:</strong> ' . $e($pago->getMetodoPago()) . $referenciaHtml . '
                </div>
                <div style="font-size:9px;color:#334155;margin-top:6px;padding-top:5px;border-top:1px dashed #99F6E4;">
                    <strong>Importe con letra:</strong> ' . $e($importeLetra) . '
                </div>
            </td>
            <td style="padding:12px 14px;width:38%;text-align:right;vertical-align:middle;background-color:#0F766E;color:#FFFFFF;">
                <div style="font-size:9px;text-transform:uppercase;letter-spacing:0.6px;opacity:0.9;">MONTO RECIBIDO</div>
                <div style="font-size:21px;font-weight:bold;margin-top:2px;">$' . number_format($montoActual, 2) . '</div>
                <div style="font-size:9px;opacity:0.9;">MXN (Pesos Mexicanos)</div>
            </td>
        </tr>
    </table>

    <!-- Estado de Cuenta del Presupuesto -->
    <div style="font-size:10px;font-weight:bold;text-transform:uppercase;color:#0F172A;margin-bottom:6px;">
        Estado de Cuenta del Presupuesto (' . $porcentajeAvance . '% cubierto)
    </div>
    <table style="margin-bottom:16px;border:1px solid #CBD5E1;">
        <tr>
            <td style="padding:7px 10px;color:#475569;border-bottom:1px solid #E2E8F0;width:65%;">Total del Presupuesto (' . $e((string) ($meta['presupuesto_folio'] ?? '')) . ')</td>
            <td style="padding:7px 10px;text-align:right;font-weight:bold;border-bottom:1px solid #E2E8F0;">$' . number_format($totalPresupuesto, 2) . '</td>
        </tr>
        <tr style="background-color:#F8FAFC;">
            <td style="padding:7px 10px;color:#475569;border-bottom:1px solid #E2E8F0;">Pagos anteriores acumulados</td>
            <td style="padding:7px 10px;text-align:right;font-weight:bold;border-bottom:1px solid #E2E8F0;">$' . number_format($pagosAnteriores, 2) . '</td>
        </tr>
        <tr>
            <td style="padding:7px 10px;color:#0F766E;font-weight:bold;border-bottom:1px solid #E2E8F0;">Pago actual registrado (Recibo ' . $e($pago->getFolioRecibo()) . ')</td>
            <td style="padding:7px 10px;text-align:right;font-weight:bold;color:#0F766E;border-bottom:1px solid #E2E8F0;">- $' . number_format($montoActual, 2) . '</td>
        </tr>
        <tr style="background-color:#F8FAFC;">
            <td style="padding:7px 10px;color:#475569;border-bottom:1px solid #E2E8F0;">Total pagado acumulado a la fecha</td>
            <td style="padding:7px 10px;text-align:right;font-weight:bold;border-bottom:1px solid #E2E8F0;">$' . number_format($totalPagadoAcumulado, 2) . '</td>
        </tr>
        <tr style="background-color:' . $colorRestanteBg . ';color:#FFFFFF;">
            <td style="padding:9px 10px;font-size:11.5px;font-weight:bold;">' . $textoRestanteLabel . '</td>
            <td style="padding:9px 10px;text-align:right;font-size:12.5px;font-weight:bold;">$' . number_format($saldoRestante, 2) . '</td>
        </tr>
    </table>

    <!-- Historial de Pagos del Presupuesto -->
    <div style="font-size:10px;font-weight:bold;text-transform:uppercase;color:#0F172A;margin-bottom:6px;">
        Historial de Pagos Aplicados
    </div>
    <table style="margin-bottom:12px;">
        <thead>
            <tr style="background-color:#0F172A;color:#FFFFFF;">
                <th style="padding:7px 6px;width:5%;text-align:center;font-size:9px;">#</th>
                <th style="padding:7px 8px;width:24%;text-align:left;font-size:9px;">Recibo</th>
                <th style="padding:7px 6px;width:13%;text-align:center;font-size:9px;">Fecha</th>
                <th style="padding:7px 6px;width:13%;text-align:center;font-size:9px;">Periodicidad</th>
                <th style="padding:7px 6px;width:17%;text-align:left;font-size:9px;">Método</th>
                <th style="padding:7px 8px;width:14%;text-align:right;font-size:9px;">Abono</th>
                <th style="padding:7px 8px;width:14%;text-align:right;font-size:9px;">Restante</th>
            </tr>
        </thead>
        <tbody>
            ' . $filasHistorial . '
        </tbody>
    </table>

    ' . $notasHtml . '

    <!-- Firmas -->
    <table style="margin-top:38px;">
        <tr>
            <td style="width:45%;text-align:center;">
                <div style="border-top:1px solid #94A3B8;width:82%;margin:0 auto;padding-top:6px;font-size:9.5px;color:#475569;">
                    <strong>Recibió</strong><br>' . $e($empresa->getNombre()) . '
                </div>
            </td>
            <td style="width:10%;"></td>
            <td style="width:45%;text-align:center;">
                <div style="border-top:1px solid #94A3B8;width:82%;margin:0 auto;padding-top:6px;font-size:9.5px;color:#475569;">
                    <strong>Entregó / Conformidad</strong><br>' . $e((string) ($meta['cliente_nombre'] ?? 'Cliente')) . '
                </div>
            </td>
        </tr>
    </table>
</body>
</html>';
    }

    private function formatearFechaLatina(string $fecha): string
    {
        if (trim($fecha) === '') {
            return 'N/D';
        }
        $ts = strtotime($fecha);
        return $ts !== false ? date('d/m/Y', $ts) : $fecha;
    }

    private function numeroALetrasMXN(float $monto): string
    {
        $monto = round(max(0, $monto), 2);
        $entero = (int) floor($monto);
        $centavos = (int) round(($monto - $entero) * 100);

        if (class_exists('NumberFormatter')) {
            $fmt = new NumberFormatter('es_MX', NumberFormatter::SPELLOUT);
            $letras = mb_strtoupper((string) $fmt->format($entero), 'UTF-8');
            $letras = preg_replace('/\bUNO$/u', 'UN', $letras) ?? $letras;
            $moneda = ($entero === 1) ? 'PESO' : 'PESOS';
            return sprintf('SON: %s %s %02d/100 M.N.', $letras, $moneda, $centavos);
        }

        return sprintf('SON: $%s (%02d/100 M.N.)', number_format($entero, 0), $centavos);
    }
}

// Punto de entrada HTTP/AJAX/PDF
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_once __DIR__ . '/../Includes/config.php';
    require_once __DIR__ . '/../Includes/auth.php';

    $rawJson = file_get_contents('php://input');
    $jsonBody = !empty($rawJson) ? (json_decode($rawJson, true) ?: []) : [];
    $payload = array_merge($_GET, $_POST, $jsonBody);

    $accion = $payload['accion'] ?? 'listar';
    exigirSesionApi($accion === 'pdf');

    $controller = new PagoPresupuestoController($conexion);

    if ($accion === 'pdf') {
        $idPdf = (int) ($payload['id'] ?? 0);
        $descargar = !empty($payload['descargar']);
        $controller->generarComprobantePDF($idPdf, $descargar);
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');

    $respuesta = match ($accion) {
        'listar' => $controller->listar($payload),
        'obtener' => $controller->obtener((int) ($payload['id'] ?? 0)),
        'registrar' => $controller->registrar($payload),
        'eliminar' => $controller->eliminar((int) ($payload['id'] ?? 0)),
        default => ['ok' => false, 'mensaje' => 'Acción no reconocida en PagoPresupuestoController.'],
    };

    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

