<?php
/**
 * Archivo: View/Usuarios/index.php
 * Tipo: View (Vista Principal del Módulo de Usuarios)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Interfaz CRUD para gestionar las cuentas de acceso a Sonia construida con AdminLTE 4 (`/dist`).
 * Incluye filtro por rango de fechas de alta y rol, tabla DataTables y modales separados
 * para creación (`modal_crear.php`) y edición (`modal_editar.php`).
 */

$paginaTitulo = 'Usuarios';
$moduloActivo = 'usuarios';
$scriptModulo = 'assets/js/modulos/usuarios/usuarios.js';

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
            <i class="bi bi-person-badge-fill me-2 text-primary"></i>Gestión de Usuarios
          </h3>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end mb-0">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php">Sonia</a></li>
            <li class="breadcrumb-item active" aria-current="page">Usuarios</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

      <!-- Filtro por Rango de Fechas y Rol -->
      <div class="card card-outline card-primary mb-3 shadow-sm">
        <div class="card-body py-3">
          <form id="formFiltroUsuarios" class="row g-2 align-items-end">
            <div class="col-12 col-sm-6 col-md-2">
              <label for="usrFechaInicio" class="form-label small fw-semibold mb-1">
                <i class="bi bi-calendar-event me-1"></i>Alta desde
              </label>
              <input type="date" id="usrFechaInicio" name="fecha_inicio" class="form-control form-control-sm" />
            </div>
            <div class="col-12 col-sm-6 col-md-2">
              <label for="usrFechaFin" class="form-label small fw-semibold mb-1">
                <i class="bi bi-calendar-check me-1"></i>Alta hasta
              </label>
              <input type="date" id="usrFechaFin" name="fecha_fin" class="form-control form-control-sm" />
            </div>
            <div class="col-12 col-sm-6 col-md-2">
              <label for="usrFiltroRol" class="form-label small fw-semibold mb-1">
                <i class="bi bi-shield-check me-1"></i>Rol
              </label>
              <select id="usrFiltroRol" name="rol" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="admin">Administrador</option>
                <option value="vendedor">Vendedor</option>
              </select>
            </div>
            <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
              <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-funnel-fill me-1"></i>Filtrar
              </button>
              <button type="button" id="btnLimpiarFiltroUsuarios" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Limpiar
              </button>
              <button
                type="button"
                class="btn btn-success btn-sm ms-md-auto"
                data-bs-toggle="modal"
                data-bs-target="#modalCrearUsuario"
              >
                <i class="bi bi-person-plus-fill me-1"></i>Nuevo Usuario
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Tabla Principal de Usuarios -->
      <div class="card shadow-sm">
        <div class="card-header">
          <h3 class="card-title fw-semibold mb-0">Cuentas de Acceso a Sonia</h3>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table id="tablaUsuarios" class="table table-bordered table-hover w-100">
              <thead class="table-light">
                <tr>
                  <th style="width: 60px;">ID</th>
                  <th>Nombre Completo</th>
                  <th>Usuario</th>
                  <th style="width: 130px;">Rol</th>
                  <th class="text-center" style="width: 110px;">Estado</th>
                  <th style="width: 165px;">Último Acceso</th>
                  <th style="width: 115px;">Fecha Alta</th>
                  <th class="text-center" style="width: 125px;">Acciones</th>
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

