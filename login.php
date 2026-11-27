<?php
/**
 * Archivo: login.php
 * Tipo: View Pública (Inicio de Sesión Minimalista Protegido contra Bots y Fuerza Bruta)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Pantalla de acceso minimalista y sencilla para Sonia.
 * Si el usuario ya cuenta con sesión activa lo redirige al Tablero General.
 * Conserva token CSRF, marca de tiempo `login_form_ts` y campos señuelo Honeypot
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

      body.sonia-login-body {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
        background-color: var(--bs-tertiary-bg);
      }

      .sonia-login-wrap {
        width: 100%;
        max-width: 370px;
      }

      .sonia-login-card {
        background-color: var(--bs-body-bg);
        border: 1px solid var(--bs-border-color);
        border-radius: 14px;
        padding: 2rem 1.85rem 1.75rem;
        box-shadow: 0 8px 28px rgba(15, 23, 42, 0.06);
      }

      .sonia-login-logo {
        height: 44px;
        width: auto;
      }

      .sonia-login-card .form-label {
        font-size: 0.875rem;
        font-weight: 600;
        margin-bottom: 0.35rem;
      }

      .sonia-login-card .form-control {
        padding: 0.625rem 0.85rem;
        border-radius: 8px;
      }

      .sonia-pass-wrap {
        position: relative;
      }

      .sonia-pass-wrap .form-control {
        padding-right: 2.6rem;
      }

      .sonia-pass-toggle {
        position: absolute;
        top: 50%;
        right: 0.45rem;
        transform: translateY(-50%);
        border: 0;
        background: transparent;
        color: var(--bs-secondary-color);
        padding: 0.25rem 0.45rem;
        line-height: 1;
        border-radius: 6px;
      }

      .sonia-pass-toggle:hover {
        color: var(--bs-body-color);
      }

      .sonia-login-btn {
        padding: 0.65rem 1rem;
        border-radius: 8px;
        font-weight: 600;
      }
    </style>
  </head>
  <body
    class="sonia-login-body"
    data-base-url="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>"
  >
    <main class="sonia-login-wrap">
      <div class="sonia-login-card">
        <div class="text-center mb-4">
          <img
            src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/sonia-emblem.png"
            alt="Sonia"
            class="sonia-login-logo mb-2"
          />
          <h1 class="h4 fw-bold mb-1">Sonia</h1>
          <p class="text-secondary small mb-0">Ingresa tus credenciales para continuar</p>
        </div>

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

          <div class="mb-3">
            <label for="loginUsuario" class="form-label">Usuario</label>
            <input
              id="loginUsuario"
              name="usuario"
              type="text"
              class="form-control"
              placeholder="Tu usuario"
              maxlength="60"
              autocomplete="username"
              required
              autofocus
            />
          </div>

          <div class="mb-4">
            <label for="loginPassword" class="form-label">Contraseña</label>
            <div class="sonia-pass-wrap">
              <input
                id="loginPassword"
                name="password"
                type="password"
                class="form-control"
                placeholder="••••••••"
                autocomplete="current-password"
                required
              />
              <button
                type="button"
                class="sonia-pass-toggle"
                id="btnTogglePassword"
                aria-label="Mostrar u ocultar contraseña"
                title="Mostrar u ocultar contraseña"
              >
                <i class="bi bi-eye" id="iconoTogglePassword"></i>
              </button>
            </div>
          </div>

          <div class="d-grid">
            <button type="submit" class="btn btn-primary sonia-login-btn" id="btnIngresarLogin">
              <i class="bi bi-box-arrow-in-right me-1"></i>Iniciar Sesión
            </button>
          </div>
        </form>
      </div>

      <p class="text-center text-secondary small mt-3 mb-0">
        Sonia &middot; Software Escobedo
      </p>
    </main>

    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"
      crossorigin="anonymous"
    ></script>
    <script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/modulos/auth/login.js"></script>
  </body>
</html>
