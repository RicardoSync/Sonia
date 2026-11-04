<?php
/**
 * Archivo: index.php
 * Tipo: View Principal (Tablero General / Dashboard)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Punto de entrada principal de Sonia. Muestra indicadores clave de desempeño (KPIs),
 * filtro dinámico por rango de fechas, accesos rápidos a catálogos y listado de los
 * presupuestos emitidos recientemente con descarga o visualización directa de PDF.
 */

$paginaTitulo = 'Tablero General';
$moduloActivo = 'dashboard';
$scriptModulo = 'assets/js/modulos/dashboard/dashboard.js';

require_once __DIR__ . '/View/Layouts/header.php';
require_once __DIR__ . '/View/Layouts/navbar.php';
require_once __DIR__ . '/View/Layouts/sidebar.php';
?>

<main class="app-main">
  <!--begin::App Content Header-->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h3 class="mb-0 fw-semibold">
            <i class="bi bi-speedometer2 me-2 text-primary"></i>Tablero General
          </h3>
          <small class="text-secondary">Resumen operativo de presupuestos en Sonia</small>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end mb-0">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php">Sonia</a></li>
            <li class="breadcrumb-item active" aria-current="page">Tablero</li>
          </ol>
        </div>
      </div>
    </div>
  </div>
  <!--end::App Content Header-->

  <!--begin::App Content-->
  <div class="app-content">
    <div class="container-fluid">

      <!-- Filtro por Rango de Fechas -->
      <div class="card card-outline card-primary mb-4 shadow-sm">
        <div class="card-body py-3">
          <form id="formFiltroDashboard" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
              <label for="dashFechaInicio" class="form-label small fw-semibold mb-1">
                <i class="bi bi-calendar-event me-1"></i>Fecha Inicio
              </label>
              <input type="date" id="dashFechaInicio" name="fecha_inicio" class="form-control form-control-sm" />
            </div>
            <div class="col-12 col-md-3">
              <label for="dashFechaFin" class="form-label small fw-semibold mb-1">
                <i class="bi bi-calendar-check me-1"></i>Fecha Fin
              </label>
              <input type="date" id="dashFechaFin" name="fecha_fin" class="form-control form-control-sm" />
            </div>
            <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
              <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-funnel-fill me-1"></i>Filtrar
              </button>
              <button type="button" id="btnDashHoy" class="btn btn-outline-secondary btn-sm">
                Hoy
              </button>
              <button type="button" id="btnDashMes" class="btn btn-outline-secondary btn-sm">
                Este Mes
              </button>
              <button type="button" id="btnDashLimpiar" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Todo
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Tarjetas KPI Superiores (Small Boxes de AdminLTE 4) -->
      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-primary shadow-sm">
            <div class="inner">
              <h3 id="kpiMontoTotal">$0.00</h3>
              <p>Total Cotizado (<span id="kpiTotalPresupuestos">0</span> presupuestos)</p>
            </div>
            <i class="small-box-icon bi bi-cash-stack"></i>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
              Ver presupuestos <i class="bi bi-arrow-right-circle ms-1"></i>
            </a>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-warning shadow-sm">
            <div class="inner">
              <h3 id="kpiPendientes">0</h3>
              <p>Pendientes (<span id="kpiMontoPendientes">$0.00</span>)</p>
            </div>
            <i class="small-box-icon bi bi-hourglass-split"></i>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php?estado=pendiente" class="small-box-footer link-dark link-underline-opacity-0 link-underline-opacity-50-hover">
              Revisar pendientes <i class="bi bi-arrow-right-circle ms-1"></i>
            </a>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-success shadow-sm">
            <div class="inner">
              <h3 id="kpiAprobadosPagados">0</h3>
              <p>Aprobados / Pagados (<span id="kpiMontoExito">$0.00</span>)</p>
            </div>
            <i class="small-box-icon bi bi-check2-circle"></i>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php?estado=aprobado" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
              Ver aprobados <i class="bi bi-arrow-right-circle ms-1"></i>
            </a>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-info shadow-sm">
            <div class="inner">
              <h3 id="kpiTotalClientes">0</h3>
              <p>Clientes | <span id="kpiTotalProductos">0</span> Productos Activos</p>
            </div>
            <i class="small-box-icon bi bi-people-fill"></i>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Clientes/index.php" class="small-box-footer link-dark link-underline-opacity-0 link-underline-opacity-50-hover">
              Gestionar clientes <i class="bi bi-arrow-right-circle ms-1"></i>
            </a>
          </div>
        </div>
      </div>

      <!-- Fila Principal: Últimos Presupuestos + Accesos Rápidos -->
      <div class="row">
        <div class="col-lg-8">
          <div class="card shadow-sm mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title fw-semibold mb-0">
                <i class="bi bi-clock-history me-2 text-primary"></i>Presupuestos del Periodo
              </h3>
              <div class="ms-auto">
                <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php?nuevo=1" class="btn btn-primary btn-sm">
                  <i class="bi bi-plus-circle me-1"></i>Crear Presupuesto
                </a>
              </div>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-hover table-striped mb-0" id="tablaRecientesDashboard">
                  <thead>
                    <tr>
                      <th>Folio</th>
                      <th>Cliente</th>
                      <th>Fecha</th>
                      <th>Estado</th>
                      <th class="text-end">Total</th>
                      <th class="text-center">PDF</th>
                    </tr>
                  </thead>
                  <tbody id="tbodyRecientesDashboard">
                    <tr>
                      <td colspan="6" class="text-center py-4 text-secondary">Cargando información...</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
            <div class="card-footer text-end">
              <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php" class="btn btn-sm btn-outline-primary">
                Ir al módulo completo de Presupuestos <i class="bi bi-arrow-right ms-1"></i>
              </a>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <!-- Distribución por Estado -->
          <div class="card shadow-sm mb-4">
            <div class="card-header">
              <h3 class="card-title fw-semibold mb-0">
                <i class="bi bi-pie-chart-fill me-2 text-primary"></i>Distribución por Estado
              </h3>
            </div>
            <div class="card-body">
              <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                  <span><span class="badge text-bg-warning me-1">Pendientes</span></span>
                  <strong id="lblDistPendientes">0 ($0.00)</strong>
                </div>
                <div class="progress" style="height: 8px;">
                  <div id="barPendientes" class="progress-bar bg-warning" style="width: 0%"></div>
                </div>
              </div>

              <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                  <span><span class="badge text-bg-success me-1">Aprobados</span></span>
                  <strong id="lblDistAprobados">0 ($0.00)</strong>
                </div>
                <div class="progress" style="height: 8px;">
                  <div id="barAprobados" class="progress-bar bg-success" style="width: 0%"></div>
                </div>
              </div>

              <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                  <span><span class="badge text-bg-primary me-1">Pagados</span></span>
                  <strong id="lblDistPagados">0 ($0.00)</strong>
                </div>
                <div class="progress" style="height: 8px;">
                  <div id="barPagados" class="progress-bar bg-primary" style="width: 0%"></div>
                </div>
              </div>

              <div>
                <div class="d-flex justify-content-between small mb-1">
                  <span><span class="badge text-bg-danger me-1">Rechazados</span></span>
                  <strong id="lblDistRechazados">0 ($0.00)</strong>
                </div>
                <div class="progress" style="height: 8px;">
                  <div id="barRechazados" class="progress-bar bg-danger" style="width: 0%"></div>
                </div>
              </div>
            </div>
          </div>

          <!-- Accesos Rápidos -->
          <div class="card shadow-sm">
            <div class="card-header">
              <h3 class="card-title fw-semibold mb-0">
                <i class="bi bi-lightning-charge-fill me-2 text-warning"></i>Acciones Rápidas
              </h3>
            </div>
            <div class="card-body d-grid gap-2">
              <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php?nuevo=1" class="btn btn-outline-primary text-start">
                <i class="bi bi-file-earmark-plus me-2"></i>Emitir Nuevo Presupuesto
              </a>
              <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Clientes/index.php" class="btn btn-outline-secondary text-start">
                <i class="bi bi-person-plus me-2"></i>Administrar Catálogo de Clientes
              </a>
              <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Productos/index.php" class="btn btn-outline-secondary text-start">
                <i class="bi bi-box-seam me-2"></i>Administrar Productos y Servicios
              </a>
              <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Empresa/index.php" class="btn btn-outline-secondary text-start">
                <i class="bi bi-building-gear me-2"></i>Configurar Datos Fiscales y Logo PDF
              </a>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
  <!--end::App Content-->
</main>

<?php require_once __DIR__ . '/View/Layouts/footer.php'; ?>

