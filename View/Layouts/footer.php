<?php
/**
 * Archivo: footer.php
 * Tipo: Layout Partial (Pie de página y carga de scripts JS)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Renderiza el pie de página institucional con la autoría de Software Escobedo,
 * carga las librerías base (jQuery, Bootstrap 5, AdminLTE 4 desde `/dist`,
 * DataTables, SweetAlert2) y el script modular correspondiente a la vista activa.
 */
?>
      <!--begin::Footer-->
      <footer class="app-footer">
        <div class="float-end d-none d-sm-inline text-secondary">
          Desarrollado por <strong>Software Escobedo</strong>
        </div>
        <strong>Copyright &copy; <?= date('Y') ?> Sonia.</strong>
        Todos los derechos reservados.
      </footer>
      <!--end::Footer-->
    </div>
    <!--end::App Wrapper-->

    <!-- jQuery 3.7 -->
    <script
      src="https://code.jquery.com/jquery-3.7.1.min.js"
      crossorigin="anonymous"
    ></script>

    <!-- OverlayScrollbars -->
    <script
      src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js"
      crossorigin="anonymous"
    ></script>

    <!-- Popper y Bootstrap 5 -->
    <script
      src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
      crossorigin="anonymous"
    ></script>
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"
      crossorigin="anonymous"
    ></script>

    <!-- AdminLTE 4 desde /dist -->
    <script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/dist/js/adminlte.min.js"></script>

    <!-- DataTables + Integración Bootstrap 5 -->
    <script
      src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"
      crossorigin="anonymous"
    ></script>
    <script
      src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"
      crossorigin="anonymous"
    ></script>

    <!-- SweetAlert2 -->
    <script
      src="https://cdn.jsdelivr.net/npm/sweetalert2@11"
      crossorigin="anonymous"
    ></script>

    <!-- Utilidades globales y configuración de layout Sonia -->
    <script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/modulos/layout/layout.js"></script>

    <?php if (!empty($scriptModulo)): ?>
      <script src="<?= htmlspecialchars($baseUrl . '/' . ltrim($scriptModulo, '/'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php endif; ?>
  </body>
</html>

