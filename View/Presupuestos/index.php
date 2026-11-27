<?php
/**
 * Archivo: View/Presupuestos/index.php
 * Tipo: View (Vista Principal del Módulo de Presupuestos)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Vista maestra del sistema de presupuestos construida con AdminLTE 4 (`/dist`).
 * Incluye tarjetas resumen en vivo, filtros por rango de fechas y estado,
 * listado interactivo DataTables, generación directa de PDFs y modales CRUD
 * (`modal_crear.php`, `modal_editar.php`, `modal_ver.php`).
 */

$paginaTitulo = 'Presupuestos';
$moduloActivo = 'presupuestos';
$scriptModulo = 'assets/js/modulos/presupuestos/presupuestos.js';

require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/navbar.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h3 class="mb-0 fw-semibold">
            <i class="bi bi-file-earmark-richtext me-2 text-primary"></i>Gestión de Presupuestos
          </h3>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end mb-0">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php">Sonia</a></li>
            <li class="breadcrumb-item active" aria-current="page">Presupuestos</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

      <!-- Indicadores Rápidos (Info Boxes de AdminLTE 4) -->
      <div class="row mb-2">
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon text-bg-primary shadow-sm"><i class="bi bi-files"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Cotizaciones Filtradas</span>
              <span class="info-box-number" id="resumenCantTotal">0</span>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon text-bg-info shadow-sm"><i class="bi bi-currency-dollar"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Importe Total</span>
              <span class="info-box-number" id="resumenMontoTotal">$0.00</span>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon text-bg-warning shadow-sm"><i class="bi bi-clock-history"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Pendientes</span>
              <span class="info-box-number" id="resumenMontoPendiente">$0.00</span>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon text-bg-success shadow-sm"><i class="bi bi-check2-all"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Aprobados + Pagados</span>
              <span class="info-box-number" id="resumenMontoAprobado">$0.00</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Barra de Filtros por Fecha y Estado -->
      <div class="card card-outline card-primary mb-3 shadow-sm">
        <div class="card-body py-3">
          <form id="formFiltroPresupuestos" class="row g-2 align-items-end">
            <div class="col-12 col-sm-6 col-md-2">
              <label for="presFechaInicio" class="form-label small fw-semibold mb-1">
                <i class="bi bi-calendar-event me-1"></i>Fecha Inicio
              </label>
              <input type="date" id="presFechaInicio" name="fecha_inicio" class="form-control form-control-sm" />
            </div>
            <div class="col-12 col-sm-6 col-md-2">
              <label for="presFechaFin" class="form-label small fw-semibold mb-1">
                <i class="bi bi-calendar-check me-1"></i>Fecha Fin
              </label>
              <input type="date" id="presFechaFin" name="fecha_fin" class="form-control form-control-sm" />
            </div>
            <div class="col-12 col-sm-6 col-md-2">
              <label for="presFiltroEstado" class="form-label small fw-semibold mb-1">
                <i class="bi bi-flag me-1"></i>Estado
              </label>
              <select id="presFiltroEstado" name="estado" class="form-select form-select-sm">
                <option value="">Todos los estados</option>
                <option value="pendiente">Pendiente</option>
                <option value="aprobado">Aprobado</option>
                <option value="pagado">Pagado</option>
                <option value="rechazado">Rechazado</option>
              </select>
            </div>
            <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
              <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-funnel-fill me-1"></i>Filtrar
              </button>
              <button type="button" id="btnPresMesActual" class="btn btn-outline-secondary btn-sm">
                Este Mes
              </button>
              <button type="button" id="btnLimpiarFiltroPres" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Todos
              </button>
              <button type="button" class="btn btn-success btn-sm ms-md-auto" id="btnAbrirNuevoPresupuesto">
                <i class="bi bi-plus-circle-fill me-1"></i>Nuevo Presupuesto
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Tabla Principal de Presupuestos -->
      <div class="card shadow-sm">
        <div class="card-header">
          <h3 class="card-title fw-semibold mb-0">Listado de Presupuestos</h3>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table id="tablaPresupuestos" class="table table-bordered table-hover w-100">
              <thead class="table-light">
                <tr>
                  <th style="width: 130px;">Folio</th>
                  <th>Cliente</th>
                  <th style="width: 110px;">Emisión</th>
                  <th style="width: 115px;">Vigencia</th>
                  <th class="text-end" style="width: 115px;">Subtotal</th>
                  <th class="text-end" style="width: 105px;">IVA</th>
                  <th class="text-end" style="width: 125px;">Total</th>
                  <th class="text-center" style="width: 135px;">Estado</th>
                  <th class="text-center" style="width: 215px;">Acciones / PDF</th>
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

