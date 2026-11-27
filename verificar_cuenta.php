<?php
/**
 * Archivo: verificar_cuenta.php
 * Tipo: View Pública (Validación de Correo Electrónico y Aprovisionamiento de Tenant)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Recibe el token enviado por correo electrónico al crear una cuenta en Sonia,
 * verifica que no haya superado el límite de 5 minutos, crea automáticamente la
 * base de datos del nuevo tenant en MySQL y registra su mapeo en `Includes/tenants.json`.
 */

require_once __DIR__ . '/Includes/config.php';
require_once __DIR__ . '/Includes/auth.php';
require_once __DIR__ . '/Includes/TenantManager.php';

iniciarSesionSegura();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$baseUrl = obtenerBaseUrlProyecto();
$token = trim((string) ($_GET['token'] ?? ''));

$tm = new TenantManager();
$resultado = $tm->validarYProvisionarCuenta($token, $host, $user, $pass);

$ok = !empty($resultado['ok']);
$mensaje = (string) ($resultado['mensaje'] ?? '');
$correoValidado = (string) ($resultado['email'] ?? '');
$urlLogin = $baseUrl . '/login.php' . ($ok && $correoValidado !== ''
    ? '?verificado=1&correo=' . urlencode($correoValidado)
    : '');
?>
<!doctype html>
<html lang="es">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />
    <meta name="supported-color-schemes" content="light dark" />
    <meta name="author" content="Software Escobedo" />
    <title>Sonia | Validación de Cuenta</title>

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
      body.sonia-verify-body {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
        background-color: var(--bs-tertiary-bg);
      }

      .sonia-verify-wrap {
        width: 100%;
        max-width: 430px;
      }

      .sonia-verify-card {
        background-color: var(--bs-body-bg);
        border: 1px solid var(--bs-border-color);
        border-radius: 14px;
        padding: 2.2rem 2rem;
        box-shadow: 0 8px 28px rgba(15, 23, 42, 0.06);
      }

      .sonia-verify-icon {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
      }
    </style>
  </head>
  <body class="sonia-verify-body">
    <main class="sonia-verify-wrap">
      <div class="sonia-verify-card text-center">
        <img
          src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/sonia-emblem.png"
          alt="Sonia"
          style="height: 40px; width: auto;"
          class="mb-3"
        />

        <?php if ($ok): ?>
          <div class="mb-3">
            <span class="sonia-verify-icon bg-success-subtle text-success">
              <i class="bi bi-check-circle-fill"></i>
            </span>
          </div>
          <h1 class="h4 fw-bold mb-2">¡Cuenta validada!</h1>
          <p class="text-secondary small mb-3">
            <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
          </p>
          <div class="alert alert-light border small text-start mb-4">
            <div><strong>Correo de acceso:</strong> <?= htmlspecialchars($correoValidado, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="text-secondary mt-1">Tu base de datos privada fue creada y vinculada correctamente.</div>
          </div>
          <div class="d-grid">
            <a href="<?= htmlspecialchars($urlLogin, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary fw-semibold py-2">
              <i class="bi bi-box-arrow-in-right me-1"></i>Iniciar Sesión ahora
            </a>
          </div>
        <?php else: ?>
          <div class="mb-3">
            <span class="sonia-verify-icon bg-danger-subtle text-danger">
              <i class="bi bi-x-circle-fill"></i>
            </span>
          </div>
          <h1 class="h4 fw-bold mb-2">No se pudo validar tu cuenta</h1>
          <p class="text-secondary small mb-4">
            <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
          </p>
          <div class="d-grid gap-2">
            <a href="<?= htmlspecialchars($baseUrl . '/login.php?registro=1', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary fw-semibold py-2">
              <i class="bi bi-person-plus me-1"></i>Crear cuenta nuevamente
            </a>
            <a href="<?= htmlspecialchars($baseUrl . '/login.php', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm">
              Volver al inicio de sesión
            </a>
          </div>
        <?php endif; ?>
      </div>

      <p class="text-center text-secondary small mt-3 mb-0">
        Sonia &middot; Software Escobedo
      </p>
    </main>
  </body>
</html>

