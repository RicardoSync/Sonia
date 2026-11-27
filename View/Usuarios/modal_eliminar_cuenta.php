<?php
/**
 * Archivo: View/Usuarios/modal_eliminar_cuenta.php
 * Tipo: View Modal (Solicitud de Eliminación Permanente de Cuenta y BD)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Solicita la contraseña actual del usuario para enviar un correo de confirmación
 * con enlace válido por 5 minutos que elimina la base de datos y el mapeo en `tenants.json`.
 */
?>
<div class="modal fade" id="modalEliminarCuenta" tabindex="-1" aria-labelledby="tituloEliminarCuenta" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formEliminarCuenta" autocomplete="off">
        <div class="modal-header">
          <h5 class="modal-title fw-bold text-danger" id="tituloEliminarCuenta">
            <i class="bi bi-exclamation-triangle me-2"></i>Eliminar cuenta
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div id="alertaEliminarCuenta" class="alert alert-danger py-2 px-3 small d-none" role="alert"></div>

          <p class="small text-secondary mb-3">
            Esta acción eliminará definitivamente tu base de datos y todos tus registros.
            Para continuar, confirma tu contraseña actual y te enviaremos un enlace de confirmación válido por <strong>5 minutos</strong> a tu correo electrónico.
          </p>

          <div class="mb-2">
            <label for="elimCuentaPassword" class="form-label small fw-semibold">
              Contraseña actual <span class="text-danger">*</span>
            </label>
            <input
              type="password"
              class="form-control"
              id="elimCuentaPassword"
              name="password"
              placeholder="Ingresa tu contraseña de inicio de sesión"
              autocomplete="current-password"
              required
            />
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-danger btn-sm px-3" id="btnConfirmarSolicitudEliminar">
            Enviar correo de confirmación
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

