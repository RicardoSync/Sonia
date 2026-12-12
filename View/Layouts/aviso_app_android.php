<?php
/**
 * Archivo: aviso_app_android.php
 * Tipo: Layout Partial (Popup que sugiere la app cliente para Android)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Se muestra una sola vez por inicio de sesión (bandera `sugerir_app_android` que pone
 * AuthController al autenticar). El usuario puede pedir no volver a verlo; esa
 * preferencia se guarda en localStorage del navegador.
 */

if (empty($_SESSION['sugerir_app_android'])) {
    return;
}
unset($_SESSION['sugerir_app_android']);

$urlAppAndroid = SONIA_URL_APP_ANDROID;
?>
<div class="modal fade" id="modalAppAndroid" tabindex="-1" aria-labelledby="tituloModalAppAndroid" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-0 pb-0">
        <h2 class="modal-title fs-5" id="tituloModalAppAndroid">
          <i class="bi bi-android2 me-2" style="color: var(--sonia-brand-green);"></i>Sonia también está en tu celular
        </h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <p class="text-secondary mb-3">
          Instala la app cliente para Android y lleva el control de tus presupuestos, clientes y abonos
          desde donde estés. Entras con la misma cuenta.
        </p>
        <div class="d-flex flex-column flex-sm-row align-items-center gap-3">
          <img
            src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/img/app/qr-descarga-android.svg"
            alt="Código QR para descargar la app de Sonia para Android"
            width="160"
            height="160"
            class="rounded bg-white p-1 flex-shrink-0"
          />
          <div>
            <p class="fw-semibold mb-1">Escanea el código con tu celular</p>
            <p class="small text-secondary mb-3">o abre el enlace de descarga del instalador (APK).</p>
            <a href="<?= htmlspecialchars($urlAppAndroid, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-sm px-3" target="_blank" rel="noopener">
              <i class="bi bi-download me-1"></i>Descargar APK
            </a>
          </div>
        </div>
      </div>
      <div class="modal-footer border-0 pt-0 justify-content-between">
        <div class="form-check small">
          <input class="form-check-input" type="checkbox" id="chkNoMostrarAppAndroid" />
          <label class="form-check-label text-secondary" for="chkNoMostrarAppAndroid">No volver a mostrar</label>
        </div>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Ahora no</button>
      </div>
    </div>
  </div>
</div>
<script>
  (() => {
    const CLAVE = 'sonia_ocultar_aviso_app_android';
    const modalEl = document.getElementById('modalAppAndroid');
    if (!modalEl || !globalThis.bootstrap) return;
    try {
      if (localStorage.getItem(CLAVE) === '1') return;
    } catch (_) {}

    modalEl.addEventListener('hidden.bs.modal', () => {
      if (document.getElementById('chkNoMostrarAppAndroid').checked) {
        try { localStorage.setItem(CLAVE, '1'); } catch (_) {}
      }
    });
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  })();
</script>
