<?php
/**
 * Archivo: View/Clientes/modal_crear.php
 * Tipo: View Modal (Creación de Cliente con Búsqueda en AdminWisp)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal para registrar un nuevo cliente en Sonia, con opción de buscar
 * e importar en vivo clientes desde AdminWisp (nombre, teléfono y dirección).
 */
?>
<div class="modal fade" id="modalCrearCliente" tabindex="-1" aria-labelledby="tituloCrearCliente" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formCrearCliente" autocomplete="off">
        <div class="modal-header text-bg-primary">
          <h5 class="modal-title" id="tituloCrearCliente">
            <i class="bi bi-person-plus-fill me-2"></i>Registrar nuevo cliente
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">

          <!-- Selector opcional: Buscar en Clientes AdminWisp -->
          <div class="p-3 rounded mb-3" style="background: var(--sonia-surface-alt); border: 1px solid var(--sonia-line);">
            <div class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" role="switch" id="chkClientesAdminwisp" />
              <label class="form-check-label small fw-semibold" for="chkClientesAdminwisp">
                <i class="bi bi-plug me-1 text-primary"></i>Clientes AdminWisp
              </label>
            </div>

            <div id="bloqueBuscadorAdminwisp" class="mt-2 d-none">
              <label for="buscarClienteAdminwisp" class="form-label small text-secondary mb-1">
                Escribe nombre, teléfono o ID para seleccionar un cliente de AdminWisp:
              </label>
              <div class="position-relative">
                <input
                  type="search"
                  class="form-control form-control-sm"
                  id="buscarClienteAdminwisp"
                  placeholder="Ej. Juan Pérez o 4961112233..."
                  autocomplete="off"
                />
                <div
                  id="resultadosClienteAdminwisp"
                  class="list-group position-absolute w-100 shadow-sm mt-1 d-none"
                  style="z-index: 1060; max-height: 220px; overflow-y: auto;"
                ></div>
              </div>
              <div id="estadoBusquedaAdminwisp" class="small text-secondary mt-1 d-none"></div>
            </div>
          </div>

          <div class="mb-3">
            <label for="crearCliNombre" class="form-label small fw-semibold">Nombre o razón social <span class="text-danger">*</span></label>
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
              <label for="crearCliTelefono" class="form-label small fw-semibold">Teléfono <span class="text-danger">*</span></label>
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
              <label for="crearCliCorreo" class="form-label small fw-semibold">Correo electrónico</label>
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
            <label for="crearCliDireccion" class="form-label small fw-semibold">Dirección</label>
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
          <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary btn-sm px-3" id="btnGuardarCliente">
            <i class="bi bi-check-lg me-1"></i>Guardar cliente
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
