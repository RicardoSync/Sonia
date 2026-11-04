<?php
/**
 * Archivo: View/Usuarios/modal_editar.php
 * Tipo: View Modal (Edición de Usuario)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal Bootstrap 5 / AdminLTE 4 para actualizar nombre, usuario, rol, estado
 * y opcionalmente restablecer la contraseña de un usuario existente.
 */
?>
<div class="modal fade" id="modalEditarUsuario" tabindex="-1" aria-labelledby="tituloEditarUsuario" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formEditarUsuario" autocomplete="off">
        <input type="hidden" id="editUsrId" name="id" />
        <div class="modal-header text-bg-warning">
          <h5 class="modal-title" id="tituloEditarUsuario">
            <i class="bi bi-pencil-square me-2"></i>Editar Usuario
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="editUsrNombre" class="form-label fw-semibold">Nombre Completo <span class="text-danger">*</span></label>
            <input
              type="text"
              class="form-control"
              id="editUsrNombre"
              name="nombre"
              maxlength="150"
              required
            />
          </div>

          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label for="editUsrUsuario" class="form-label fw-semibold">Usuario de Acceso <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control text-lowercase"
                id="editUsrUsuario"
                name="usuario"
                maxlength="60"
                required
              />
            </div>
            <div class="col-sm-6">
              <label for="editUsrRol" class="form-label fw-semibold">Rol <span class="text-danger">*</span></label>
              <select class="form-select" id="editUsrRol" name="rol" required>
                <option value="admin">Administrador</option>
                <option value="vendedor">Vendedor</option>
              </select>
            </div>
          </div>

          <div class="p-3 rounded bg-body-tertiary border mb-3">
            <div class="small fw-semibold text-primary mb-2">
              <i class="bi bi-key-fill me-1"></i>Cambiar Contraseña (opcional)
            </div>
            <div class="row g-2">
              <div class="col-sm-6">
                <input
                  type="password"
                  class="form-control form-control-sm"
                  id="editUsrPassword"
                  name="password"
                  minlength="6"
                  placeholder="Nueva contraseña..."
                  autocomplete="new-password"
                />
              </div>
              <div class="col-sm-6">
                <input
                  type="password"
                  class="form-control form-control-sm"
                  id="editUsrPasswordConfirmar"
                  name="password_confirmar"
                  minlength="6"
                  placeholder="Confirmar contraseña..."
                  autocomplete="new-password"
                />
              </div>
            </div>
            <small class="text-secondary d-block mt-1">Déjalo en blanco para conservar la contraseña actual.</small>
          </div>

          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="editUsrEstado" name="estado" value="1" />
            <label class="form-check-label" for="editUsrEstado">Cuenta activa (permitir inicio de sesión)</label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning">
            <i class="bi bi-save me-1"></i>Actualizar Usuario
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

