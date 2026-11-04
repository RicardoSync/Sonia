<?php
/**
 * Archivo: sidebar.php
 * Tipo: Layout Partial (Menú lateral principal AdminLTE 4)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Renderiza el panel lateral izquierdo con la identidad de marca "Sonia",
 * buscador de menú integrado de AdminLTE 4 y navegación hacia Dashboard,
 * Presupuestos, Clientes, Productos y Configuración de Empresa.
 */
?>
      <!--begin::Sidebar-->
      <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <!--begin::Sidebar Brand-->
        <div class="sidebar-brand">
          <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php" class="brand-link">
            <img
              src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/sonia-emblem.png"
              alt="Sonia"
              class="brand-image shadow"
            />
            <span class="brand-text fw-semibold">Sonia</span>
          </a>
        </div>
        <!--end::Sidebar Brand-->

        <!--begin::Sidebar Search-->
        <div class="sidebar-search p-2" role="search">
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
          <nav class="mt-2" aria-label="Navegación principal">
            <ul
              class="nav sidebar-menu flex-column"
              data-lte-toggle="treeview"
              data-accordion="false"
              id="navigation"
            >
              <li class="nav-header">PRINCIPAL</li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php"
                  class="nav-link <?= $moduloActivo === 'dashboard' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-speedometer2"></i>
                  <p>Tablero General</p>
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

              <li class="nav-header">CATÁLOGOS</li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Clientes/index.php"
                  class="nav-link <?= $moduloActivo === 'clientes' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-people-fill"></i>
                  <p>Clientes</p>
                </a>
              </li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Productos/index.php"
                  class="nav-link <?= $moduloActivo === 'productos' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-box-seam-fill"></i>
                  <p>Productos y Servicios</p>
                </a>
              </li>

              <li class="nav-header">CONFIGURACIÓN Y ACCESO</li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Usuarios/index.php"
                  class="nav-link <?= $moduloActivo === 'usuarios' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-person-badge-fill"></i>
                  <p>Usuarios</p>
                </a>
              </li>

              <li class="nav-item">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Empresa/index.php"
                  class="nav-link <?= $moduloActivo === 'empresa' ? 'active' : '' ?>"
                >
                  <i class="nav-icon bi bi-building-gear"></i>
                  <p>Empresa y Logotipo</p>
                </a>
              </li>

              <li class="nav-item mt-2">
                <a
                  href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/Controller/AuthController.php?accion=logout"
                  class="nav-link text-danger"
                >
                  <i class="nav-icon bi bi-box-arrow-right"></i>
                  <p>Cerrar Sesión</p>
                </a>
              </li>
            </ul>
          </nav>
        </div>
        <!--end::Sidebar Wrapper-->
      </aside>
      <!--end::Sidebar-->

