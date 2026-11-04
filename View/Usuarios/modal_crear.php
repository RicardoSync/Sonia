<?php
/**
 * Archivo: View/Usuarios/modal_crear.php
 * Tipo: View Modal (Creación de Usuario)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal Bootstrap 5 / AdminLTE 4 para dar de alta un nuevo usuario con contraseña cifrada.
 */
?>
<div class="modal fade" id="modalCrearUsuario" tabindex="-1" aria-labelledby="tituloCrearUsuario" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formCrearUsuario" autocomplete="off">
        <div class="modal-header text-bg-primary">
          <h5 class="modal-title" id="tituloCrearUsuario">
            <i class="bi bi-person-plus-fill me-2"></i>Registrar Nuevo Usuario
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="crearUsrNombre" class="form-label fw-semibold">Nombre Completo <span class="text-danger">*</span></label>
            <input
              type="text"
              class="form-control"
              id="crearUsrNombre"
              name="nombre"
              maxlength="150"
              placeholder="Ej. Juan Pérez"
              required
            />
          </div>

          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label for="crearUsrUsuario" class="form-label fw-semibold">Usuario de Acceso <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control text-lowercase"
                id="crearUsrUsuario"
                name="usuario"
                maxlength="60"
                placeholder="ej. jperez"
                autocomplete="new-password"
                required
              />
            </div>
            <div class="col-sm-6">
              <label for="crearUsrRol" class="form-label fw-semibold">Rol <span class="text-danger">*</span></label>
              <select class="form-select" id="crearUsrRol" name="rol" required>
                <option value="admin">Administrador</option>
                <option value="vendedor">Vendedor</option>
              </select>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label for="crearUsrPassword" class="form-label fw-semibold">Contraseña <span class="text-danger">*</span></label>
              <input
                type="password"
                class="form-control"
                id="crearUsrPassword"
                name="password"
                minlength="6"
                placeholder="Mínimo 6 caracteres"
                autocomplete="new-password"
                required
              />
            </div>
            <div class="col-sm-6">
              <label for="crearUsrPasswordConfirmar" class="form-label fw-semibold">Confirmar Contraseña <span class="text-danger">*</span></label>
              <input
                type="password"
                class="form-control"
                id="crearUsrPasswordConfirmar"
                name="password_confirmar"
                minlength="6"
                placeholder="Repite la contraseña"
                autocomplete="new-password"
                required
              />
            </div>
          </div>

          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="crearUsrEstado" name="estado" value="1" checked />
            <label class="form-check-label" for="crearUsrEstado">Cuenta activa (permitir inicio de sesión)</label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>Guardar Usuario
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

