<?php
/**
 * Archivo: View/Empresa/index.php
 * Tipo: View (Configuración Fiscal y Logotipo de la Empresa)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Permite editar la razón social, RFC, domicilio, teléfono, correo y cargar el
 * logotipo corporativo en `assets/img/` para el encabezado de los PDFs de presupuestos.
 */

$paginaTitulo = 'Empresa y Logotipo';
$moduloActivo = 'empresa';
$scriptModulo = 'assets/js/modulos/empresa/empresa.js';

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
            <i class="bi bi-building-gear me-2 text-primary"></i>Configuración de Empresa
          </h3>
          <small class="text-secondary">Estos datos e imagen aparecen en los PDFs de presupuestos emitidos en Sonia</small>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end mb-0">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php">Sonia</a></li>
            <li class="breadcrumb-item active" aria-current="page">Empresa</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <form id="formEmpresa" enctype="multipart/form-data" autocomplete="off">
        <div class="row g-4">
          <!-- Datos Fiscales y de Contacto -->
          <div class="col-lg-8">
            <div class="card card-outline card-primary shadow-sm">
              <div class="card-header">
                <h3 class="card-title fw-semibold mb-0">Datos Fiscales y Comerciales</h3>
              </div>
              <div class="card-body">
                <div class="row g-3 mb-3">
                  <div class="col-md-8">
                    <label for="empNombre" class="form-label fw-semibold">Nombre o Razón Social <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="empNombre" name="nombre" maxlength="150" required />
                  </div>
                  <div class="col-md-4">
                    <label for="empRfc" class="form-label fw-semibold">RFC <span class="text-danger">*</span></label>
                    <input type="text" class="form-control text-uppercase" id="empRfc" name="rfc" maxlength="20" required />
                  </div>
                </div>

                <div class="row g-3 mb-3">
                  <div class="col-md-6">
                    <label for="empTelefono" class="form-label fw-semibold">Teléfono de Contacto <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="empTelefono" name="telefono" maxlength="20" required />
                  </div>
                  <div class="col-md-6">
                    <label for="empCorreo" class="form-label fw-semibold">Correo Electrónico <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="empCorreo" name="correo" maxlength="100" required />
                  </div>
                </div>

                <div class="mb-0">
                  <label for="empDireccion" class="form-label fw-semibold">Domicilio Fiscal / Dirección <span class="text-danger">*</span></label>
                  <textarea class="form-control" id="empDireccion" name="direccion" rows="3" required></textarea>
                </div>
              </div>
              <div class="card-footer text-end">
                <button type="submit" class="btn btn-primary" id="btnGuardarEmpresa">
                  <i class="bi bi-save me-1"></i>Guardar Configuración
                </button>
              </div>
            </div>
          </div>

          <!-- Logotipo en assets/img/ -->
          <div class="col-lg-4">
            <div class="card card-outline card-info shadow-sm">
              <div class="card-header">
                <h3 class="card-title fw-semibold mb-0">Logotipo para PDF</h3>
              </div>
              <div class="card-body text-center">
                <div class="p-3 mb-3 border rounded bg-light d-flex align-items-center justify-content-center" style="min-height: 140px;">
                  <img
                    id="previewLogoEmpresa"
                    src="<?= htmlspecialchars($baseUrl . '/' . ltrim($empresaGlobal->getRutaLogotipo() ?: 'assets/img/logo.png', '/'), ENT_QUOTES, 'UTF-8') ?>"
                    alt="Logotipo Empresa"
                    class="img-fluid"
                    style="max-height: 110px;"
                  />
                </div>
                <div class="mb-2 text-start">
                  <label for="empLogotipo" class="form-label small fw-semibold">Subir nuevo logotipo (PNG, JPG, WEBP)</label>
                  <input type="file" class="form-control form-control-sm" id="empLogotipo" name="logotipo" accept="image/png,image/jpeg,image/webp" />
                </div>
                <small class="text-secondary d-block">
                  Ruta actual: <code id="lblRutaLogo"><?= htmlspecialchars($empresaGlobal->getRutaLogotipo() ?: 'assets/img/logo.png', ENT_QUOTES, 'UTF-8') ?></code>
                </small>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>

