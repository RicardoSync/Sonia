<?php
/**
 * Archivo: View/Productos/index.php
 * Tipo: View (Vista Principal del Módulo de Productos y Servicios)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 */

$paginaTitulo = 'Productos y servicios';
$moduloActivo = 'productos';
$scriptModulo = 'assets/js/modulos/productos/productos.js';

require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/navbar.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<main class="app-main">
  <div class="app-content-header sonia-page-header">
    <div class="container-fluid px-3 px-md-4">
      <div class="row align-items-end g-2">
        <div class="col-md-7">
          <h1 class="sonia-page-title">Productos y servicios</h1>
          <p class="sonia-page-subtitle">Catálogo de conceptos y precios base disponibles para cotizar.</p>
        </div>
        <div class="col-md-5 text-md-end">
          <button type="button" class="btn btn-primary btn-sm px-3" id="btnAbrirCrearProducto">
            <i class="bi bi-plus-lg me-1"></i>Nuevo producto o servicio
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid px-3 px-md-4">

      <div class="sonia-toolbar">
        <form id="formFiltroProductos" class="row g-2 align-items-end">
          <div class="col-12 col-sm-6 col-md-2">
            <label for="prodFechaInicio" class="form-label small fw-semibold mb-1">Fecha inicio</label>
            <input type="date" id="prodFechaInicio" name="fecha_inicio" class="form-control form-control-sm" />
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <label for="prodFechaFin" class="form-label small fw-semibold mb-1">Fecha fin</label>
            <input type="date" id="prodFechaFin" name="fecha_fin" class="form-control form-control-sm" />
          </div>
          <div class="col-12 col-sm-6 col-md-3">
            <label for="prodFiltroTipo" class="form-label small fw-semibold mb-1">Tipo</label>
            <select id="prodFiltroTipo" name="tipo" class="form-select form-select-sm">
              <option value="">Todos</option>
              <option value="servicio">Servicios</option>
              <option value="producto">Productos</option>
            </select>
          </div>
          <div class="col-12 col-md-5 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3">
              <i class="bi bi-funnel me-1"></i>Filtrar
            </button>
            <button type="button" id="btnLimpiarFiltroProductos" class="btn btn-outline-secondary btn-sm">
              Limpiar
            </button>
          </div>
        </form>
      </div>

      <div class="card">
        <div class="card-header">
          <h2 class="card-title mb-0">Catálogo de conceptos</h2>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table id="tablaProductos" class="table table-bordered table-hover w-100">
              <thead>
                <tr>
                  <th style="width: 110px;">Código</th>
                  <th>Nombre / Descripción</th>
                  <th style="width: 105px;">Tipo</th>
                  <th style="width: 95px;">Unidad</th>
                  <th class="text-end" style="width: 130px;">Precio base</th>
                  <th class="text-center" style="width: 100px;">Estado</th>
                  <th style="width: 115px;">Fecha alta</th>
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
require_once __DIR__ . '/../Layouts/footer.php';
?>
