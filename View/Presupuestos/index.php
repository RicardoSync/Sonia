<?php
/**
 * Archivo: View/Presupuestos/index.php
 * Tipo: View (Vista Principal del Módulo de Presupuestos)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 */

$paginaTitulo = 'Presupuestos';
$moduloActivo = 'presupuestos';
$scriptModulo = 'assets/js/modulos/presupuestos/presupuestos.js';

require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/navbar.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<main class="app-main">
  <div class="app-content-header sonia-page-header">
    <div class="container-fluid px-3 px-md-4">
      <div class="row align-items-end g-2">
        <div class="col-md-7">
          <h1 class="sonia-page-title">Presupuestos</h1>
          <p class="sonia-page-subtitle">Emite cotizaciones en PDF, cambia su estado y registra abonos.</p>
        </div>
        <div class="col-md-5 text-md-end">
          <button type="button" class="btn btn-primary btn-sm px-3" id="btnAbrirNuevoPresupuesto">
            <i class="bi bi-plus-lg me-1"></i>Nuevo presupuesto
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid px-3 px-md-4">

      <!-- Tira de métricas -->
      <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div class="sonia-metric-top">
              <span class="sonia-metric-label">Cotizaciones filtradas</span>
              <span class="sonia-metric-icon is-accent"><i class="bi bi-files"></i></span>
            </div>
            <p class="sonia-metric-value" id="resumenCantTotal">0</p>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div class="sonia-metric-top">
              <span class="sonia-metric-label">Importe total</span>
              <span class="sonia-metric-icon is-ink"><i class="bi bi-currency-dollar"></i></span>
            </div>
            <p class="sonia-metric-value" id="resumenMontoTotal">$0.00</p>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div class="sonia-metric-top">
              <span class="sonia-metric-label">Pendientes</span>
              <span class="sonia-metric-icon is-warn"><i class="bi bi-clock-history"></i></span>
            </div>
            <p class="sonia-metric-value" id="resumenMontoPendiente">$0.00</p>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div class="sonia-metric-top">
              <span class="sonia-metric-label">Aprobados y pagados</span>
              <span class="sonia-metric-icon is-ok"><i class="bi bi-check2-all"></i></span>
            </div>
            <p class="sonia-metric-value" id="resumenMontoAprobado">$0.00</p>
          </div>
        </div>
      </div>

      <!-- Barra de filtros -->
      <div class="sonia-toolbar">
        <form id="formFiltroPresupuestos" class="row g-2 align-items-end">
          <div class="col-12 col-sm-6 col-md-2">
            <label for="presFechaInicio" class="form-label small fw-semibold mb-1">Fecha inicio</label>
            <input type="date" id="presFechaInicio" name="fecha_inicio" class="form-control form-control-sm" />
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <label for="presFechaFin" class="form-label small fw-semibold mb-1">Fecha fin</label>
            <input type="date" id="presFechaFin" name="fecha_fin" class="form-control form-control-sm" />
          </div>
          <div class="col-12 col-sm-6 col-md-3">
            <label for="presFiltroEstado" class="form-label small fw-semibold mb-1">Estado</label>
            <select id="presFiltroEstado" name="estado" class="form-select form-select-sm">
              <option value="">Todos los estados</option>
              <option value="pendiente">Pendiente</option>
              <option value="aprobado">Aprobado</option>
              <option value="pagado">Pagado</option>
              <option value="rechazado">Rechazado</option>
            </select>
          </div>
          <div class="col-12 col-md-5 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3">
              <i class="bi bi-funnel me-1"></i>Filtrar
            </button>
            <button type="button" id="btnPresMesActual" class="btn btn-outline-secondary btn-sm">Este mes</button>
            <button type="button" id="btnLimpiarFiltroPres" class="btn btn-outline-secondary btn-sm">Todos</button>
          </div>
        </form>
      </div>

      <!-- Tabla principal -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title mb-0">Listado de presupuestos</h2>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table id="tablaPresupuestos" class="table table-bordered table-hover w-100">
              <thead>
                <tr>
                  <th style="width: 130px;">Folio</th>
                  <th>Cliente</th>
                  <th style="width: 110px;">Emisión</th>
                  <th style="width: 115px;">Vigencia</th>
                  <th class="text-end" style="width: 115px;">Subtotal</th>
                  <th class="text-end" style="width: 105px;">IVA</th>
                  <th class="text-end" style="width: 125px;">Total</th>
                  <th class="text-center" style="width: 135px;">Estado</th>
                  <th class="text-center" style="width: 215px;">Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>
</main>

<?php
require_once __DIR__ . '/modal_crear.php';
require_once __DIR__ . '/modal_editar.php';
require_once __DIR__ . '/modal_ver.php';
require_once __DIR__ . '/../Clientes/modal_pago.php';
require_once __DIR__ . '/../Layouts/footer.php';
?>
