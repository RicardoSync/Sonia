<?php
/**
 * Archivo: View/Productos/index.php
 * Tipo: View (Vista Principal del Módulo de Productos y Servicios)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Interfaz CRUD para gestionar el catálogo de Productos y Servicios en Sonia.
 * Incluye filtros por rango de fechas de registro y tipo de concepto, tabla DataTables
 * y modales separados para alta (`modal_crear.php`) y edición (`modal_editar.php`).
 */

$paginaTitulo = 'Productos y Servicios';
$moduloActivo = 'productos';
$scriptModulo = 'assets/js/modulos/productos/productos.js';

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
            <i class="bi bi-box-seam-fill me-2 text-primary"></i>Productos y Servicios
          </h3>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end mb-0">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php">Sonia</a></li>
            <li class="breadcrumb-item active" aria-current="page">Productos y Servicios</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

      <!-- Filtro por Fechas y Clasificación -->
      <div class="card card-outline card-primary mb-3 shadow-sm">
        <div class="card-body py-3">
          <form id="formFiltroProductos" class="row g-2 align-items-end">
            <div class="col-12 col-sm-6 col-md-2">
              <label for="prodFechaInicio" class="form-label small fw-semibold mb-1">
                <i class="bi bi-calendar-event me-1"></i>Fecha Inicio
              </label>
              <input type="date" id="prodFechaInicio" name="fecha_inicio" class="form-control form-control-sm" />
            </div>
            <div class="col-12 col-sm-6 col-md-2">
              <label for="prodFechaFin" class="form-label small fw-semibold mb-1">
                <i class="bi bi-calendar-check me-1"></i>Fecha Fin
              </label>
              <input type="date" id="prodFechaFin" name="fecha_fin" class="form-control form-control-sm" />
            </div>
            <div class="col-12 col-sm-6 col-md-2">
              <label for="prodFiltroTipo" class="form-label small fw-semibold mb-1">
                <i class="bi bi-tags me-1"></i>Tipo
              </label>
              <select id="prodFiltroTipo" name="tipo" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="servicio">Servicios</option>
                <option value="producto">Productos</option>
              </select>
            </div>
            <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
              <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-funnel-fill me-1"></i>Filtrar
              </button>
              <button type="button" id="btnLimpiarFiltroProductos" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Limpiar
              </button>
              <button
                type="button"
                class="btn btn-success btn-sm ms-md-auto"
                id="btnAbrirCrearProducto"
              >
                <i class="bi bi-plus-circle-fill me-1"></i>Nuevo Producto / Servicio
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Tabla Catálogo -->
      <div class="card shadow-sm">
        <div class="card-header">
          <h3 class="card-title fw-semibold mb-0">Catálogo de Conceptos</h3>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table id="tablaProductos" class="table table-bordered table-hover w-100">
              <thead class="table-light">
                <tr>
                  <th style="width: 110px;">Código</th>
                  <th>Nombre / Descripción</th>
                  <th style="width: 105px;">Tipo</th>
                  <th style="width: 95px;">Unidad</th>
                  <th class="text-end" style="width: 130px;">Precio Base</th>
                  <th class="text-center" style="width: 100px;">Estado</th>
                  <th style="width: 115px;">Fecha Alta</th>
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

