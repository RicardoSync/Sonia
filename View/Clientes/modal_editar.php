<?php
/**
 * Archivo: View/Clientes/modal_editar.php
 * Tipo: View Modal (Edición de Cliente)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Ventana modal Bootstrap 5 / AdminLTE 4 para actualizar los datos de un cliente existente.
 */
?>
<div class="modal fade" id="modalEditarCliente" tabindex="-1" aria-labelledby="tituloEditarCliente" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formEditarCliente" autocomplete="off">
        <input type="hidden" id="editCliId" name="id" />
        <div class="modal-header text-bg-warning">
          <h5 class="modal-title" id="tituloEditarCliente">
            <i class="bi bi-pencil-square me-2"></i>Editar Cliente
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="editCliNombre" class="form-label fw-semibold">Nombre o Razón Social <span class="text-danger">*</span></label>
            <input
              type="text"
              class="form-control"
              id="editCliNombre"
              name="nombre"
              maxlength="150"
              required
            />
          </div>

          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label for="editCliTelefono" class="form-label fw-semibold">Teléfono <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control"
                id="editCliTelefono"
                name="telefono"
                maxlength="20"
                required
              />
            </div>
            <div class="col-sm-6">
              <label for="editCliCorreo" class="form-label fw-semibold">Correo Electrónico</label>
              <input
                type="email"
                class="form-control"
                id="editCliCorreo"
                name="correo"
                maxlength="100"
              />
            </div>
          </div>

          <div class="mb-0">
            <label for="editCliDireccion" class="form-label fw-semibold">Dirección</label>
            <textarea
              class="form-control"
              id="editCliDireccion"
              name="direccion"
              rows="2"
            ></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning" id="btnActualizarCliente">
            <i class="bi bi-save me-1"></i>Actualizar Cambios
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

