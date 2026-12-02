<?php
/**
 * Archivo: PresupuestoController.php
 * Tipo: Controller (Controlador HTTP / AJAX / Generador de PDF)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Controlador central del sistema de presupuestos Sonia.
 * Gestiona el CRUD maestro-detalle de presupuestos, consulta de métricas filtradas
 * por rango de fechas, cambio rápido de estados, clonación de presupuestos y la
 * generación de documentos PDF ejecutivos mediante Dompdf incluyendo el logotipo
 * corporativo desde `assets/img/`.
 */

require_once __DIR__ . '/../DAO/PresupuestoDAO.php';
require_once __DIR__ . '/../DAO/ClienteDAO.php';
require_once __DIR__ . '/../DAO/ProductoDAO.php';
require_once __DIR__ . '/../DAO/EmpresaDAO.php';
require_once __DIR__ . '/../DTO/PresupuestoDTO.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class PresupuestoController
{
    /** @var PresupuestoDAO Acceso a datos de presupuestos y detalles */
    private PresupuestoDAO $presupuestoDAO;

    /** @var ClienteDAO Acceso a datos de clientes */
    private ClienteDAO $clienteDAO;

    /** @var ProductoDAO Acceso a datos del catálogo de productos/servicios */
    private ProductoDAO $productoDAO;

    /** @var EmpresaDAO Acceso a datos fiscales y logotipo de la empresa */
    private EmpresaDAO $empresaDAO;

    /**
     * Constructor de PresupuestoController.
     *
     * @param mysqli $conexion Conexión activa proveniente de Includes/config.php
     */
    public function __construct(mysqli $conexion)
    {
        $this->presupuestoDAO = new PresupuestoDAO($conexion);
        $this->clienteDAO = new ClienteDAO($conexion);
        $this->productoDAO = new ProductoDAO($conexion);
        $this->empresaDAO = new EmpresaDAO($conexion);
    }

    /**
     * Lista presupuestos filtrados por fecha, estado o cliente y adjunta KPIs del periodo.
     *
     * @param array<string, mixed> $filtros Parámetros GET/POST
     * @return array<string, mixed>
     */
    public function listar(array $filtros = []): array
    {
        $fechaInicio = !empty($filtros['fecha_inicio']) ? trim((string) $filtros['fecha_inicio']) : null;
        $fechaFin = !empty($filtros['fecha_fin']) ? trim((string) $filtros['fecha_fin']) : null;
        $estado = !empty($filtros['estado']) ? trim((string) $filtros['estado']) : null;
        $clienteId = !empty($filtros['cliente_id']) ? (int) $filtros['cliente_id'] : null;
        $limite = !empty($filtros['limite']) ? (int) $filtros['limite'] : null;

        $presupuestos = $this->presupuestoDAO->listar($fechaInicio, $fechaFin, $estado, $clienteId, $limite);
        $data = array_map(static fn(PresupuestoDTO $p) => $p->toArray(), $presupuestos);
        $metricas = $this->presupuestoDAO->obtenerMetricas($fechaInicio, $fechaFin);

        $resp = [
            'ok' => true,
            'data' => $data,
            'metricas' => $metricas,
            'total' => count($data),
        ];

        if (!empty($filtros['incluir_estadisticas'])) {
            $resp['estadisticas_3m'] = $this->presupuestoDAO->obtenerEstadisticasUltimosMeses(3);
        }

        return $resp;
    }

    /**
     * Obtiene un presupuesto completo con sus partidas y datos de la empresa.
     *
     * @param int $id ID del presupuesto
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de presupuesto inválido.'];
        }

        $presupuesto = $this->presupuestoDAO->obtenerPorId($id);
        if (!$presupuesto) {
            return ['ok' => false, 'mensaje' => 'El presupuesto solicitado no existe.'];
        }

        return [
            'ok' => true,
            'data' => $presupuesto->toArray(),
            'empresa' => $this->empresaDAO->obtenerEmpresa()->toArray(),
        ];
    }

    /**
     * Devuelve en una sola llamada los catálogos activos (clientes, productos/servicios)
     * y el siguiente folio consecutivo sugerido para poblar los modales de captura.
     *
     * @return array<string, mixed>
     */
    public function obtenerCatalogos(): array
    {
        $clientes = array_map(static fn($c) => $c->toArray(), $this->clienteDAO->listar());
        $productos = array_map(
            static fn($p) => $p->toArray(),
            $this->productoDAO->listar(null, null, null, true)
        );

        return [
            'ok' => true,
            'siguiente_folio' => $this->presupuestoDAO->generarSiguienteFolio(),
            'fecha_hoy' => date('Y-m-d'),
            'clientes' => $clientes,
            'productos' => $productos,
        ];
    }

    /**
     * Valida y crea un nuevo presupuesto con todas sus partidas.
     *
     * @param array<string, mixed> $input Payload JSON/POST con encabezado y arreglo `detalles`
     * @return array<string, mixed>
     */
    public function crear(array $input): array
    {
        if (isset($input['detalles']) && is_string($input['detalles'])) {
            $input['detalles'] = json_decode($input['detalles'], true) ?: [];
        }

        if (empty($input['folio'])) {
            $input['folio'] = $this->presupuestoDAO->generarSiguienteFolio();
        }

        $dto = PresupuestoDTO::fromArray($input);

        if ($dto->getClienteId() <= 0 || !$this->clienteDAO->obtenerPorId($dto->getClienteId())) {
            return ['ok' => false, 'mensaje' => 'Debes seleccionar un cliente válido.'];
        }

        if ($dto->getFolio() === '') {
            return ['ok' => false, 'mensaje' => 'El folio del presupuesto es obligatorio.'];
        }

        if ($this->presupuestoDAO->existeFolio($dto->getFolio())) {
            return ['ok' => false, 'mensaje' => "El folio '{$dto->getFolio()}' ya existe. Usa otro folio."];
        }

        if (empty($dto->getDetalles())) {
            return ['ok' => false, 'mensaje' => 'Agrega al menos un concepto o partida con descripción válida.'];
        }

        $nuevoId = $this->presupuestoDAO->crear($dto);
        if ($nuevoId === false) {
            return ['ok' => false, 'mensaje' => 'Error al guardar el presupuesto en la base de datos.'];
        }

        return [
            'ok' => true,
            'mensaje' => "Presupuesto {$dto->getFolio()} creado correctamente.",
            'id' => $nuevoId,
            'folio' => $dto->getFolio(),
        ];
    }

    /**
     * Valida y actualiza un presupuesto existente y sus partidas.
     *
     * @param array<string, mixed> $input Payload JSON/POST con `id`, encabezado y `detalles`
     * @return array<string, mixed>
     */
    public function actualizar(array $input): array
    {
        if (isset($input['detalles']) && is_string($input['detalles'])) {
            $input['detalles'] = json_decode($input['detalles'], true) ?: [];
        }

        $dto = PresupuestoDTO::fromArray($input);

        if ($dto->getId() === null || $dto->getId() <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de presupuesto inválido.'];
        }

        if (!$this->presupuestoDAO->obtenerPorId($dto->getId())) {
            return ['ok' => false, 'mensaje' => 'El presupuesto que intentas editar no existe.'];
        }

        if ($dto->getClienteId() <= 0 || !$this->clienteDAO->obtenerPorId($dto->getClienteId())) {
            return ['ok' => false, 'mensaje' => 'Selecciona un cliente válido.'];
        }

        if ($dto->getFolio() === '') {
            return ['ok' => false, 'mensaje' => 'El folio es obligatorio.'];
        }

        if ($this->presupuestoDAO->existeFolio($dto->getFolio(), $dto->getId())) {
            return ['ok' => false, 'mensaje' => "El folio '{$dto->getFolio()}' ya está asignado a otro presupuesto."];
        }

        if (empty($dto->getDetalles())) {
            return ['ok' => false, 'mensaje' => 'El presupuesto debe contener al menos una partida.'];
        }

        if ($this->presupuestoDAO->actualizar($dto)) {
            return [
                'ok' => true,
                'mensaje' => "Presupuesto {$dto->getFolio()} actualizado correctamente.",
                'id' => $dto->getId(),
            ];
        }

        return ['ok' => false, 'mensaje' => 'No fue posible actualizar el presupuesto.'];
    }

    /**
     * Cambia el estado operativo del presupuesto.
     *
     * @param int    $id     ID del presupuesto
     * @param string $estado Estado destino ('pendiente', 'aprobado', 'rechazado', 'pagado')
     * @return array<string, mixed>
     */
    public function cambiarEstado(int $id, string $estado): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID inválido.'];
        }

        if ($this->presupuestoDAO->cambiarEstado($id, $estado)) {
            return [
                'ok' => true,
                'mensaje' => 'Estado del presupuesto actualizado a ' . ucfirst(strtolower($estado)) . '.',
            ];
        }

        return ['ok' => false, 'mensaje' => 'No se pudo actualizar el estado seleccionado.'];
    }

    /**
     * Duplica un presupuesto existente creando uno nuevo con folio consecutivo.
     *
     * @param int $id ID del presupuesto origen
     * @return array<string, mixed>
     */
    public function duplicar(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de presupuesto inválido.'];
        }

        $nuevoId = $this->presupuestoDAO->duplicar($id);
        if ($nuevoId === false) {
            return ['ok' => false, 'mensaje' => 'No se pudo duplicar el presupuesto seleccionado.'];
        }

        $nuevo = $this->presupuestoDAO->obtenerPorId($nuevoId);
        return [
            'ok' => true,
            'mensaje' => 'Presupuesto duplicado con el folio ' . ($nuevo ? $nuevo->getFolio() : "#{$nuevoId}") . '.',
            'id' => $nuevoId,
        ];
    }

    /**
     * Elimina un presupuesto y sus partidas asociadas.
     *
     * @param int $id ID del presupuesto
     * @return array<string, mixed>
     */
    public function eliminar(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID inválido para eliminar.'];
        }

        if ($this->presupuestoDAO->eliminar($id)) {
            return [
                'ok' => true,
                'mensaje' => 'Presupuesto eliminado correctamente.',
            ];
        }

        return ['ok' => false, 'mensaje' => 'No se pudo eliminar el presupuesto o ya no existe.'];
    }

    /**
     * Genera y envía al navegador el archivo PDF oficial de un presupuesto usando Dompdf.
     *
     * @param int  $id        ID del presupuesto
     * @param bool $descargar True para forzar descarga, False para visualización inline en pestaña
     * @return void
     */
    public function generarPDF(int $id, bool $descargar = false): void
    {
        $presupuesto = $this->presupuestoDAO->obtenerPorId($id);
        if (!$presupuesto) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'El presupuesto solicitado no existe.';
            exit;
        }

        $empresa = $this->empresaDAO->obtenerEmpresa();
        $html = $this->construirHtmlPDF($presupuesto, $empresa);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        // Agregar numeración de páginas en la esquina inferior derecha
        $canvas = $dompdf->getCanvas();
        $canvas->page_text(
            500,
            760,
            "Página {PAGE_NUM} de {PAGE_COUNT}",
            $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal'),
            8,
            [0.42, 0.45, 0.50]
        );

        // Remover cabeceras CSP de HTML para permitir el visor nativo de PDF en todos los navegadores
        header_remove('Content-Security-Policy');
        header_remove('X-XSS-Protection');

        $nombreArchivo = 'Presupuesto_' . preg_replace('/[^A-Za-z0-9\-_]/', '_', $presupuesto->getFolio()) . '.pdf';
        $dompdf->stream($nombreArchivo, ['Attachment' => $descargar]);
        exit;
    }

    /**
     * Construye la plantilla HTML/CSS optimizada para Dompdf con logotipo embebido,
     * tabla de conceptos, desglose financiero, importe con letra y pie de Sonia.
     *
     * @param PresupuestoDTO $presupuesto Datos del presupuesto y sus partidas
     * @param EmpresaDTO     $empresa     Datos fiscales y logotipo de la empresa
     * @return string Documento HTML completo
     */
    private function construirHtmlPDF(PresupuestoDTO $presupuesto, EmpresaDTO $empresa): string
    {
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

        $coloresEstado = [
            'pendiente' => ['bg' => '#FEF3C7', 'text' => '#92400E', 'label' => 'PENDIENTE'],
            'aprobado' => ['bg' => '#D1FAE5', 'text' => '#065F46', 'label' => 'APROBADO'],
            'pagado' => ['bg' => '#DBEAFE', 'text' => '#1E40AF', 'label' => 'PAGADO'],
            'rechazado' => ['bg' => '#FEE2E2', 'text' => '#991B1B', 'label' => 'RECHAZADO'],
        ];
        $est = $coloresEstado[$presupuesto->getEstado()] ?? $coloresEstado['pendiente'];

        $cliente = $presupuesto->getClienteInfo();
        $fechaEmision = $this->formatearFechaLatina($presupuesto->getFecha());
        $fechaVenc = $this->formatearFechaLatina($presupuesto->getFechaVencimiento());
        $importeLetra = $this->numeroALetrasMXN($presupuesto->getTotal());

        $e = static fn(?string $s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

        $filasHtml = '';
        foreach ($presupuesto->getDetalles() as $idx => $det) {
            $num = $idx + 1;
            $bgRow = ($idx % 2 === 1) ? 'background-color: #F8FAFC;' : '';
            $codigoBadge = '';
            $arrDet = $det->toArray();
            if (!empty($arrDet['producto_codigo'])) {
                $codigoBadge = '<span style="display:inline-block;font-size:8.5px;color:#475569;background:#E2E8F0;padding:1px 5px;border-radius:3px;margin-bottom:2px;">'
                    . $e($arrDet['producto_codigo']) . '</span><br>';
            }

            $filasHtml .= '<tr style="' . $bgRow . '">
                <td style="padding:9px 8px;border-bottom:1px solid #E2E8F0;text-align:center;color:#64748B;">' . $num . '</td>
                <td style="padding:9px 8px;border-bottom:1px solid #E2E8F0;text-align:center;font-weight:bold;">' . $det->getCantidad() . '</td>
                <td style="padding:9px 10px;border-bottom:1px solid #E2E8F0;">' . $codigoBadge . nl2br($e($det->getDescripcion())) . '</td>
                <td style="padding:9px 8px;border-bottom:1px solid #E2E8F0;text-align:right;">$' . number_format($det->getPrecioUnitario(), 2) . '</td>
                <td style="padding:9px 8px;border-bottom:1px solid #E2E8F0;text-align:right;font-weight:bold;color:#0F172A;">$' . number_format($det->getSubtotal(), 2) . '</td>
            </tr>';
        }

        $bloqueLogo = $logoDataUri !== ''
            ? '<img src="' . $logoDataUri . '" style="max-height:62px;max-width:190px;margin-bottom:6px;" alt="Logo">'
            : '<div style="font-size:22px;font-weight:bold;color:#1D4ED8;margin-bottom:6px;">Sonia</div>';

        // Fila de descuento general (solo si aplica)
        $filaDescuento = '';
        if ($presupuesto->getDescuento() > 0) {
            $etiquetaDesc = $presupuesto->getDescuentoTipo() === 'porcentaje'
                ? 'Descuento (' . rtrim(rtrim(number_format($presupuesto->getDescuentoValor(), 2), '0'), '.') . '%):'
                : 'Descuento:';
            $filaDescuento = '<tr>
                        <td style="padding:7px 10px;color:#475569;border-bottom:1px solid #E2E8F0;">' . $etiquetaDesc . '</td>
                        <td style="padding:7px 10px;text-align:right;font-weight:bold;color:#B91C1C;border-bottom:1px solid #E2E8F0;">-$' . number_format($presupuesto->getDescuento(), 2) . '</td>
                    </tr>';
        }

        $obsHtml = '';
        if ($presupuesto->getObservaciones()) {
            $obsHtml = '
            <div style="margin-top:18px;padding:12px 14px;background-color:#F8FAFC;border-left:4px solid #2563EB;border-radius:4px;">
                <div style="font-size:10px;font-weight:bold;text-transform:uppercase;color:#1E3A8A;margin-bottom:4px;">Observaciones y Condiciones</div>
                <div style="font-size:10.5px;color:#334155;line-height:1.45;">' . nl2br($e($presupuesto->getObservaciones())) . '</div>
            </div>';
        }

        return '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Presupuesto ' . $e($presupuesto->getFolio()) . ' - Sonia</title>
    <style>
        @page { margin: 34px 38px 52px 38px; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11px;
            color: #1E293B;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .footer-fixed {
            position: fixed;
            bottom: -30px;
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
        Documento generado con <strong>Sonia</strong> &bull; Desarrollado por <strong>Software Escobedo</strong>
    </div>

    <!-- Encabezado Corporativo -->
    <table style="margin-bottom:18px;border-bottom:2px solid #1D4ED8;padding-bottom:14px;">
        <tr>
            <td style="width:60%;vertical-align:top;">
                ' . $bloqueLogo . '
                <div style="font-size:13px;font-weight:bold;color:#0F172A;">' . $e($empresa->getNombre()) . '</div>
                <div style="font-size:10px;color:#475569;margin-top:2px;">
                    <strong>RFC:</strong> ' . $e($empresa->getRfc()) . '<br>
                    ' . $e($empresa->getDireccion()) . '<br>
                    <strong>Tel:</strong> ' . $e($empresa->getTelefono()) . ' &nbsp;|&nbsp; <strong>Correo:</strong> ' . $e($empresa->getCorreo()) . '
                </div>
            </td>
            <td style="width:40%;vertical-align:top;text-align:right;">
                <div style="font-size:20px;font-weight:bold;color:#1D4ED8;letter-spacing:0.5px;">PRESUPUESTO</div>
                <div style="font-size:13px;font-weight:bold;color:#0F172A;margin-top:3px;">Folio: ' . $e($presupuesto->getFolio()) . '</div>
                <div style="margin-top:6px;">
                    <span style="display:inline-block;padding:3px 10px;border-radius:10px;font-size:9.5px;font-weight:bold;background-color:' . $est['bg'] . ';color:' . $est['text'] . ';">
                        ' . $est['label'] . '
                    </span>
                </div>
                <div style="font-size:9.5px;color:#475569;margin-top:8px;">
                    <strong>Fecha de emisión:</strong> ' . $fechaEmision . '<br>
                    <strong>Vigencia:</strong> ' . $presupuesto->getValidezDias() . ' días (hasta ' . $fechaVenc . ')
                </div>
            </td>
        </tr>
    </table>

    <!-- Datos del Cliente -->
    <table style="margin-bottom:18px;background-color:#F8FAFC;border:1px solid #E2E8F0;border-radius:6px;">
        <tr>
            <td style="padding:11px 14px;">
                <div style="font-size:9.5px;font-weight:bold;text-transform:uppercase;color:#2563EB;margin-bottom:4px;">Cotizado a (Cliente)</div>
                <div style="font-size:12.5px;font-weight:bold;color:#0F172A;">' . $e($cliente['nombre'] ?? '') . '</div>
                <div style="font-size:10px;color:#475569;margin-top:3px;">
                    <strong>Teléfono:</strong> ' . $e($cliente['telefono'] ?? 'N/D') . '
                    ' . (!empty($cliente['correo']) ? ' &nbsp;|&nbsp; <strong>Correo:</strong> ' . $e($cliente['correo']) : '') . '
                    ' . (!empty($cliente['direccion']) ? '<br><strong>Dirección:</strong> ' . $e($cliente['direccion']) : '') . '
                </div>
            </td>
        </tr>
    </table>

    <!-- Tabla de Conceptos -->
    <table style="margin-bottom:16px;">
        <thead>
            <tr style="background-color:#0F172A;color:#FFFFFF;">
                <th style="padding:9px 8px;width:6%;text-align:center;font-size:10px;">#</th>
                <th style="padding:9px 8px;width:10%;text-align:center;font-size:10px;">Cant.</th>
                <th style="padding:9px 10px;width:50%;text-align:left;font-size:10px;">Descripción / Concepto</th>
                <th style="padding:9px 8px;width:17%;text-align:right;font-size:10px;">P. Unitario</th>
                <th style="padding:9px 8px;width:17%;text-align:right;font-size:10px;">Importe</th>
            </tr>
        </thead>
        <tbody>
            ' . $filasHtml . '
        </tbody>
    </table>

    <!-- Resumen de Totales e Importe con Letra -->
    <table>
        <tr>
            <td style="width:58%;vertical-align:top;padding-right:16px;">
                <div style="padding:9px 12px;background-color:#F1F5F9;border-radius:4px;font-size:9.5px;color:#334155;">
                    <strong>Importe con letra:</strong><br>
                    ' . $e($importeLetra) . '
                </div>
            </td>
            <td style="width:42%;vertical-align:top;">
                <table style="border:1px solid #E2E8F0;">
                    <tr>
                        <td style="padding:7px 10px;color:#475569;border-bottom:1px solid #E2E8F0;">Subtotal:</td>
                        <td style="padding:7px 10px;text-align:right;font-weight:bold;border-bottom:1px solid #E2E8F0;">$' . number_format($presupuesto->getSubtotal(), 2) . '</td>
                    </tr>
                    ' . $filaDescuento . '
                    <tr>
                        <td style="padding:7px 10px;color:#475569;border-bottom:1px solid #E2E8F0;">Impuestos (IVA):</td>
                        <td style="padding:7px 10px;text-align:right;font-weight:bold;border-bottom:1px solid #E2E8F0;">$' . number_format($presupuesto->getImpuesto(), 2) . '</td>
                    </tr>
                    <tr style="background-color:#1D4ED8;color:#FFFFFF;">
                        <td style="padding:9px 10px;font-size:12px;font-weight:bold;">TOTAL MXN:</td>
                        <td style="padding:9px 10px;text-align:right;font-size:12.5px;font-weight:bold;">$' . number_format($presupuesto->getTotal(), 2) . '</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    ' . $obsHtml . '

    <!-- Firmas de Conformidad -->
    <table style="margin-top:46px;">
        <tr>
            <td style="width:45%;text-align:center;">
                <div style="border-top:1px solid #94A3B8;width:80%;margin:0 auto;padding-top:6px;font-size:9.5px;color:#475569;">
                    <strong>Emitido por</strong><br>' . $e($empresa->getNombre()) . '
                </div>
            </td>
            <td style="width:10%;"></td>
            <td style="width:45%;text-align:center;">
                <div style="border-top:1px solid #94A3B8;width:80%;margin:0 auto;padding-top:6px;font-size:9.5px;color:#475569;">
                    <strong>Aceptación del Cliente</strong><br>' . $e($cliente['nombre'] ?? 'Firma de conformidad') . '
                </div>
            </td>
        </tr>
    </table>
</body>
</html>';
    }

    /**
     * Formatea una fecha YYYY-MM-DD al formato legible DD/MM/YYYY.
     *
     * @param string $fecha Fecha ISO
     * @return string
     */
    private function formatearFechaLatina(string $fecha): string
    {
        $ts = strtotime($fecha);
        return $ts !== false ? date('d/m/Y', $ts) : $fecha;
    }

    /**
     * Convierte un monto numérico a su expresión en pesos mexicanos para el PDF.
     *
     * @param float $monto Cantidad total
     * @return string Cadena ej. "SON: MIL CIEN PESOS 00/100 M.N."
     */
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

// Punto de entrada HTTP/AJAX/PDF para peticiones desde el frontend
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_once __DIR__ . '/../Includes/config.php';
    require_once __DIR__ . '/../Includes/auth.php';

    $rawJson = file_get_contents('php://input');
    $jsonBody = !empty($rawJson) ? (json_decode($rawJson, true) ?: []) : [];
    $payload = array_merge($_GET, $_POST, $jsonBody);

    $accion = $payload['accion'] ?? 'listar';
    exigirSesionApi($accion === 'pdf');

    $controller = new PresupuestoController($conexion);

    if ($accion === 'pdf') {
        $idPdf = (int) ($payload['id'] ?? 0);
        $descargar = !empty($payload['descargar']);
        $controller->generarPDF($idPdf, $descargar);
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');

    $respuesta = match ($accion) {
        'listar' => $controller->listar($payload),
        'obtener' => $controller->obtener((int) ($payload['id'] ?? 0)),
        'catalogos' => $controller->obtenerCatalogos(),
        'crear' => $controller->crear($payload),
        'actualizar' => $controller->actualizar($payload),
        'cambiar_estado' => $controller->cambiarEstado((int) ($payload['id'] ?? 0), (string) ($payload['estado'] ?? '')),
        'duplicar' => $controller->duplicar((int) ($payload['id'] ?? 0)),
        'eliminar' => $controller->eliminar((int) ($payload['id'] ?? 0)),
        default => ['ok' => false, 'mensaje' => 'Acción no reconocida en PresupuestoController.'],
    };

    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

