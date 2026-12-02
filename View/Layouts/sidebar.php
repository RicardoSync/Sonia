<?php
/**
 * Archivo: sidebar.php
 * Tipo: Layout Partial (Menú lateral principal de Sonia)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Panel lateral en Azul Sonia (#0F2D52) con logotipo reverse e indicador Verde Abono,
 * buscador rápido de módulos y navegación clara en minúscula de oración.
 */
?>
      <!--begin::Sidebar-->
      <aside class="app-sidebar sonia-sidebar" data-bs-theme="dark">
        <!--begin::Sidebar Brand-->
        <div class="sidebar-brand">
          <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php" class="brand-link">
            <img
              src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/brand/sonia-logo-reverse.svg"
              alt="Sonia"
              class="sonia-brand-logo"
              width="91"
              height="26"
            />
          </a>
        </div>
        <!--end::Sidebar Brand-->

        <!--begin::Sidebar Search-->
        <div class="sidebar-search" role="search">
          <label for="sidebar-search-input" class="visually-hidden">Filtrar menú</label>
          <input
            type="search"
            id="sidebar-search-input"
            class="form-control form-control-sm"
            placeholder="Buscar módulo..."
            autocomplete="off"
            data-lte-toggle="sidebar-search"
            data-lte-target="#navigation"
          />
          <p class="fs-7 text-secondary mt-2 mb-0 px-2" data-lte-search-empty role="status" hidden>
            Sin coincidencias.
          </p>
        </div>
        <!--end::Sidebar Search-->

        <!--begin::Sidebar Wrapper-->
        <div class="sidebar-wrapper">
          <nav class="mt-1" aria-label="Navegación principal">
            <ul
              class="nav sidebar-menu flex-column"
              data-lte-toggle="treeview"
              data-accordion="false"
              id="navigation"
            >
              <li class="nav-divider-label">Operación</li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php"
                  class="nav-link <?= $moduloActivo === 'dashboard' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-grid-1x2"></i>
                  <p>Tablero general</p>
                </a>
              </li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Presupuestos/index.php"
                  class="nav-link <?= $moduloActivo === 'presupuestos' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-file-earmark-richtext"></i>
                  <p>Presupuestos</p>
                </a>
              </li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Ahorro/index.php"
                  class="nav-link <?= $moduloActivo === 'ahorro' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-piggy-bank"></i>
                  <p>Ahorro</p>
                </a>
              </li>

              <li class="nav-divider-label">Catálogos</li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Clientes/index.php"
                  class="nav-link <?= $moduloActivo === 'clientes' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-people"></i>
                  <p>Clientes</p>
                </a>
              </li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Productos/index.php"
                  class="nav-link <?= $moduloActivo === 'productos' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-box-seam"></i>
                  <p>Productos y servicios</p>
                </a>
              </li>

              <li class="nav-divider-label">Configuración</li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Empresa/index.php"
                  class="nav-link <?= $moduloActivo === 'empresa' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-building-gear"></i>
                  <p>Empresa y logotipo</p>
                </a>
              </li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Adminwisp/index.php"
                  class="nav-link <?= $moduloActivo === 'adminwisp' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-plug"></i>
                  <p>API AdminWisp</p>
                </a>
              </li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Usuarios/index.php"
                  class="nav-link <?= $moduloActivo === 'usuarios' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-shield-lock"></i>
                  <p>Cuenta de acceso</p>
                </a>
              </li>

              <li class="nav-item mt-3">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/Controller/AuthController.php?accion=logout"
                  class="nav-link nav-link-logout"
                >
                  <i class="nav-icon bi bi-box-arrow-right"></i>
                  <p>Cerrar sesión</p>
                </a>
              </li>
            </ul>
          </nav>
        </div>
        <!--end::Sidebar Wrapper-->
      </aside>
      <!--end::Sidebar-->
