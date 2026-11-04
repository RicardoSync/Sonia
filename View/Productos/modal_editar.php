<?php
/**
 * Archivo: View/Productos/modal_editar.php
 * Tipo: View Modal (Edición de Producto o Servicio)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal Bootstrap 5 / AdminLTE 4 para editar los datos de un producto o servicio existente.
 */
?>
<div class="modal fade" id="modalEditarProducto" tabindex="-1" aria-labelledby="tituloEditarProducto" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form id="formEditarProducto" autocomplete="off">
        <input type="hidden" id="editProdId" name="id" />
        <div class="modal-header text-bg-warning">
          <h5 class="modal-title" id="tituloEditarProducto">
            <i class="bi bi-pencil-square me-2"></i>Editar Producto / Servicio
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label for="editProdTipo" class="form-label fw-semibold">Clasificación <span class="text-danger">*</span></label>
              <select class="form-select" id="editProdTipo" name="tipo" required>
                <option value="servicio">Servicio</option>
                <option value="producto">Producto</option>
              </select>
            </div>
            <div class="col-md-4">
              <label for="editProdCodigo" class="form-label fw-semibold">Código SKU <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control text-uppercase"
                id="editProdCodigo"
                name="codigo"
                maxlength="50"
                required
              />
            </div>
            <div class="col-md-4">
              <label for="editProdUnidad" class="form-label fw-semibold">Unidad de Medida</label>
              <input
                type="text"
                class="form-control"
                id="editProdUnidad"
                name="unidad"
                maxlength="30"
              />
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-8">
              <label for="editProdNombre" class="form-label fw-semibold">Nombre del Concepto <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control"
                id="editProdNombre"
                name="nombre"
                maxlength="150"
                required
              />
            </div>
            <div class="col-md-4">
              <label for="editProdPrecio" class="form-label fw-semibold">Precio Unitario ($) <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text">$</span>
                <input
                  type="number"
                  step="0.01"
                  min="0"
                  class="form-control text-end"
                  id="editProdPrecio"
                  name="precio"
                  required
                />
              </div>
            </div>
          </div>

          <div class="mb-3">
            <label for="editProdDescripcion" class="form-label fw-semibold">Descripción Detallada</label>
            <textarea
              class="form-control"
              id="editProdDescripcion"
              name="descripcion"
              rows="2"
            ></textarea>
          </div>

          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="editProdEstado" name="estado" value="1" />
            <label class="form-check-label" for="editProdEstado">Disponible para seleccionar en presupuestos (Activo)</label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning">
            <i class="bi bi-save me-1"></i>Actualizar Producto / Servicio
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

