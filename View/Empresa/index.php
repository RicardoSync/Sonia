<?php
/**
 * Archivo: View/Empresa/index.php
 * Tipo: View (Configuración Fiscal y Logotipo de la Empresa)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 */

$paginaTitulo = 'Empresa y logotipo';
$moduloActivo = 'empresa';
$scriptModulo = 'assets/js/modulos/empresa/empresa.js';

require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/navbar.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<main class="app-main">
  <div class="app-content-header sonia-page-header">
    <div class="container-fluid px-3 px-md-4">
      <h1 class="sonia-page-title">Empresa y logotipo</h1>
      <p class="sonia-page-subtitle">Estos datos y tu logotipo aparecen en el encabezado de cada presupuesto y recibo en PDF.</p>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid px-3 px-md-4">
      <form id="formEmpresa" enctype="multipart/form-data" autocomplete="off">
        <div class="row g-3">
          <div class="col-lg-8">
            <div class="card">
              <div class="card-header">
                <h2 class="card-title mb-0">Datos fiscales y comerciales</h2>
              </div>
              <div class="card-body">
                <div class="row g-3 mb-3">
                  <div class="col-md-8">
                    <label for="empNombre" class="form-label small fw-semibold">Nombre o razón social <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="empNombre" name="nombre" maxlength="150" required />
                  </div>
                  <div class="col-md-4">
                    <label for="empRfc" class="form-label small fw-semibold">RFC <span class="text-danger">*</span></label>
                    <input type="text" class="form-control text-uppercase" id="empRfc" name="rfc" maxlength="20" required />
                  </div>
                </div>

                <div class="row g-3 mb-3">
                  <div class="col-md-6">
                    <label for="empTelefono" class="form-label small fw-semibold">Teléfono de contacto <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="empTelefono" name="telefono" maxlength="20" required />
                  </div>
                  <div class="col-md-6">
                    <label for="empCorreo" class="form-label small fw-semibold">Correo electrónico <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="empCorreo" name="correo" maxlength="100" required />
                  </div>
                </div>

                <div class="mb-0">
                  <label for="empDireccion" class="form-label small fw-semibold">Domicilio fiscal / dirección <span class="text-danger">*</span></label>
                  <textarea class="form-control" id="empDireccion" name="direccion" rows="3" required></textarea>
                </div>
              </div>
              <div class="card-footer text-end">
                <button type="submit" class="btn btn-primary btn-sm px-3" id="btnGuardarEmpresa">
                  <i class="bi bi-check-lg me-1"></i>Guardar cambios
                </button>
              </div>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="card">
              <div class="card-header">
                <h2 class="card-title mb-0">Logotipo para PDF</h2>
              </div>
              <div class="card-body text-center">
                <div class="p-3 mb-3 rounded d-flex align-items-center justify-content-center" style="min-height: 150px; background: var(--sonia-surface-alt); border: 1px dashed var(--sonia-line);">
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
                <small class="text-secondary d-block text-start">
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
