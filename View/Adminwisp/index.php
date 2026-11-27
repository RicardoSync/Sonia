<?php
/**
 * Archivo: View/Adminwisp/index.php
 * Tipo: View (Configuración de API AdminWisp — Registro Único ID 1)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Permite crear (una sola vez, limitado a ID 1), visualizar, editar y probar
 * las credenciales de conexión hacia la API de AdminWisp (Endpoint, token,
 * subdominio e ID de usuario administrador).
 */

$paginaTitulo = 'API AdminWisp';
$moduloActivo = 'adminwisp';
$scriptModulo = 'assets/js/modulos/adminwisp/adminwisp.js';

require_once __DIR__ . '/../Layouts/header.php';
require_once __DIR__ . '/../Layouts/navbar.php';
require_once __DIR__ . '/../Layouts/sidebar.php';
?>

<main class="app-main">
  <div class="app-content-header sonia-page-header">
    <div class="container-fluid px-3 px-md-4">
      <div class="row align-items-end g-2">
        <div class="col-md-8">
          <h1 class="sonia-page-title">API AdminWisp</h1>
          <p class="sonia-page-subtitle">Configura las credenciales únicas (ID 1) para conectar Sonia con tu servidor de AdminWisp.</p>
        </div>
        <div class="col-md-4 text-md-end">
          <button type="button" class="btn btn-outline-primary btn-sm px-3 d-none" id="btnProbarAdminwisp">
            <i class="bi bi-plug me-1"></i>Probar conexión
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid px-3 px-md-4">
      <div class="row g-3">

        <!-- Formulario Crear / Editar (ID 1) -->
        <div class="col-lg-7">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h2 class="card-title mb-0" id="tituloFormAdminwisp">Configurar credenciales (ID 1)</h2>
              <span class="badge text-bg-secondary" id="badgeEstadoApi">Sin configurar</span>
            </div>
            <form id="formAdminwispApi" autocomplete="off">
              <div class="card-body">
                <div class="mb-3">
                  <label for="awEndpoint" class="form-label small fw-semibold">
                    Endpoint base <span class="text-danger">*</span>
                  </label>
                  <input
                    type="url"
                    class="form-control"
                    id="awEndpoint"
                    name="endpoint"
                    placeholder="https://miwispro.net"
                    maxlength="255"
                    required
                  />
                  <div class="form-text">URL base sin barra final. Sonia consultará <code>{endpoint}/api/...</code></div>
                </div>

                <div class="mb-3">
                  <label for="awToken" class="form-label small fw-semibold">
                    Token de seguridad <span class="text-danger" id="reqTokenAst">*</span>
                  </label>
                  <div class="input-group">
                    <input
                      type="password"
                      class="form-control"
                      id="awToken"
                      name="token"
                      placeholder="Token de app móvil / API de AdminWisp"
                      maxlength="255"
                      autocomplete="new-password"
                    />
                    <button type="button" class="btn btn-outline-secondary" id="btnVerTokenAw" title="Mostrar u ocultar token">
                      <i class="bi bi-eye" id="icoVerTokenAw"></i>
                    </button>
                  </div>
                  <div class="form-text d-none" id="ayudaTokenEditar">Déjalo vacío para conservar el token actual.</div>
                </div>

                <div class="row g-3">
                  <div class="col-md-7">
                    <label for="awSubdominio" class="form-label small fw-semibold">
                      Subdominio <span class="text-danger">*</span>
                    </label>
                    <input
                      type="text"
                      class="form-control text-lowercase"
                      id="awSubdominio"
                      name="subdominio"
                      placeholder="ej. miempresa"
                      maxlength="100"
                      required
                    />
                  </div>
                  <div class="col-md-5">
                    <label for="awIdAdmin" class="form-label small fw-semibold">
                      ID de usuario (administrador) <span class="text-danger">*</span>
                    </label>
                    <input
                      type="number"
                      min="1"
                      step="1"
                      class="form-control"
                      id="awIdAdmin"
                      name="id_usuario_admin"
                      placeholder="ej. 1"
                      required
                    />
                  </div>
                </div>
              </div>
              <div class="card-footer d-flex justify-content-between align-items-center">
                <span class="small text-secondary" id="lblActualizadoAw">Registro único limitado a ID 1</span>
                <button type="submit" class="btn btn-primary btn-sm px-3" id="btnGuardarAdminwisp">
                  <i class="bi bi-check-lg me-1"></i>Guardar credenciales
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Vista de solo lectura de la configuración activa -->
        <div class="col-lg-5">
          <div class="card h-100">
            <div class="card-header">
              <h2 class="card-title mb-0">Resumen de conexión activa</h2>
            </div>
            <div class="card-body">
              <div id="vistaVaciaAdminwisp" class="text-secondary small">
                Todavía no hay credenciales guardadas. Completa el formulario para habilitar la búsqueda e importación de clientes desde AdminWisp.
              </div>

              <dl class="row mb-0 small d-none" id="vistaResumenAdminwisp">
                <dt class="col-5 text-secondary mb-2">ID registro</dt>
                <dd class="col-7 fw-semibold mb-2">1 (único)</dd>

                <dt class="col-5 text-secondary mb-2">Endpoint</dt>
                <dd class="col-7 fw-semibold text-break mb-2" id="verAwEndpoint">—</dd>

                <dt class="col-5 text-secondary mb-2">Ruta API clientes</dt>
                <dd class="col-7 mb-2"><code id="verAwRutaClientes" class="text-break">—</code></dd>

                <dt class="col-5 text-secondary mb-2">Subdominio</dt>
                <dd class="col-7 fw-semibold mb-2" id="verAwSubdominio">—</dd>

                <dt class="col-5 text-secondary mb-2">ID administrador</dt>
                <dd class="col-7 fw-semibold mb-2" id="verAwIdAdmin">—</dd>

                <dt class="col-5 text-secondary mb-2">Token guardado</dt>
                <dd class="col-7 mb-2"><code id="verAwTokenMask">—</code></dd>

                <dt class="col-5 text-secondary mb-0">Última actualización</dt>
                <dd class="col-7 text-secondary mb-0" id="verAwUpdated">—</dd>
              </dl>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>

