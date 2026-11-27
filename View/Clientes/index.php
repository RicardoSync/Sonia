<?php
/**
 * Archivo: View/Clientes/index.php
 * Tipo: View (Vista Principal del Módulo de Clientes)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 */

$paginaTitulo = 'Clientes';
$moduloActivo = 'clientes';
$scriptModulo = 'assets/js/modulos/clientes/clientes.js';

require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/navbar.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<main class="app-main">
  <div class="app-content-header sonia-page-header">
    <div class="container-fluid px-3 px-md-4">
      <div class="row align-items-end g-2">
        <div class="col-md-7">
          <h1 class="sonia-page-title">Clientes</h1>
          <p class="sonia-page-subtitle">Directorio de clientes, historial de presupuestos y saldos.</p>
        </div>
        <div class="col-md-5 text-md-end">
          <button
            type="button"
            class="btn btn-primary btn-sm px-3"
            data-bs-toggle="modal"
            data-bs-target="#modalCrearCliente"
          >
            <i class="bi bi-person-plus me-1"></i>Nuevo cliente
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid px-3 px-md-4">

      <div class="sonia-toolbar">
        <form id="formFiltroClientes" class="row g-2 align-items-end">
          <div class="col-12 col-sm-6 col-md-3">
            <label for="cliFechaInicio" class="form-label small fw-semibold mb-1">Registrado desde</label>
            <input type="date" id="cliFechaInicio" name="fecha_inicio" class="form-control form-control-sm" />
          </div>
          <div class="col-12 col-sm-6 col-md-3">
            <label for="cliFechaFin" class="form-label small fw-semibold mb-1">Registrado hasta</label>
            <input type="date" id="cliFechaFin" name="fecha_fin" class="form-control form-control-sm" />
          </div>
          <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3">
              <i class="bi bi-funnel me-1"></i>Filtrar
            </button>
            <button type="button" id="btnLimpiarFiltroClientes" class="btn btn-outline-secondary btn-sm">
              Mostrar todos
            </button>
          </div>
        </form>
      </div>

      <div class="card">
        <div class="card-header">
          <h2 class="card-title mb-0">Listado de clientes</h2>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table id="tablaClientes" class="table table-bordered table-hover w-100">
              <thead>
                <tr>
                  <th style="width: 60px;">ID</th>
                  <th>Nombre / Razón social</th>
                  <th>Teléfono</th>
                  <th>Correo electrónico</th>
                  <th>Dirección</th>
                  <th>Presupuestos</th>
                  <th>Fecha alta</th>
                  <th class="text-center" style="width: 175px;">Acciones</th>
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
require_once __DIR__ . '/../Layouts/footer.php';
?>
