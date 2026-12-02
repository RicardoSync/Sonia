<?php
/**
 * Archivo: View/Ahorro/index.php
 * Tipo: View (Vista Principal del Módulo de Ahorro)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Registro personal de ahorro (depósitos y retiros) independiente de los ingresos
 * reales. Muestra cuánto se debería tener ahorrado, la evolución del saldo en los
 * últimos 12 meses y el historial de movimientos con filtros por fecha y tipo.
 */

$paginaTitulo = 'Ahorro';
$moduloActivo = 'ahorro';
$scriptModulo = 'assets/js/modulos/ahorro/ahorro.js';

require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/navbar.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<main class="app-main">
  <div class="app-content-header sonia-page-header">
    <div class="container-fluid px-3 px-md-4">
      <div class="row align-items-end g-2">
        <div class="col-md-7">
          <h1 class="sonia-page-title">Ahorro</h1>
          <p class="sonia-page-subtitle">Anota lo que guardas para saber cuánto deberías tener ahorrado. No se mezcla con tus ingresos ni presupuestos.</p>
        </div>
        <div class="col-md-5 text-md-end">
          <button type="button" class="btn btn-outline-secondary btn-sm px-3 me-1" id="btnAbrirRetiro">
            <i class="bi bi-dash-lg me-1"></i>Registrar retiro
          </button>
          <button type="button" class="btn btn-primary btn-sm px-3" id="btnAbrirDeposito">
            <i class="bi bi-plus-lg me-1"></i>Registrar ahorro
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid px-3 px-md-4">

      <!-- Métricas -->
      <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div>
              <div class="sonia-metric-top">
                <span class="sonia-metric-label">Deberías tener</span>
                <span class="sonia-metric-icon is-ok"><i class="bi bi-piggy-bank"></i></span>
              </div>
              <p class="sonia-metric-value" id="kpiAhorroSaldo">$0.00</p>
              <div class="sonia-metric-meta">Último movimiento: <span id="kpiAhorroUltimo">—</span></div>
            </div>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div>
              <div class="sonia-metric-top">
                <span class="sonia-metric-label">Este mes</span>
                <span class="sonia-metric-icon is-accent"><i class="bi bi-calendar-check"></i></span>
              </div>
              <p class="sonia-metric-value" id="kpiAhorroMes">$0.00</p>
              <div class="sonia-metric-meta">Neto del mes en curso</div>
            </div>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div>
              <div class="sonia-metric-top">
                <span class="sonia-metric-label">Promedio mensual</span>
                <span class="sonia-metric-icon is-ink"><i class="bi bi-graph-up-arrow"></i></span>
              </div>
              <p class="sonia-metric-value" id="kpiAhorroPromedio">$0.00</p>
              <div class="sonia-metric-meta"><span id="kpiAhorroMovimientos">0</span> movimientos registrados</div>
            </div>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
          <div class="sonia-metric">
            <div>
              <div class="sonia-metric-top">
                <span class="sonia-metric-label">Total retirado</span>
                <span class="sonia-metric-icon is-warn"><i class="bi bi-box-arrow-up-right"></i></span>
              </div>
              <p class="sonia-metric-value" id="kpiAhorroRetirado">$0.00</p>
              <div class="sonia-metric-meta">Depositado: <span id="kpiAhorroDepositado" class="sonia-num">$0.00</span></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Gráfica -->
      <div class="card mb-4">
        <div class="card-header">
          <h2 class="card-title mb-0">Saldo acumulado de los últimos 12 meses</h2>
          <div class="small text-secondary mt-1">Lo que deberías tener ahorrado al cierre de cada mes.</div>
        </div>
        <div class="card-body">
          <div style="position: relative; height: 260px;">
            <canvas id="graficaAhorro" aria-label="Saldo acumulado de ahorro por mes"></canvas>
          </div>
        </div>
      </div>

      <!-- Filtros -->
      <div class="sonia-toolbar">
        <form id="formFiltroAhorro" class="row g-2 align-items-end">
          <div class="col-12 col-sm-6 col-md-2">
            <label for="ahoFechaInicio" class="form-label small fw-semibold mb-1">Fecha inicio</label>
            <input type="date" id="ahoFechaInicio" name="fecha_inicio" class="form-control form-control-sm" />
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <label for="ahoFechaFin" class="form-label small fw-semibold mb-1">Fecha fin</label>
            <input type="date" id="ahoFechaFin" name="fecha_fin" class="form-control form-control-sm" />
          </div>
          <div class="col-12 col-sm-6 col-md-3">
            <label for="ahoFiltroTipo" class="form-label small fw-semibold mb-1">Tipo</label>
            <select id="ahoFiltroTipo" name="tipo" class="form-select form-select-sm">
              <option value="">Todos</option>
              <option value="deposito">Depósitos</option>
              <option value="retiro">Retiros</option>
            </select>
          </div>
          <div class="col-12 col-md-5 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3">
              <i class="bi bi-funnel me-1"></i>Filtrar
            </button>
            <button type="button" id="btnLimpiarFiltroAhorro" class="btn btn-outline-secondary btn-sm">
              Limpiar
            </button>
          </div>
        </form>
      </div>

      <!-- Historial -->
      <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h2 class="card-title mb-0">Movimientos</h2>
          <div class="small text-secondary">
            En el periodo: <strong class="sonia-num text-success" id="lblFiltroDepositos">$0.00</strong> depositado ·
            <strong class="sonia-num text-danger" id="lblFiltroRetiros">$0.00</strong> retirado ·
            neto <strong class="sonia-num" id="lblFiltroNeto">$0.00</strong>
          </div>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table id="tablaAhorro" class="table table-bordered table-hover w-100">
              <thead>
                <tr>
                  <th style="width: 115px;">Fecha</th>
                  <th style="width: 110px;">Tipo</th>
                  <th>Concepto / Notas</th>
                  <th class="text-end" style="width: 140px;">Monto</th>
                  <th class="text-center" style="width: 120px;">Acciones</th>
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
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
