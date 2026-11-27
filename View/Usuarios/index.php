<?php
/**
 * Archivo: View/Usuarios/index.php
 * Tipo: View (Vista Principal del Módulo de Usuario Único)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Interfaz de gestión para la cuenta única de acceso a Sonia construida con AdminLTE 4 (`/dist`).
 * Permite visualizar la cuenta vinculada al correo electrónico de inicio de sesión y cambiar
 * exclusivamente su contraseña (mínimo 8 caracteres). Solo permite 1 usuario por empresa.
 */

$paginaTitulo = 'Mi Cuenta de Acceso';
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
            <i class="bi bi-person-badge-fill me-2 text-primary"></i>Cuenta de Usuario
          </h3>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end mb-0">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php">Sonia</a></li>
            <li class="breadcrumb-item active" aria-current="page">Usuario</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

      <div class="alert alert-info d-flex align-items-center shadow-sm mb-3" role="alert">
        <i class="bi bi-shield-lock-fill fs-5 me-2"></i>
        <div class="small">
          <strong>Cuenta única por empresa:</strong> tu acceso está vinculado de forma exclusiva al correo con el que iniciaste sesión. En este módulo únicamente puedes actualizar tu contraseña.
        </div>
      </div>

      <!-- Filtro por Rango de Fechas -->
      <div class="card card-outline card-primary mb-3 shadow-sm">
        <div class="card-body py-3">
          <form id="formFiltroUsuarios" class="row g-2 align-items-end">
            <div class="col-12 col-sm-6 col-md-3">
              <label for="usrFechaInicio" class="form-label small fw-semibold mb-1">
                <i class="bi bi-calendar-event me-1"></i>Alta desde
              </label>
              <input type="date" id="usrFechaInicio" name="fecha_inicio" class="form-control form-control-sm" />
            </div>
            <div class="col-12 col-sm-6 col-md-3">
              <label for="usrFechaFin" class="form-label small fw-semibold mb-1">
                <i class="bi bi-calendar-check me-1"></i>Alta hasta
              </label>
              <input type="date" id="usrFechaFin" name="fecha_fin" class="form-control form-control-sm" />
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
                id="btnNuevoUsuario"
                class="btn btn-success btn-sm ms-md-auto d-none"
                data-bs-toggle="modal"
                data-bs-target="#modalCrearUsuario"
              >
                <i class="bi bi-person-plus-fill me-1"></i>Crear Usuario Único
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Tabla Principal de Usuario Único -->
      <div class="card shadow-sm">
        <div class="card-header">
          <h3 class="card-title fw-semibold mb-0">Cuenta de Acceso a Sonia</h3>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table id="tablaUsuarios" class="table table-bordered table-hover w-100">
              <thead class="table-light">
                <tr>
                  <th style="width: 60px;">ID</th>
                  <th>Correo de Acceso</th>
                  <th class="text-center" style="width: 110px;">Estado</th>
                  <th style="width: 170px;">Último Acceso</th>
                  <th style="width: 120px;">Fecha Alta</th>
                  <th class="text-center" style="width: 180px;">Acciones</th>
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
