<?php
/**
 * Archivo: View/Productos/modal_crear.php
 * Tipo: View Modal (Creación de Producto o Servicio)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal Bootstrap 5 / AdminLTE 4 para registrar un nuevo producto o servicio en el catálogo.
 */
?>
<div class="modal fade" id="modalCrearProducto" tabindex="-1" aria-labelledby="tituloCrearProducto" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form id="formCrearProducto" autocomplete="off">
        <div class="modal-header text-bg-primary">
          <h5 class="modal-title" id="tituloCrearProducto">
            <i class="bi bi-box-seam me-2"></i>Nuevo Producto / Servicio
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label for="crearProdTipo" class="form-label fw-semibold">Clasificación <span class="text-danger">*</span></label>
              <select class="form-select" id="crearProdTipo" name="tipo" required>
                <option value="servicio">Servicio</option>
                <option value="producto">Producto</option>
              </select>
            </div>
            <div class="col-md-4">
              <label for="crearProdCodigo" class="form-label fw-semibold">Código SKU <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control text-uppercase"
                id="crearProdCodigo"
                name="codigo"
                maxlength="50"
                placeholder="SRV-001"
                required
              />
            </div>
            <div class="col-md-4">
              <label for="crearProdUnidad" class="form-label fw-semibold">Unidad de Medida</label>
              <input
                type="text"
                class="form-control"
                id="crearProdUnidad"
                name="unidad"
                maxlength="30"
                value="Servicio"
                placeholder="Pieza, Servicio, Hora..."
              />
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-8">
              <label for="crearProdNombre" class="form-label fw-semibold">Nombre del Concepto <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control"
                id="crearProdNombre"
                name="nombre"
                maxlength="150"
                placeholder="Ej. Configuración de Servidor o Router Gigabit"
                required
              />
            </div>
            <div class="col-md-4">
              <label for="crearProdPrecio" class="form-label fw-semibold">Precio Unitario ($) <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text">$</span>
                <input
                  type="number"
                  step="0.01"
                  min="0"
                  class="form-control text-end"
                  id="crearProdPrecio"
                  name="precio"
                  placeholder="0.00"
                  required
                />
              </div>
            </div>
          </div>

          <div class="mb-3">
            <label for="crearProdDescripcion" class="form-label fw-semibold">Descripción Detallada (para Presupuesto)</label>
            <textarea
              class="form-control"
              id="crearProdDescripcion"
              name="descripcion"
              rows="2"
              placeholder="Alcance técnico o detalles que aparecerán al insertarlo en un presupuesto..."
            ></textarea>
          </div>

          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="crearProdEstado" name="estado" value="1" checked />
            <label class="form-check-label" for="crearProdEstado">Disponible para seleccionar en presupuestos (Activo)</label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>Guardar en Catálogo
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

