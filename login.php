<?php
/**
 * Archivo: login.php
 * Tipo: View Pública (Inicio de Sesión y Registro Multi-Tenant — Layout 30% / 70%)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Pantalla de acceso y registro de Sonia dividida en dos columnas:
 * - Izquierda (30%): Formulario enfocado de inicio de sesión y creación de cuenta
 *   con token CSRF, marca de tiempo `login_form_ts` y campos señuelo Honeypot.
 * - Derecha (70%): Imagen de fondo corporativa con descripción clara del sistema.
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
$eliminada = isset($_GET['eliminada']) && $_GET['eliminada'] === '1';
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
    <title>Sonia | Iniciar sesión</title>

    <script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/modulos/layout/theme-init.js"></script>

<?php require __DIR__ . '/View/Layouts/brand_head.php'; ?>
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
      crossorigin="anonymous"
    />
    <link
      rel="stylesheet"
      href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/dist/css/adminlte.min.css"
    />
    <link
      rel="stylesheet"
      href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/css/sonia-theme.css"
    />

    <style>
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
        background-color: var(--sonia-surface);
      }

      .sonia-split-layout {
        display: flex;
        min-height: 100vh;
        width: 100%;
      }

      /* Panel Izquierdo: 30% */
      .sonia-auth-panel {
        flex: 0 0 30%;
        width: 30%;
        min-width: 350px;
        background-color: var(--sonia-surface);
        border-right: 1px solid var(--sonia-line);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 2.25rem 2.25rem 1.75rem;
      }

      .sonia-auth-brand {
        display: flex;
        align-items: center;
        gap: 0.65rem;
      }

      .sonia-auth-brand img {
        height: 34px;
        width: auto;
      }

      .sonia-auth-inner {
        width: 100%;
        max-width: 340px;
        margin: 2rem auto;
      }

      .sonia-auth-heading {
        font-size: 1.55rem;
        font-weight: 700;
        letter-spacing: -0.025em;
        color: var(--sonia-ink);
        margin: 0 0 0.35rem;
      }

      .sonia-auth-sub {
        font-size: 0.9rem;
        color: var(--sonia-ink-muted);
        margin: 0 0 1.65rem;
      }

      .sonia-auth-panel .form-label {
        font-size: 0.84rem;
        font-weight: 600;
        margin-bottom: 0.35rem;
      }

      .sonia-auth-panel .form-control {
        padding: 0.65rem 0.85rem;
        font-size: 0.92rem;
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
        color: var(--sonia-ink-muted);
        padding: 0.25rem 0.45rem;
        line-height: 1;
        border-radius: 6px;
      }

      .sonia-pass-toggle:hover {
        color: var(--sonia-ink);
      }

      .sonia-login-btn {
        padding: 0.68rem 1rem;
        font-size: 0.93rem;
      }

      .sonia-auth-foot {
        font-size: 0.8rem;
        color: var(--sonia-ink-muted);
      }

      /* Panel Derecho: 70% con imagen de fondo y descripción editorial */
      .sonia-hero-panel {
        flex: 1 1 70%;
        width: 70%;
        position: relative;
        display: flex;
        align-items: flex-end;
        padding: 4rem 4.75rem;
        color: #ffffff;
        background-color: #0f2d52;
        background-image:
          linear-gradient(155deg, rgba(15, 45, 82, 0.6) 0%, rgba(15, 45, 82, 0.7) 48%, rgba(8, 22, 42, 0.94) 100%),
          url('<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/login-hero-bg.jpg');
        background-size: cover;
        background-position: center;
      }

      .sonia-hero-content {
        max-width: 660px;
      }

      .sonia-hero-title {
        font-size: clamp(2.1rem, 3.2vw, 3.1rem);
        font-weight: 800;
        line-height: 1.12;
        letter-spacing: -0.03em;
        margin: 0 0 1.25rem;
        color: #ffffff;
      }

      .sonia-hero-desc {
        font-size: 1.06rem;
        line-height: 1.65;
        color: rgba(232, 238, 246, 0.88);
        margin: 0 0 2.5rem;
        max-width: 56ch;
      }

      .sonia-hero-pillars {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1.75rem;
        padding-top: 1.75rem;
        border-top: 1px solid rgba(255, 255, 255, 0.18);
      }

      .sonia-pillar {
        border-left: 2px solid #3cc28c;
        padding-left: 0.95rem;
      }

      .sonia-pillar h3 {
        font-size: 0.92rem;
        font-weight: 700;
        color: #ffffff;
        margin: 0 0 0.3rem;
      }

      .sonia-pillar p {
        font-size: 0.83rem;
        line-height: 1.5;
        color: rgba(214, 225, 239, 0.82);
        margin: 0;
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
          padding: 2rem 1.5rem;
        }
        .sonia-hero-panel {
          flex: none;
          width: 100%;
          padding: 2.75rem 1.5rem;
        }
        .sonia-hero-pillars {
          grid-template-columns: 1fr;
          gap: 1.15rem;
        }
      }
    </style>
  </head>
  <body
    class="sonia-login-body"
    data-base-url="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>"
  >
    <div class="sonia-split-layout">
      <!-- Panel Izquierdo (30%): Acceso y creación de cuenta -->
      <aside class="sonia-auth-panel">
        <a class="sonia-auth-brand text-decoration-none" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/inicio.php" title="Volver a la página de inicio">
          <img
            class="sonia-logo-on-light"
            src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/brand/sonia-logo.svg"
            alt="Sonia"
          />
          <img
            class="sonia-logo-on-dark"
            src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/brand/sonia-logo-reverse.svg"
            alt="Sonia"
          />
        </a>

        <div class="sonia-auth-inner">
          <h1 class="sonia-auth-heading" id="tituloAuth">
            <?= $abrirRegistro ? 'Crear cuenta nueva' : 'Iniciar sesión' ?>
          </h1>
          <p class="sonia-auth-sub" id="subtituloAuth">
            <?= $abrirRegistro ? 'Registra tu correo para abrir tu espacio privado.' : 'Accede con tu correo electrónico y contraseña.' ?>
          </p>

          <!-- Panel 1: Iniciar Sesión -->
          <div id="panelLogin" class="<?= $abrirRegistro ? 'd-none' : '' ?>">
            <div
              id="alertaLogin"
              class="alert <?= ($verificado || $eliminada) ? 'alert-success' : 'alert-danger d-none' ?> py-2 px-3 small"
              role="alert"
            >
              <?php if ($verificado): ?>
                Cuenta validada correctamente. Inicia sesión con tu correo y contraseña.
              <?php elseif ($eliminada): ?>
                Tu cuenta y tu base de datos fueron eliminadas permanentemente.
              <?php endif; ?>
            </div>

            <form id="formLoginSonia" method="post" autocomplete="off" novalidate>
              <input
                type="hidden"
                name="csrf_token"
                id="loginCsrfToken"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
              />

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
                    placeholder="Tu contraseña"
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
                  Iniciar sesión
                </button>
              </div>
            </form>

            <div class="pt-3 mt-3 border-top">
              <p class="text-secondary small mb-2">¿Aún no tienes espacio en Sonia?</p>
              <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm flex-fill" id="btnMostrarRegistro">
                  Crear cuenta
                </button>
                <button
                  type="button"
                  class="btn btn-success btn-sm flex-fill"
                  id="btnEntrarDemo"
                  data-csrf="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                  title="Explora Sonia con datos de ejemplo, sin crear cuenta"
                >
                  <i class="bi bi-play-circle me-1"></i>Demo
                </button>
              </div>
              <p class="form-text mb-0 mt-2">El demo usa datos de ejemplo y se reinicia cada hora.</p>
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
                <div class="form-text">Usa al menos 8 caracteres.</div>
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
                <button type="submit" class="btn btn-primary sonia-login-btn" id="btnCrearCuenta">
                  Crear cuenta
                </button>
              </div>
            </form>

            <p class="text-secondary small mb-3">
              Te enviaremos un enlace de validación válido durante 5 minutos.
            </p>

            <div class="pt-3 border-top">
              <button type="button" class="btn btn-outline-secondary btn-sm w-100" id="btnVolverLogin">
                Volver a iniciar sesión
              </button>
            </div>
          </div>
        </div>

        <div class="sonia-auth-foot">
          Software Escobedo
        </div>
      </aside>

      <!-- Panel Derecho (70%): Imagen de fondo y descripción del sistema -->
      <section class="sonia-hero-panel" aria-label="Descripción de Sonia">
        <div class="sonia-hero-content">
          <img
            src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/brand/sonia-logo-reverse.svg"
            alt=""
            aria-hidden="true"
            style="height: 44px; width: auto; margin-bottom: 1.75rem;"
          />
          <h2 class="sonia-hero-title">
            Presupuestos claros, clientes ordenados y cobros sin sorpresas.
          </h2>

          <p class="sonia-hero-desc">
            Sonia reúne en un solo espacio privado la emisión de cotizaciones en PDF con el logotipo de tu empresa, el historial de cada cliente y el registro exacto de pagos y saldos pendientes.
          </p>

          <div class="sonia-hero-pillars">
            <div class="sonia-pillar">
              <h3>Cotizaciones en PDF</h3>
              <p>Folios consecutivos, impuestos calculados y descarga inmediata lista para enviar.</p>
            </div>
            <div class="sonia-pillar">
              <h3>Seguimiento de pagos</h3>
              <p>Abonos semanales, quincenales o mensuales con saldo restante y recibo PDF.</p>
            </div>
            <div class="sonia-pillar">
              <h3>Entorno exclusivo</h3>
              <p>Cada cuenta cuenta con su propia base de datos aislada y acceso protegido.</p>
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
