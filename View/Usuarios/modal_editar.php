<?php
/**
 * Archivo: View/Usuarios/modal_editar.php
 * Tipo: View Modal (Cambio de Contraseña del Usuario Único)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal Bootstrap 5 / AdminLTE 4 para actualizar exclusivamente la contraseña
 * del único usuario de la cuenta. El correo electrónico de inicio de sesión se muestra
 * en modo solo lectura y no puede modificarse.
 */
?>
<div class="modal fade" id="modalEditarUsuario" tabindex="-1" aria-labelledby="tituloEditarUsuario" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formEditarUsuario" autocomplete="off">
        <input type="hidden" id="editUsrId" name="id" />
        <div class="modal-header text-bg-warning">
          <h5 class="modal-title" id="tituloEditarUsuario">
            <i class="bi bi-key-fill me-2"></i>Cambiar Contraseña
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="editUsrUsuario" class="form-label fw-semibold">Correo Electrónico de Acceso</label>
            <input
              type="email"
              class="form-control bg-body-secondary"
              id="editUsrUsuario"
              readonly
              disabled
            />
            <small class="text-secondary">El correo de inicio de sesión no se puede modificar.</small>
          </div>

          <div class="mb-3">
            <label for="editUsrPassword" class="form-label fw-semibold">Nueva Contraseña <span class="text-danger">*</span></label>
            <input
              type="password"
              class="form-control"
              id="editUsrPassword"
              name="password"
              minlength="8"
              placeholder="Mínimo 8 caracteres"
              autocomplete="new-password"
              required
            />
          </div>

          <div class="mb-1">
            <label for="editUsrPasswordConfirmar" class="form-label fw-semibold">Confirmar Nueva Contraseña <span class="text-danger">*</span></label>
            <input
              type="password"
              class="form-control"
              id="editUsrPasswordConfirmar"
              name="password_confirmar"
              minlength="8"
              placeholder="Repite la nueva contraseña"
              autocomplete="new-password"
              required
            />
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning fw-semibold">
            <i class="bi bi-save me-1"></i>Actualizar Contraseña
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
