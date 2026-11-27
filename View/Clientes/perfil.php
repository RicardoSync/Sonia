<?php
/**
 * Archivo: View/Clientes/perfil.php
 * Tipo: View (Perfil del Cliente: Presupuestos y Pagos)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Vista integral del perfil de un cliente específico. Presenta su información de contacto,
 * indicadores financieros (cotizado, contratado, pagado y saldo pendiente), listado de
 * presupuestos con barra de avance de pagos, registro de abonos (semanal, quincenal,
 * mensual) sobre presupuestos aprobados e historial completo de comprobantes en PDF.
 */

$clienteId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$paginaTitulo = 'Perfil de Cliente';
$moduloActivo = 'clientes';
$scriptModulo = 'assets/js/modulos/clientes/perfil.js';

require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/navbar.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<main class="app-main" id="perfilClienteMain" data-cliente-id="<?= $clienteId ?>">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6 d-flex align-items-center gap-2">
          <a
            href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Clientes/index.php"
            class="btn btn-outline-secondary btn-sm"
            title="Volver al listado de clientes"
          >
            <i class="bi bi-arrow-left"></i>
          </a>
          <h3 class="mb-0 fw-semibold">
            <i class="bi bi-person-vcard-fill me-2 text-primary"></i>Perfil del Cliente
          </h3>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end mb-0">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php">Sonia</a></li>
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Clientes/index.php">Clientes</a></li>
            <li class="breadcrumb-item active" aria-current="page">Perfil</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

      <!-- Tarjeta de Encabezado del Cliente -->
      <div class="card card-outline card-primary shadow-sm mb-3">
        <div class="card-body">
          <div class="row align-items-center g-3">
            <div class="col-auto">
              <div
                id="perfilAvatar"
                class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-4 shadow-sm"
                style="width: 58px; height: 58px;"
              >
                --
              </div>
            </div>
            <div class="col">
              <h4 class="fw-bold mb-1" id="perfilNombre">Cargando cliente...</h4>
              <div class="d-flex flex-wrap gap-3 small text-secondary" id="perfilContacto">
                <span><i class="bi bi-telephone me-1"></i>—</span>
              </div>
            </div>
            <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
              <button type="button" id="btnPerfilRegistrarPago" class="btn btn-success btn-sm fw-semibold" disabled>
                <i class="bi bi-cash-coin me-1"></i>Registrar Pago
              </button>
              <a
                href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php?nuevo=1"
                class="btn btn-outline-primary btn-sm"
              >
                <i class="bi bi-plus-circle me-1"></i>Nuevo Presupuesto
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Indicadores Financieros del Cliente -->
      <div class="row mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon text-bg-primary shadow-sm"><i class="bi bi-file-earmark-text"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Presupuestos</span>
              <span class="info-box-number" id="kpiTotalPresupuestos">0</span>
              <span class="progress-description small text-secondary" id="kpiMontoCotizado">Cotizado: $0.00</span>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon text-bg-info shadow-sm"><i class="bi bi-check2-circle"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Aprobado / Contratado</span>
              <span class="info-box-number" id="kpiMontoAprobado">$0.00</span>
              <span class="progress-description small text-secondary" id="kpiDetalleEstados">0 aprobados · 0 pagados</span>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon text-bg-success shadow-sm"><i class="bi bi-cash-stack"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Total Pagado</span>
              <span class="info-box-number" id="kpiTotalPagado">$0.00</span>
              <span class="progress-description small text-secondary" id="kpiTotalRecibos">0 recibos emitidos</span>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon text-bg-warning shadow-sm"><i class="bi bi-hourglass-split"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Saldo Pendiente</span>
              <span class="info-box-number" id="kpiSaldoPendiente">$0.00</span>
              <span class="progress-description small text-secondary">Sobre presupuestos aprobados</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Pestañas: Presupuestos y Pagos -->
      <div class="card shadow-sm">
        <div class="card-header p-0 pt-1 px-3">
          <ul class="nav nav-tabs card-header-tabs" id="tabsPerfilCliente" role="tablist">
            <li class="nav-item" role="presentation">
              <button
                class="nav-link active fw-semibold"
                id="tab-presupuestos-btn"
                data-bs-toggle="tab"
                data-bs-target="#tab-presupuestos"
                type="button"
                role="tab"
                aria-controls="tab-presupuestos"
                aria-selected="true"
              >
                <i class="bi bi-file-earmark-richtext me-1"></i>Presupuestos
                <span class="badge text-bg-primary ms-1" id="badgeCountPresupuestos">0</span>
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button
                class="nav-link fw-semibold"
                id="tab-pagos-btn"
                data-bs-toggle="tab"
                data-bs-target="#tab-pagos"
                type="button"
                role="tab"
                aria-controls="tab-pagos"
                aria-selected="false"
              >
                <i class="bi bi-receipt-cutoff me-1"></i>Pagos y Recibos
                <span class="badge text-bg-success ms-1" id="badgeCountPagos">0</span>
              </button>
            </li>
          </ul>
        </div>

        <div class="card-body">
          <div class="tab-content" id="tabsPerfilClienteContent">
            <!-- Tab 1: Presupuestos del Cliente -->
            <div class="tab-pane fade show active" id="tab-presupuestos" role="tabpanel" aria-labelledby="tab-presupuestos-btn">
              <div class="table-responsive">
                <table id="tablaPerfilPresupuestos" class="table table-bordered table-hover w-100">
                  <thead class="table-light">
                    <tr>
                      <th>Folio</th>
                      <th>Emisión</th>
                      <th class="text-end">Total</th>
                      <th class="text-end">Pagado</th>
                      <th class="text-end">Restante</th>
                      <th style="width: 130px;">Avance</th>
                      <th class="text-center">Estado</th>
                      <th class="text-center" style="width: 195px;">Acciones</th>
                    </tr>
                  </thead>
                  <tbody></tbody>
                </table>
              </div>
            </div>

            <!-- Tab 2: Historial de Pagos / Recibos -->
            <div class="tab-pane fade" id="tab-pagos" role="tabpanel" aria-labelledby="tab-pagos-btn">
              <div class="table-responsive">
                <table id="tablaPerfilPagos" class="table table-bordered table-hover w-100">
                  <thead class="table-light">
                    <tr>
                      <th>Folio Recibo</th>
                      <th>Presupuesto</th>
                      <th>Fecha Pago</th>
                      <th class="text-center">Periodicidad</th>
                      <th>Método</th>
                      <th class="text-end">Monto Pagado</th>
                      <th class="text-end">Saldo Restante</th>
                      <th class="text-center" style="width: 145px;">Comprobante PDF</th>
                    </tr>
                  </thead>
                  <tbody></tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</main>

<?php
require_once __DIR__ . '/modal_pago.php';
require_once __DIR__ . '/../Presupuestos/modal_ver.php';
require_once __DIR__ . '/../Layouts/footer.php';
?>

