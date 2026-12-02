<?php
/**
 * Archivo: View/Clientes/perfil.php
 * Tipo: View (Perfil del Cliente: Presupuestos y Pagos)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 */

$clienteId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$paginaTitulo = 'Perfil de cliente';
$moduloActivo = 'clientes';
$scriptModulo = 'assets/js/modulos/clientes/perfil.js';

require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/navbar.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<main class="app-main" id="perfilClienteMain" data-cliente-id="<?= $clienteId ?>">
  <div class="app-content-header sonia-page-header">
    <div class="container-fluid px-3 px-md-4">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
          <a
            href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Clientes/index.php"
            class="btn btn-outline-secondary btn-sm"
            title="Volver al listado de clientes"
          >
            <i class="bi bi-arrow-left"></i>
          </a>
          <div>
            <h1 class="sonia-page-title">Perfil de cliente</h1>
            <p class="sonia-page-subtitle mb-0">Estado de cuenta, presupuestos aprobados y comprobantes de pago.</p>
          </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <?php $urlEstadoCuenta = $baseUrl . '/Controller/ClienteController.php?accion=estado_cuenta_pdf&id=' . $clienteId; ?>
          <div class="btn-group btn-group-sm" role="group" aria-label="Estado de cuenta">
            <a
              href="<?= htmlspecialchars($urlEstadoCuenta, ENT_QUOTES, 'UTF-8') ?>"
              target="_blank"
              rel="noopener"
              class="btn btn-outline-secondary"
              title="Abrir estado de cuenta en PDF"
            >
              <i class="bi bi-file-earmark-text me-1"></i>Estado de cuenta
            </a>
            <a
              href="<?= htmlspecialchars($urlEstadoCuenta . '&descargar=1', ENT_QUOTES, 'UTF-8') ?>"
              class="btn btn-outline-secondary"
              title="Descargar estado de cuenta en PDF"
              aria-label="Descargar estado de cuenta en PDF"
            >
              <i class="bi bi-download"></i>
            </a>
          </div>
          <button type="button" id="btnPerfilRegistrarPago" class="btn btn-primary btn-sm px-3" disabled>
            <i class="bi bi-cash-coin me-1"></i>Registrar pago
          </button>
          <a
            href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php?nuevo=1"
            class="btn btn-outline-primary btn-sm"
          >
            <i class="bi bi-plus-lg me-1"></i>Nuevo presupuesto
          </a>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid px-3 px-md-4">

      <!-- Ficha del cliente -->
      <div class="card mb-3">
        <div class="card-body">
          <div class="row align-items-center g-3">
            <div class="col-auto">
              <div
                id="perfilAvatar"
                class="rounded-3 d-flex align-items-center justify-content-center fw-bold fs-4"
                style="width: 56px; height: 56px; background: var(--sonia-accent-soft); color: var(--sonia-accent);"
              >
                --
              </div>
            </div>
            <div class="col">
              <h2 class="h5 fw-bold mb-1" id="perfilNombre">Cargando cliente...</h2>
              <div class="d-flex flex-wrap gap-3 small text-secondary" id="perfilContacto">
                <span><i class="bi bi-telephone me-1"></i>—</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Indicadores financieros -->
      <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div class="sonia-metric-top">
              <span class="sonia-metric-label">Presupuestos</span>
              <span class="sonia-metric-icon is-accent"><i class="bi bi-file-earmark-text"></i></span>
            </div>
            <p class="sonia-metric-value" id="kpiTotalPresupuestos">0</p>
            <div class="sonia-metric-meta" id="kpiMontoCotizado">Cotizado: $0.00</div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div class="sonia-metric-top">
              <span class="sonia-metric-label">Aprobado / contratado</span>
              <span class="sonia-metric-icon is-ink"><i class="bi bi-check2-circle"></i></span>
            </div>
            <p class="sonia-metric-value" id="kpiMontoAprobado">$0.00</p>
            <div class="sonia-metric-meta" id="kpiDetalleEstados">0 aprobados · 0 pagados</div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div class="sonia-metric-top">
              <span class="sonia-metric-label">Total pagado</span>
              <span class="sonia-metric-icon is-ok"><i class="bi bi-cash-stack"></i></span>
            </div>
            <p class="sonia-metric-value" id="kpiTotalPagado">$0.00</p>
            <div class="sonia-metric-meta" id="kpiTotalRecibos">0 recibos emitidos</div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div class="sonia-metric-top">
              <span class="sonia-metric-label">Saldo pendiente</span>
              <span class="sonia-metric-icon is-warn"><i class="bi bi-hourglass-split"></i></span>
            </div>
            <p class="sonia-metric-value" id="kpiSaldoPendiente">$0.00</p>
            <div class="sonia-metric-meta">Sobre presupuestos aprobados</div>
          </div>
        </div>
      </div>

      <!-- Pestañas: Presupuestos y Pagos -->
      <div class="card">
        <div class="card-header p-0 px-3">
          <ul class="nav sonia-tabs" id="tabsPerfilCliente" role="tablist">
            <li class="nav-item" role="presentation">
              <button
                class="nav-link active"
                id="tab-presupuestos-btn"
                data-bs-toggle="tab"
                data-bs-target="#tab-presupuestos"
                type="button"
                role="tab"
                aria-controls="tab-presupuestos"
                aria-selected="true"
              >
                Presupuestos
                <span class="badge text-bg-secondary ms-1" id="badgeCountPresupuestos">0</span>
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button
                class="nav-link"
                id="tab-pagos-btn"
                data-bs-toggle="tab"
                data-bs-target="#tab-pagos"
                type="button"
                role="tab"
                aria-controls="tab-pagos"
                aria-selected="false"
              >
                Pagos y recibos
                <span class="badge text-bg-success ms-1" id="badgeCountPagos">0</span>
              </button>
            </li>
          </ul>
        </div>

        <div class="card-body">
          <div class="tab-content" id="tabsPerfilClienteContent">
            <div class="tab-pane fade show active" id="tab-presupuestos" role="tabpanel" aria-labelledby="tab-presupuestos-btn">
              <div class="table-responsive">
                <table id="tablaPerfilPresupuestos" class="table table-bordered table-hover w-100">
                  <thead>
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

            <div class="tab-pane fade" id="tab-pagos" role="tabpanel" aria-labelledby="tab-pagos-btn">
              <div class="table-responsive">
                <table id="tablaPerfilPagos" class="table table-bordered table-hover w-100">
                  <thead>
                    <tr>
                      <th>Folio recibo</th>
                      <th>Presupuesto</th>
                      <th>Fecha pago</th>
                      <th class="text-center">Periodicidad</th>
                      <th>Método</th>
                      <th class="text-end">Monto pagado</th>
                      <th class="text-end">Saldo restante</th>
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
