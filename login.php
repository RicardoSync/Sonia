<?php
/**
 * Archivo: login.php
 * Tipo: View Pública (Inicio de Sesión y Registro Multi-Tenant — Layout Dividido 30% / 70%)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Pantalla de acceso y registro de Sonia dividida en dos paneles:
 * - Izquierda (30%): Formulario minimalista de inicio de sesión y creación de cuenta
 *   con token CSRF, marca de tiempo `login_form_ts` y campos señuelo Honeypot.
 * - Derecha (70%): Imagen de fondo corporativa con una breve descripción del sistema.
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

      html,
      body.sonia-login-body {
        margin: 0;
        padding: 0;
        min-height: 100vh;
        background-color: var(--bs-body-bg);
      }

      /* Layout dividido: 30% formulario izquierda / 70% fondo + descripción derecha */
      .sonia-split-layout {
        display: flex;
        min-height: 100vh;
        width: 100%;
      }

      .sonia-auth-panel {
        flex: 0 0 30%;
        width: 30%;
        min-width: 340px;
        background-color: var(--bs-body-bg);
        border-right: 1px solid var(--bs-border-color);
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 2.5rem 2.25rem;
        position: relative;
        z-index: 2;
      }

      .sonia-auth-inner {
        width: 100%;
        max-width: 340px;
        margin: 0 auto;
      }

      .sonia-login-logo {
        height: 44px;
        width: auto;
      }

      .sonia-auth-panel .form-label {
        font-size: 0.875rem;
        font-weight: 600;
        margin-bottom: 0.35rem;
      }

      .sonia-auth-panel .form-control {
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

      /* Panel derecho 70% con imagen de fondo y descripción del sistema */
      .sonia-hero-panel {
        flex: 1 1 70%;
        width: 70%;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 3.5rem 4.5rem;
        color: #ffffff;
        background-color: #0f172a;
        background-image:
          linear-gradient(135deg, rgba(15, 23, 42, 0.84) 0%, rgba(30, 58, 138, 0.72) 55%, rgba(15, 23, 42, 0.88) 100%),
          url('<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/login-hero-bg.jpg');
        background-size: cover;
        background-position: center;
        overflow: hidden;
      }

      .sonia-hero-content {
        position: relative;
        z-index: 2;
        max-width: 640px;
      }

      .sonia-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(8px);
        color: #e0ecff;
        font-size: 0.78rem;
        font-weight: 600;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        padding: 0.4rem 0.9rem;
        border-radius: 999px;
        margin-bottom: 1.5rem;
      }

      .sonia-hero-title {
        font-size: clamp(2rem, 3vw, 2.85rem);
        font-weight: 700;
        line-height: 1.18;
        letter-spacing: -0.02em;
        margin-bottom: 1.1rem;
        color: #ffffff;
      }

      .sonia-hero-desc {
        font-size: 1.08rem;
        line-height: 1.65;
        color: rgba(226, 232, 240, 0.92);
        margin-bottom: 2.25rem;
      }

      .sonia-hero-features {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
      }

      .sonia-hero-feature {
        background: rgba(15, 23, 42, 0.42);
        border: 1px solid rgba(255, 255, 255, 0.14);
        backdrop-filter: blur(10px);
        border-radius: 12px;
        padding: 1rem 1.05rem;
      }

      .sonia-hero-feature i {
        font-size: 1.25rem;
        color: #60a5fa;
        margin-bottom: 0.5rem;
        display: inline-block;
      }

      .sonia-hero-feature h3 {
        font-size: 0.92rem;
        font-weight: 700;
        margin: 0 0 0.25rem;
        color: #ffffff;
      }

      .sonia-hero-feature p {
        font-size: 0.8rem;
        line-height: 1.45;
        margin: 0;
        color: rgba(203, 213, 225, 0.88);
      }

      @media (max-width: 991.98px) {
        .sonia-split-layout {
          flex-direction: column;
        }
        .sonia-auth-panel {
          flex: none;
          width: 100%;
          min-width: 0;
          border-right: 0;
          padding: 2.25rem 1.5rem;
        }
        .sonia-hero-panel {
          flex: none;
          width: 100%;
          padding: 2.5rem 1.5rem;
        }
        .sonia-hero-features {
          grid-template-columns: 1fr;
        }
      }
    </style>
  </head>
  <body
    class="sonia-login-body"
    data-base-url="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>"
  >
    <div class="sonia-split-layout">
      <!-- Panel Izquierdo (30%): Formulario de Acceso y Registro -->
      <aside class="sonia-auth-panel">
        <div class="sonia-auth-inner">
          <div class="mb-4">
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

          <p class="text-center text-secondary small mt-4 mb-0">
            Sonia &middot; Software Escobedo
          </p>
        </div>
      </aside>

      <!-- Panel Derecho (70%): Imagen de Fondo y Descripción del Sistema -->
      <section class="sonia-hero-panel" aria-label="Información sobre Sonia">
        <div class="sonia-hero-content">
          <div class="sonia-hero-badge">
            <i class="bi bi-stars"></i>
            <span>Software Escobedo &middot; Plataforma de Cotización</span>
          </div>

          <h2 class="sonia-hero-title">
            Gestiona presupuestos, clientes y pagos en un solo lugar.
          </h2>

          <p class="sonia-hero-desc">
            <strong>Sonia</strong> te permite crear cotizaciones profesionales en PDF con la identidad de tu empresa,
            dar seguimiento a cada cliente y llevar el control exacto de abonos y saldos pendientes desde tu propio espacio privado.
          </p>

          <div class="sonia-hero-features">
            <div class="sonia-hero-feature">
              <i class="bi bi-file-earmark-pdf-fill"></i>
              <h3>Presupuestos PDF</h3>
              <p>Genera y descarga cotizaciones con tu logotipo y folios automáticos.</p>
            </div>
            <div class="sonia-hero-feature">
              <i class="bi bi-cash-coin"></i>
              <h3>Control de Abonos</h3>
              <p>Registra pagos semanales, quincenales o mensuales con recibo PDF.</p>
            </div>
            <div class="sonia-hero-feature">
              <i class="bi bi-shield-lock-fill"></i>
              <h3>Espacio Privado</h3>
              <p>Base de datos exclusiva por cuenta protegida con acceso cifrado.</p>
            </div>
          </div>
        </div>
      </section>
    </div>

    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"
      crossorigin="anonymous"
    ></script>
    <script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/modulos/auth/login.js"></script>
  </body>
</html>
