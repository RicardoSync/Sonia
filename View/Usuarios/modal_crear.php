<?php
/**
 * Archivo: View/Usuarios/modal_crear.php
 * Tipo: View Modal (Creación del Usuario Único)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal Bootstrap 5 / AdminLTE 4 disponible únicamente cuando no existe ningún usuario
 * registrado en la base de datos del tenant. Solicita correo electrónico y contraseña
 * de mínimo 8 caracteres.
 */
?>
<div class="modal fade" id="modalCrearUsuario" tabindex="-1" aria-labelledby="tituloCrearUsuario" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formCrearUsuario" autocomplete="off">
        <div class="modal-header text-bg-primary">
          <h5 class="modal-title" id="tituloCrearUsuario">
            <i class="bi bi-person-plus-fill me-2"></i>Crear Usuario Único
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="crearUsrUsuario" class="form-label fw-semibold">Correo Electrónico <span class="text-danger">*</span></label>
            <input
              type="email"
              class="form-control text-lowercase"
              id="crearUsrUsuario"
              name="usuario"
              maxlength="150"
              placeholder="correo@empresa.com"
              autocomplete="email"
              required
            />
          </div>

          <div class="row g-3">
            <div class="col-sm-6">
              <label for="crearUsrPassword" class="form-label fw-semibold">Contraseña <span class="text-danger">*</span></label>
              <input
                type="password"
                class="form-control"
                id="crearUsrPassword"
                name="password"
                minlength="8"
                placeholder="Mínimo 8 caracteres"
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
                minlength="8"
                placeholder="Repite la contraseña"
                autocomplete="new-password"
                required
              />
            </div>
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
