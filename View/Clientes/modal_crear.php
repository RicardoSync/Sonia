<?php
/**
 * Archivo: View/Clientes/modal_crear.php
 * Tipo: View Modal (Creación de Cliente)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Ventana modal Bootstrap 5 / AdminLTE 4 para dar de alta un nuevo cliente.
 */
?>
<div class="modal fade" id="modalCrearCliente" tabindex="-1" aria-labelledby="tituloCrearCliente" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formCrearCliente" autocomplete="off">
        <div class="modal-header text-bg-primary">
          <h5 class="modal-title" id="tituloCrearCliente">
            <i class="bi bi-person-plus-fill me-2"></i>Registrar Nuevo Cliente
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="crearCliNombre" class="form-label fw-semibold">Nombre o Razón Social <span class="text-danger">*</span></label>
            <input
              type="text"
              class="form-control"
              id="crearCliNombre"
              name="nombre"
              maxlength="150"
              placeholder="Ej. Comercializadora del Norte S.A."
              required
            />
          </div>

          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label for="crearCliTelefono" class="form-label fw-semibold">Teléfono <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control"
                id="crearCliTelefono"
                name="telefono"
                maxlength="20"
                placeholder="Ej. 4961112233"
                required
              />
            </div>
            <div class="col-sm-6">
              <label for="crearCliCorreo" class="form-label fw-semibold">Correo Electrónico</label>
              <input
                type="email"
                class="form-control"
                id="crearCliCorreo"
                name="correo"
                maxlength="100"
                placeholder="cliente@correo.com"
              />
            </div>
          </div>

          <div class="mb-0">
            <label for="crearCliDireccion" class="form-label fw-semibold">Dirección</label>
            <textarea
              class="form-control"
              id="crearCliDireccion"
              name="direccion"
              rows="2"
              placeholder="Calle, número, colonia, ciudad y estado..."
            ></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary" id="btnGuardarCliente">
            <i class="bi bi-check-lg me-1"></i>Guardar Cliente
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

