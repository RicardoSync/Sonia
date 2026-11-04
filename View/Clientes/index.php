<?php
/**
 * Archivo: View/Clientes/index.php
 * Tipo: View (Vista Principal del Módulo de Clientes)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Interfaz de administración CRUD de Clientes construida con AdminLTE 4 (`/dist`).
 * Incorpora filtro por rango de fechas de registro, tabla interactiva DataTables
 * y modales independientes para creación (`modal_crear.php`) y edición (`modal_editar.php`).
 */

$paginaTitulo = 'Clientes';
$moduloActivo = 'clientes';
$scriptModulo = 'assets/js/modulos/clientes/clientes.js';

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
            <i class="bi bi-people-fill me-2 text-primary"></i>Gestión de Clientes
          </h3>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end mb-0">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php">Sonia</a></li>
            <li class="breadcrumb-item active" aria-current="page">Clientes</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

      <!-- Filtro por Rango de Fechas de Registro -->
      <div class="card card-outline card-primary mb-3 shadow-sm">
        <div class="card-body py-3">
          <form id="formFiltroClientes" class="row g-2 align-items-end">
            <div class="col-12 col-sm-6 col-md-3">
              <label for="cliFechaInicio" class="form-label small fw-semibold mb-1">
                <i class="bi bi-calendar-event me-1"></i>Registrado desde
              </label>
              <input type="date" id="cliFechaInicio" name="fecha_inicio" class="form-control form-control-sm" />
            </div>
            <div class="col-12 col-sm-6 col-md-3">
              <label for="cliFechaFin" class="form-label small fw-semibold mb-1">
                <i class="bi bi-calendar-check me-1"></i>Registrado hasta
              </label>
              <input type="date" id="cliFechaFin" name="fecha_fin" class="form-control form-control-sm" />
            </div>
            <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
              <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-funnel-fill me-1"></i>Filtrar por Fecha
              </button>
              <button type="button" id="btnLimpiarFiltroClientes" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Mostrar Todos
              </button>
              <button
                type="button"
                class="btn btn-success btn-sm ms-md-auto"
                data-bs-toggle="modal"
                data-bs-target="#modalCrearCliente"
              >
                <i class="bi bi-person-plus-fill me-1"></i>Nuevo Cliente
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Tabla Principal de Clientes -->
      <div class="card shadow-sm">
        <div class="card-header">
          <h3 class="card-title fw-semibold mb-0">Listado de Clientes Registrados</h3>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table id="tablaClientes" class="table table-bordered table-hover w-100">
              <thead class="table-light">
                <tr>
                  <th style="width: 60px;">ID</th>
                  <th>Nombre / Razón Social</th>
                  <th>Teléfono</th>
                  <th>Correo Electrónico</th>
                  <th>Dirección</th>
                  <th>Presupuestos</th>
                  <th>Fecha Alta</th>
                  <th class="text-center" style="width: 130px;">Acciones</th>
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

