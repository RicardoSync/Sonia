<?php
/**
 * Archivo: navbar.php
 * Tipo: Layout Partial (Barra de navegación superior AdminLTE 4)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Renderiza la barra superior con el botón para contraer el menú lateral,
 * accesos rápidos a módulos clave, selector de modo claro/oscuro y perfil corporativo.
 */
?>
      <!--begin::Header-->
      <nav class="app-header navbar navbar-expand bg-body shadow-sm">
        <div class="container-fluid">
          <!--begin::Start Navbar Links-->
          <ul class="navbar-nav align-items-center">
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
              <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php" class="nav-link fw-semibold">
                <i class="bi bi-speedometer2 me-1 text-primary"></i>Tablero
              </a>
            </li>
            <li class="nav-item d-none d-md-block">
              <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php" class="nav-link">
                <i class="bi bi-file-earmark-richtext me-1 text-success"></i>Presupuestos
              </a>
            </li>
          </ul>
          <!--end::Start Navbar Links-->

          <!--begin::End Navbar Links-->
          <ul class="navbar-nav ms-auto align-items-center">
            <!-- Acceso directo para crear presupuesto -->
            <li class="nav-item d-none d-sm-block me-2">
              <a
                href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php?nuevo=1"
                class="btn btn-primary btn-sm"
              >
                <i class="bi bi-plus-lg me-1"></i>Nuevo Presupuesto
              </a>
            </li>

            <!-- Pantalla completa -->
            <li class="nav-item">
              <a class="nav-link" href="#" data-lte-toggle="fullscreen" aria-label="Pantalla completa">
                <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                <i data-lte-icon="minimize" class="bi bi-fullscreen-exit d-none"></i>
              </a>
            </li>

            <!-- Selector Modo Claro / Oscuro nativo de AdminLTE 4 -->
            <li class="nav-item dropdown">
              <a
                class="nav-link"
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

            <!-- Menú Usuario Autenticado y Cerrar Sesión -->
            <?php
              $nombreSesion = (string) ($_SESSION['nombre_usuario'] ?? 'Usuario');
              $loginSesion = (string) ($_SESSION['usuario_login'] ?? '');
              $rolSesion = ucfirst((string) ($_SESSION['rol'] ?? 'admin'));
            ?>
            <li class="nav-item dropdown user-menu">
              <a href="#" class="nav-link dropdown-toggle d-flex align-items-center" data-bs-toggle="dropdown">
                <img
                  src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/sonia-emblem.png"
                  class="user-image rounded-circle shadow-sm"
                  alt="Usuario"
                />
                <span class="d-none d-lg-inline fw-medium"><?= htmlspecialchars($nombreSesion, ENT_QUOTES, 'UTF-8') ?></span>
              </a>
              <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                <li class="user-header text-bg-primary">
                  <img
                    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/sonia-emblem.png"
                    class="rounded-circle shadow"
                    alt="Sonia"
                  />
                  <p>
                    <?= htmlspecialchars($nombreSesion, ENT_QUOTES, 'UTF-8') ?>
                    <small>@<?= htmlspecialchars($loginSesion, ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($rolSesion, ENT_QUOTES, 'UTF-8') ?></small>
                    <small>Sonia &bull; Software Escobedo</small>
                  </p>
                </li>
                <li class="user-footer d-flex justify-content-between">
                  <a
                    href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Usuarios/index.php"
                    class="btn btn-outline-primary btn-sm"
                  >
                    <i class="bi bi-person-gear me-1"></i>Usuarios
                  </a>
                  <a
                    href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/Controller/AuthController.php?accion=logout"
                    class="btn btn-danger btn-sm"
                    id="btnCerrarSesionNavbar"
                  >
                    <i class="bi bi-box-arrow-right me-1"></i>Salir
                  </a>
                </li>
              </ul>
            </li>
          </ul>
          <!--end::End Navbar Links-->
        </div>
      </nav>
      <!--end::Header-->

