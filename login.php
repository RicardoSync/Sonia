<?php
/**
 * Archivo: login.php
 * Tipo: View Pública (Inicio de Sesión Protegido contra Bots y Fuerza Bruta)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Pantalla de acceso oficial a Sonia basada en AdminLTE 4 (`/dist/examples/login-v2.html`).
 * Si el usuario ya cuenta con sesión activa lo redirige al Tablero General.
 * Inicializa token CSRF, marca de tiempo `login_form_ts` y campos señuelo Honeypot
 * invisibles para humanos que neutralizan bots automatizados y ataques de fuerza bruta.
 */

require_once __DIR__ . '/Includes/config.php';
require_once __DIR__ . '/Includes/auth.php';

iniciarSesionSegura();

$baseUrl = obtenerBaseUrlProyecto();

if (estaAutenticado()) {
    header('Location: ' . $baseUrl . '/index.php');
    exit;
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$csrfToken = obtenerTokenCsrf();
$_SESSION['login_form_ts'] = microtime(true);
?>
<!doctype html>
<html lang="es">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />
    <meta name="supported-color-schemes" content="light dark" />
    <meta name="author" content="Software Escobedo" />
    <title>Sonia | Iniciar Sesión</title>

    <script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/modulos/layout/theme-init.js"></script>

    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css"
      crossorigin="anonymous"
    />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
      crossorigin="anonymous"
    />
    <link
      rel="stylesheet"
      href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/dist/css/adminlte.min.css"
    />

    <style>
      /* Contenedor Honeypot fuera del viewport visual pero presente en el DOM para atrapar bots */
      .sonia-hp-trap {
        position: absolute !important;
        left: -10000px !important;
        top: auto !important;
        width: 1px !important;
        height: 1px !important;
        overflow: hidden !important;
        opacity: 0 !important;
        pointer-events: none !important;
      }
      .login-logo-img {
        max-height: 62px;
        width: auto;
      }
    </style>
  </head>
  <body
    class="login-page bg-body-secondary"
    data-base-url="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>"
  >
    <main class="login-box">
      <div class="card card-outline card-primary shadow">
        <div class="card-header text-center py-3">
          <img
            src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/sonia-emblem.png"
            alt="Sonia"
            class="login-logo-img mb-2"
          />
          <h1 class="h3 mb-0 fw-bold">Sonia</h1>
          <small class="text-secondary">Gestión de Presupuestos</small>
        </div>

        <div class="card-body login-card-body">
          <p class="login-box-msg text-secondary mb-3">Inicia sesión para continuar</p>

          <div id="alertaLogin" class="alert alert-danger py-2 px-3 small d-none" role="alert"></div>

          <form id="formLoginSonia" method="post" autocomplete="off" novalidate>
            <input
              type="hidden"
              name="csrf_token"
              id="loginCsrfToken"
              value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            />

            <!-- Campos Trampa Honeypot (NO rellenar; ocultos para usuarios reales) -->
            <div class="sonia-hp-trap" aria-hidden="true">
              <label for="hpWebsiteUrl">Sitio web corporativo</label>
              <input
                type="text"
                id="hpWebsiteUrl"
                name="website_url"
                value=""
                tabindex="-1"
                autocomplete="off"
              />
              <label for="hpCorreoRespaldo">Correo secundario</label>
              <input
                type="email"
                id="hpCorreoRespaldo"
                name="correo_respaldo"
                value=""
                tabindex="-1"
                autocomplete="off"
              />
            </div>

            <div class="input-group mb-3">
              <div class="form-floating">
                <input
                  id="loginUsuario"
                  name="usuario"
                  type="text"
                  class="form-control"
                  placeholder="Usuario"
                  maxlength="60"
                  autocomplete="username"
                  required
                  autofocus
                />
                <label for="loginUsuario">Usuario</label>
              </div>
              <span class="input-group-text">
                <i class="bi bi-person-fill"></i>
              </span>
            </div>

            <div class="input-group mb-3">
              <div class="form-floating">
                <input
                  id="loginPassword"
                  name="password"
                  type="password"
                  class="form-control"
                  placeholder="Contraseña"
                  autocomplete="current-password"
                  required
                />
                <label for="loginPassword">Contraseña</label>
              </div>
              <button
                type="button"
                class="input-group-text btn btn-outline-secondary"
                id="btnTogglePassword"
                aria-label="Mostrar u ocultar contraseña"
                title="Mostrar u ocultar contraseña"
              >
                <i class="bi bi-eye" id="iconoTogglePassword"></i>
              </button>
            </div>

            <div class="d-grid mt-3">
              <button type="submit" class="btn btn-primary py-2 fw-semibold" id="btnIngresarLogin">
                <i class="bi bi-box-arrow-in-right me-1"></i>Iniciar Sesión
              </button>
            </div>
          </form>

          <hr class="my-3" />
          <div class="text-center small text-secondary">
            <i class="bi bi-shield-lock-fill text-primary me-1"></i>Acceso protegido<br />
            Desarrollado por <strong>Software Escobedo</strong>
          </div>
        </div>
      </div>
    </main>

    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"
      crossorigin="anonymous"
    ></script>
    <script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/dist/js/adminlte.min.js"></script>
    <script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/modulos/auth/login.js"></script>
  </body>
</html>

