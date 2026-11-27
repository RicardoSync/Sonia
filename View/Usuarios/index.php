<?php
/**
 * Archivo: View/Usuarios/index.php
 * Tipo: View (Cuenta Única de Acceso y Eliminación Segura de Cuenta)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 */

$paginaTitulo = 'Cuenta de acceso';
$moduloActivo = 'usuarios';
$scriptModulo = 'assets/js/modulos/usuarios/usuarios.js';

require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/navbar.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<main class="app-main">
  <div class="app-content-header sonia-page-header">
    <div class="container-fluid px-3 px-md-4">
      <div class="row align-items-end g-2">
        <div class="col-md-8">
          <h1 class="sonia-page-title">Cuenta de acceso</h1>
          <p class="sonia-page-subtitle">Tu espacio está vinculado a una sola cuenta por correo. Aquí puedes cambiar tu contraseña o dar de baja la cuenta.</p>
        </div>
        <div class="col-md-4 text-md-end">
          <button
            type="button"
            id="btnNuevoUsuario"
            class="btn btn-primary btn-sm px-3 d-none"
            data-bs-toggle="modal"
            data-bs-target="#modalCrearUsuario"
          >
            <i class="bi bi-person-plus me-1"></i>Crear usuario único
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid px-3 px-md-4">

      <!-- Filtro por fecha de alta -->
      <div class="sonia-toolbar">
        <form id="formFiltroUsuarios" class="row g-2 align-items-end">
          <div class="col-12 col-sm-6 col-md-3">
            <label for="usrFechaInicio" class="form-label small fw-semibold mb-1">Alta desde</label>
            <input type="date" id="usrFechaInicio" name="fecha_inicio" class="form-control form-control-sm" />
          </div>
          <div class="col-12 col-sm-6 col-md-3">
            <label for="usrFechaFin" class="form-label small fw-semibold mb-1">Alta hasta</label>
            <input type="date" id="usrFechaFin" name="fecha_fin" class="form-control form-control-sm" />
          </div>
          <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3">
              <i class="bi bi-funnel me-1"></i>Filtrar
            </button>
            <button type="button" id="btnLimpiarFiltroUsuarios" class="btn btn-outline-secondary btn-sm">
              Limpiar
            </button>
          </div>
        </form>
      </div>

      <!-- Tabla de cuenta única -->
      <div class="card mb-4">
        <div class="card-header">
          <h2 class="card-title mb-0">Usuario registrado</h2>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table id="tablaUsuarios" class="table table-bordered table-hover w-100">
              <thead>
                <tr>
                  <th style="width: 60px;">ID</th>
                  <th>Correo de acceso</th>
                  <th class="text-center" style="width: 110px;">Estado</th>
                  <th style="width: 170px;">Último acceso</th>
                  <th style="width: 120px;">Fecha alta</th>
                  <th class="text-center" style="width: 190px;">Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Zona de peligro: Eliminar cuenta y base de datos -->
      <div class="sonia-danger-zone">
        <div class="row align-items-center g-3">
          <div class="col-md-8">
            <h2 class="h6 fw-bold text-danger mb-1">Eliminar cuenta permanentemente</h2>
            <p class="small text-secondary mb-0">
              Borra tu base de datos completa (clientes, presupuestos, productos y pagos) y desvincula tu correo de Sonia.
              Para confirmar deberás ingresar tu contraseña y abrir el enlace que enviaremos a tu correo (válido por 5 minutos).
            </p>
          </div>
          <div class="col-md-4 text-md-end">
            <button
              type="button"
              class="btn btn-outline-danger btn-sm px-3"
              id="btnAbrirEliminarCuenta"
              data-bs-toggle="modal"
              data-bs-target="#modalEliminarCuenta"
            >
              <i class="bi bi-trash3 me-1"></i>Eliminar cuenta
            </button>
          </div>
        </div>
      </div>

    </div>
  </div>
</main>

<?php
require_once __DIR__ . '/modal_crear.php';
require_once __DIR__ . '/modal_editar.php';
require_once __DIR__ . '/modal_eliminar_cuenta.php';
require_once __DIR__ . '/../Layouts/footer.php';
?>
