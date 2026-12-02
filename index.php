<?php
/**
 * Archivo: index.php
 * Tipo: View Principal (Tablero General / Dashboard con Gráfica de Últimos 3 Meses)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 */

// Sin sesión, la raíz del sitio muestra la página de inicio pública:
// inicio.php -> login.php -> index.php (panel)
require_once __DIR__ . '/Includes/auth.php';
if (!estaAutenticado()) {
    header('Location: ' . obtenerBaseUrlProyecto() . '/inicio.php');
    exit;
}

$paginaTitulo = 'Tablero general';
$moduloActivo = 'dashboard';
$scriptModulo = 'assets/js/modulos/dashboard/dashboard.js';

require_once __DIR__ . '/View/Layouts/header.php';
require_once __DIR__ . '/View/Layouts/navbar.php';
require_once __DIR__ . '/View/Layouts/sidebar.php';
?>

<main class="app-main">
  <div class="app-content-header sonia-page-header">
    <div class="container-fluid px-3 px-md-4">
      <div class="row align-items-end g-2">
        <div class="col-md-7">
          <h1 class="sonia-page-title">Tablero general</h1>
          <p class="sonia-page-subtitle">Resumen de presupuestos emitidos, evolución de los últimos 3 meses y cartera activa.</p>
        </div>
        <div class="col-md-5 text-md-end">
          <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php?nuevo=1" class="btn btn-primary btn-sm px-3">
            <i class="bi bi-plus-lg me-1"></i>Crear presupuesto
          </a>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid px-3 px-md-4">

      <!-- Tira de métricas principales -->
      <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div>
              <div class="sonia-metric-top">
                <span class="sonia-metric-label">Total cotizado</span>
                <span class="sonia-metric-icon is-accent"><i class="bi bi-cash-stack"></i></span>
              </div>
              <p class="sonia-metric-value" id="kpiMontoTotal">$0.00</p>
              <div class="sonia-metric-meta"><span id="kpiTotalPresupuestos">0</span> presupuestos registrados</div>
            </div>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php" class="sonia-metric-link">
              Ver presupuestos
            </a>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div>
              <div class="sonia-metric-top">
                <span class="sonia-metric-label">Pendientes</span>
                <span class="sonia-metric-icon is-warn"><i class="bi bi-hourglass-split"></i></span>
              </div>
              <p class="sonia-metric-value" id="kpiPendientes">0</p>
              <div class="sonia-metric-meta">Importe: <span id="kpiMontoPendientes" class="sonia-num">$0.00</span></div>
            </div>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php?estado=pendiente" class="sonia-metric-link">
              Revisar pendientes
            </a>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div>
              <div class="sonia-metric-top">
                <span class="sonia-metric-label">Aprobados y pagados</span>
                <span class="sonia-metric-icon is-ok"><i class="bi bi-check2-circle"></i></span>
              </div>
              <p class="sonia-metric-value" id="kpiAprobadosPagados">0</p>
              <div class="sonia-metric-meta">Monto: <span id="kpiMontoExito" class="sonia-num">$0.00</span></div>
            </div>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php?estado=aprobado" class="sonia-metric-link">
              Ver aprobados
            </a>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div>
              <div class="sonia-metric-top">
                <span class="sonia-metric-label">Clientes activos</span>
                <span class="sonia-metric-icon is-ink"><i class="bi bi-people"></i></span>
              </div>
              <p class="sonia-metric-value" id="kpiTotalClientes">0</p>
              <div class="sonia-metric-meta"><span id="kpiTotalProductos">0</span> productos y servicios</div>
            </div>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Clientes/index.php" class="sonia-metric-link">
              Administrar clientes
            </a>
          </div>
        </div>
      </div>

      <!-- Gráfica de estadísticas de los últimos 3 meses + Distribución por estado -->
      <div class="row g-3 mb-4">
        <div class="col-lg-8">
          <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
              <div>
                <h2 class="card-title mb-0">Estadísticas de los últimos 3 meses</h2>
                <div class="small text-secondary mt-1">Comparativa mensual entre cotizado, aprobado/pagado y cobrado en abonos.</div>
              </div>
            </div>
            <div class="card-body">
              <div style="position: relative; height: 280px;">
                <canvas id="graficaUltimos3Meses" aria-label="Estadísticas de los últimos 3 meses"></canvas>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="card h-100">
            <div class="card-header">
              <h2 class="card-title mb-0">Distribución por estado</h2>
            </div>
            <div class="card-body d-flex flex-column justify-content-between">
              <div>
                <div class="mb-3">
                  <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary fw-semibold">Pendientes</span>
                    <strong id="lblDistPendientes" class="sonia-num">0 ($0.00)</strong>
                  </div>
                  <div class="progress" style="height: 6px;">
                    <div id="barPendientes" class="progress-bar bg-warning" style="width: 0%"></div>
                  </div>
                </div>

                <div class="mb-3">
                  <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary fw-semibold">Aprobados</span>
                    <strong id="lblDistAprobados" class="sonia-num">0 ($0.00)</strong>
                  </div>
                  <div class="progress" style="height: 6px;">
                    <div id="barAprobados" class="progress-bar bg-success" style="width: 0%"></div>
                  </div>
                </div>

                <div class="mb-3">
                  <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary fw-semibold">Pagados</span>
                    <strong id="lblDistPagados" class="sonia-num">0 ($0.00)</strong>
                  </div>
                  <div class="progress" style="height: 6px;">
                    <div id="barPagados" class="progress-bar" style="width: 0%; background-color: var(--sonia-accent);"></div>
                  </div>
                </div>

                <div class="mb-4">
                  <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary fw-semibold">Rechazados</span>
                    <strong id="lblDistRechazados" class="sonia-num">0 ($0.00)</strong>
                  </div>
                  <div class="progress" style="height: 6px;">
                    <div id="barRechazados" class="progress-bar bg-danger" style="width: 0%"></div>
                  </div>
                </div>
              </div>

              <div class="d-grid gap-2 pt-3 border-top">
                <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Clientes/index.php" class="btn btn-outline-secondary btn-sm text-start py-2">
                  <i class="bi bi-people me-2"></i>Catálogo de clientes
                </a>
                <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Productos/index.php" class="btn btn-outline-secondary btn-sm text-start py-2">
                  <i class="bi bi-box-seam me-2"></i>Productos y servicios
                </a>
                <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Adminwisp/index.php" class="btn btn-outline-primary btn-sm text-start py-2">
                  <i class="bi bi-plug me-2"></i>Conexión API AdminWisp
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabla de presupuestos recientes -->
      <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h2 class="card-title mb-0">Presupuestos recientes</h2>
          <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php" class="btn btn-outline-secondary btn-sm">
            Ver todos
          </a>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover mb-0" id="tablaRecientesDashboard">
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
      </div>

    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<?php require_once __DIR__ . '/View/Layouts/footer.php'; ?>
