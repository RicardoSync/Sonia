<?php
/**
 * Archivo: verificar_cuenta.php
 * Tipo: View Pública (Validación de Correo Electrónico y Aprovisionamiento de Tenant)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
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
    <meta name="author" content="Software Escobedo" />
    <title>Sonia | Validación de cuenta</title>

    <script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/modulos/layout/theme-init.js"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/dist/css/adminlte.min.css" />
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/css/sonia-theme.css" />

    <style>
      body.sonia-status-body {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
        background-color: var(--sonia-paper);
      }
      .sonia-status-card {
        width: 100%;
        max-width: 440px;
        background-color: var(--sonia-surface);
        border: 1px solid var(--sonia-line);
        border-radius: 14px;
        padding: 2.25rem 2rem;
      }
      .sonia-status-icon {
        width: 56px;
        height: 56px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.65rem;
      }
    </style>
  </head>
  <body class="sonia-status-body">
    <main class="sonia-status-card">
      <div class="d-flex align-items-center gap-2 mb-4">
        <img src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/sonia-emblem.png" alt="Sonia" style="height: 28px; border-radius: 6px;" />
        <strong class="fs-5" style="letter-spacing: -0.02em;">Sonia</strong>
      </div>

      <?php if ($ok): ?>
        <div class="sonia-status-icon mb-3" style="background: var(--sonia-ok-soft); color: var(--sonia-ok);">
          <i class="bi bi-check-lg"></i>
        </div>
        <h1 class="h4 fw-bold mb-2">Cuenta activada</h1>
        <p class="text-secondary small mb-3"><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></p>
        <div class="p-3 rounded mb-4" style="background: var(--sonia-surface-alt); border: 1px solid var(--sonia-line);">
          <div class="small text-secondary">Correo de acceso</div>
          <div class="fw-semibold text-break"><?= htmlspecialchars($correoValidado, ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="d-grid">
          <a href="<?= htmlspecialchars($urlLogin, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary py-2">
            Ir a iniciar sesión
          </a>
        </div>
      <?php else: ?>
        <div class="sonia-status-icon mb-3" style="background: var(--sonia-danger-soft); color: var(--sonia-danger);">
          <i class="bi bi-x-lg"></i>
        </div>
        <h1 class="h4 fw-bold mb-2">No se pudo validar tu cuenta</h1>
        <p class="text-secondary small mb-4"><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></p>
        <div class="d-grid gap-2">
          <a href="<?= htmlspecialchars($baseUrl . '/login.php?registro=1', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary py-2">
            Crear cuenta nuevamente
          </a>
          <a href="<?= htmlspecialchars($baseUrl . '/login.php', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm">
            Volver a iniciar sesión
          </a>
        </div>
      <?php endif; ?>

      <p class="text-secondary small mt-4 mb-0">Software Escobedo</p>
    </main>
  </body>
</html>
