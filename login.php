<?php
/**
 * Archivo: login.php
 * Tipo: View Pública (Inicio de Sesión y Registro Multi-Tenant Protegido contra Bots y Fuerza Bruta)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Pantalla de acceso minimalista para Sonia con soporte multiempresa / multicuenta:
 * - Inicio de sesión mediante correo electrónico y contraseña (resuelve la BD en `tenants.json`).
 * - Botón "Crear cuenta" para registrar un correo electrónico y contraseña (mínimo 8 caracteres)
 *   enviando un enlace de validación con expiración máxima de 5 minutos.
 * Conserva token CSRF, marca de tiempo `login_form_ts` y campos señuelo Honeypot.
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

$verificado = isset($_GET['verificado']) && $_GET['verificado'] === '1';
$correoPrefill = trim((string) ($_GET['correo'] ?? ''));
$abrirRegistro = isset($_GET['registro']) && $_GET['registro'] === '1';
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
        max-width: 390px;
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
          <p class="text-secondary small mb-0" id="subtituloAuth">
            <?= $abrirRegistro ? 'Crea tu cuenta y espacio privado' : 'Ingresa con tu correo y contraseña' ?>
          </p>
        </div>

        <!-- Panel 1: Iniciar Sesión -->
        <div id="panelLogin" class="<?= $abrirRegistro ? 'd-none' : '' ?>">
          <div
            id="alertaLogin"
            class="alert <?= $verificado ? 'alert-success' : 'alert-danger d-none' ?> py-2 px-3 small"
            role="alert"
          >
            <?= $verificado ? 'Cuenta validada correctamente. Ahora puedes iniciar sesión con tu correo y contraseña.' : '' ?>
          </div>

          <form id="formLoginSonia" method="post" autocomplete="off" novalidate>
            <input
              type="hidden"
              name="csrf_token"
              id="loginCsrfToken"
              value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            />

            <!-- Campos Trampa Honeypot -->
            <div class="sonia-hp-trap" aria-hidden="true">
              <label for="hpWebsiteUrl">Sitio web corporativo</label>
              <input type="text" id="hpWebsiteUrl" name="website_url" value="" tabindex="-1" autocomplete="off" />
              <label for="hpCorreoRespaldo">Correo secundario</label>
              <input type="email" id="hpCorreoRespaldo" name="correo_respaldo" value="" tabindex="-1" autocomplete="off" />
            </div>

            <div class="mb-3">
              <label for="loginUsuario" class="form-label">Correo electrónico</label>
              <input
                id="loginUsuario"
                name="usuario"
                type="email"
                class="form-control"
                placeholder="correo@empresa.com"
                maxlength="150"
                value="<?= htmlspecialchars($correoPrefill, ENT_QUOTES, 'UTF-8') ?>"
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

            <div class="d-grid mb-3">
              <button type="submit" class="btn btn-primary sonia-login-btn" id="btnIngresarLogin">
                <i class="bi bi-box-arrow-in-right me-1"></i>Iniciar Sesión
              </button>
            </div>
          </form>

          <hr class="my-3" />
          <div class="text-center">
            <p class="text-secondary small mb-2">¿Aún no tienes una cuenta?</p>
            <button type="button" class="btn btn-outline-primary btn-sm w-100 fw-semibold" id="btnMostrarRegistro">
              <i class="bi bi-person-plus me-1"></i>Crear cuenta
            </button>
          </div>
        </div>

        <!-- Panel 2: Crear Cuenta -->
        <div id="panelRegistro" class="<?= $abrirRegistro ? '' : 'd-none' ?>">
          <div id="alertaRegistro" class="alert alert-danger py-2 px-3 small d-none" role="alert"></div>

          <form id="formRegistroSonia" method="post" autocomplete="off" novalidate>
            <input
              type="hidden"
              name="csrf_token"
              id="regCsrfToken"
              value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            />

            <!-- Campos Trampa Honeypot -->
            <div class="sonia-hp-trap" aria-hidden="true">
              <label for="hpRegWebsite">Sitio web</label>
              <input type="text" id="hpRegWebsite" name="website_url" value="" tabindex="-1" autocomplete="off" />
              <label for="hpRegCorreo">Correo alterno</label>
              <input type="email" id="hpRegCorreo" name="correo_respaldo" value="" tabindex="-1" autocomplete="off" />
            </div>

            <div class="mb-3">
              <label for="regCorreo" class="form-label">Correo electrónico</label>
              <input
                id="regCorreo"
                name="correo"
                type="email"
                class="form-control"
                placeholder="correo@empresa.com"
                maxlength="150"
                autocomplete="email"
                required
              />
            </div>

            <div class="mb-3">
              <label for="regPassword" class="form-label">Contraseña</label>
              <div class="sonia-pass-wrap">
                <input
                  id="regPassword"
                  name="password"
                  type="password"
                  class="form-control"
                  placeholder="Mínimo 8 caracteres"
                  minlength="8"
                  autocomplete="new-password"
                  required
                />
                <button
                  type="button"
                  class="sonia-pass-toggle"
                  id="btnToggleRegPassword"
                  aria-label="Mostrar u ocultar contraseña"
                  title="Mostrar u ocultar contraseña"
                >
                  <i class="bi bi-eye" id="iconoToggleRegPassword"></i>
                </button>
              </div>
              <div class="form-text">Debe contener al menos 8 caracteres.</div>
            </div>

            <div class="mb-4">
              <label for="regPasswordConfirmar" class="form-label">Confirmar contraseña</label>
              <input
                id="regPasswordConfirmar"
                name="password_confirmar"
                type="password"
                class="form-control"
                placeholder="Repite tu contraseña"
                minlength="8"
                autocomplete="new-password"
                required
              />
            </div>

            <div class="d-grid mb-3">
              <button type="submit" class="btn btn-success sonia-login-btn" id="btnCrearCuenta">
                <i class="bi bi-envelope-check me-1"></i>Crear cuenta
              </button>
            </div>
          </form>

          <p class="text-secondary small text-center mb-3">
            <i class="bi bi-clock-history me-1"></i>Te enviaremos un enlace de validación válido por 5 minutos.
          </p>

          <hr class="my-3" />
          <div class="text-center">
            <button type="button" class="btn btn-outline-secondary btn-sm w-100 fw-semibold" id="btnVolverLogin">
              <i class="bi bi-arrow-left me-1"></i>Ya tengo cuenta · Iniciar Sesión
            </button>
          </div>
        </div>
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
