<?php
/**
 * Archivo: navbar.php
 * Tipo: Layout Partial (Barra de navegación superior de Sonia)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Renderiza una barra superior limpia y plana con botón de menú lateral,
 * acceso directo para emitir un nuevo presupuesto, selector claro/oscuro
 * y menú de cuenta autenticada.
 */
?>
      <!--begin::Header-->
      <nav class="app-header navbar navbar-expand sonia-navbar">
        <div class="container-fluid px-3">
          <!--begin::Start Navbar Links-->
          <ul class="navbar-nav align-items-center gap-1">
            <li class="nav-item">
              <a
                class="nav-link"
                data-lte-toggle="sidebar"
                href="#"
                role="button"
                aria-label="Alternar menú lateral"
              >
                <i class="bi bi-list fs-5"></i>
              </a>
            </li>
            <li class="nav-item d-none d-md-block">
              <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php" class="nav-link">
                Tablero
              </a>
            </li>
            <li class="nav-item d-none d-md-block">
              <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php" class="nav-link">
                Presupuestos
              </a>
            </li>
          </ul>
          <!--end::Start Navbar Links-->

          <!--begin::End Navbar Links-->
          <ul class="navbar-nav ms-auto align-items-center gap-2">
            <?php if (esModoDemo()): ?>
            <!-- Aviso de modo demo -->
            <li class="nav-item">
              <span
                class="badge rounded-pill text-bg-warning d-inline-flex align-items-center gap-1 px-3 py-2"
                title="Datos de ejemplo compartidos. Se reinician automáticamente cada hora."
              >
                <i class="bi bi-eye"></i>Modo demo
              </span>
            </li>
            <li class="nav-item d-none d-md-block">
              <a
                href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/Controller/AuthController.php?accion=logout&amp;registro=1"
                class="btn btn-success btn-sm px-3"
              >
                Crear mi cuenta
              </a>
            </li>
            <?php endif; ?>
            <!-- Acceso directo para crear presupuesto -->
            <li class="nav-item d-none d-sm-block">
              <a
                href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php?nuevo=1"
                class="btn btn-primary btn-sm px-3"
              >
                <i class="bi bi-plus-lg me-1"></i>Nuevo presupuesto
              </a>
            </li>

            <!-- Selector Modo Claro / Oscuro -->
            <li class="nav-item dropdown">
              <a
                class="nav-link px-2"
                href="#"
                id="bd-theme"
                aria-label="Cambiar tema visual"
                data-bs-toggle="dropdown"
                aria-expanded="false"
              >
                <i class="bi bi-sun-fill" data-lte-theme-icon="light"></i>
                <i class="bi bi-moon-fill d-none" data-lte-theme-icon="dark"></i>
                <i class="bi bi-circle-half d-none" data-lte-theme-icon="auto"></i>
              </a>
              <ul
                class="dropdown-menu dropdown-menu-end"
                aria-labelledby="bd-theme"
                style="--bs-dropdown-min-width: 8.5rem"
              >
                <li>
                  <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="light">
                    <i class="bi bi-sun-fill me-2"></i>Claro
                    <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
                <li>
                  <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="dark">
                    <i class="bi bi-moon-fill me-2"></i>Oscuro
                    <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
                <li>
                  <button type="button" class="dropdown-item d-flex align-items-center active" data-bs-theme-value="auto">
                    <i class="bi bi-circle-half me-2"></i>Automático
                    <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
              </ul>
            </li>

            <!-- Menú Usuario Autenticado -->
            <?php
              $nombreSesion = (string) ($_SESSION['nombre_usuario'] ?? 'Usuario');
              $loginSesion = (string) ($_SESSION['usuario_login'] ?? '');
            ?>
            <li class="nav-item dropdown user-menu">
              <a href="#" class="nav-link dropdown-toggle sonia-user-pill" data-bs-toggle="dropdown">
                <img
                  src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/brand/sonia-app-icon.svg"
                  class="user-image rounded-circle"
                  alt="Usuario"
                />
                <span class="d-none d-lg-inline fw-semibold small"><?= htmlspecialchars($nombreSesion, ENT_QUOTES, 'UTF-8') ?></span>
              </a>
              <ul class="dropdown-menu dropdown-menu-end p-2" style="min-width: 240px;">
                <li class="px-2 py-2 border-bottom mb-2">
                  <div class="fw-bold small"><?= htmlspecialchars($nombreSesion, ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="text-secondary small text-truncate"><?= htmlspecialchars($loginSesion, ENT_QUOTES, 'UTF-8') ?></div>
                </li>
                <li>
                  <a
                    href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Usuarios/index.php"
                    class="dropdown-item rounded py-2 small"
                  >
                    <i class="bi bi-person-gear me-2 text-primary"></i>Mi cuenta y seguridad
                  </a>
                </li>
                <li>
                  <a
                    href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Empresa/index.php"
                    class="dropdown-item rounded py-2 small"
                  >
                    <i class="bi bi-building-gear me-2 text-primary"></i>Datos de empresa
                  </a>
                </li>
                <li><hr class="dropdown-divider my-2" /></li>
                <li>
                  <a
                    href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/Controller/AuthController.php?accion=logout"
                    class="dropdown-item rounded py-2 small text-danger fw-semibold"
                    id="btnCerrarSesionNavbar"
                  >
                    <i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión
                  </a>
                </li>
              </ul>
            </li>
          </ul>
          <!--end::End Navbar Links-->
        </div>
      </nav>
      <!--end::Header-->
