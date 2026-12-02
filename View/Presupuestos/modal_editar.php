<?php
/**
 * Archivo: View/Presupuestos/modal_editar.php
 * Tipo: View Modal (Edición Maestro-Detalle de Presupuesto)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal amplio (`modal-xl`) de Bootstrap 5 / AdminLTE 4 para editar el encabezado,
 * estado, partidas e impuestos de un presupuesto previamente emitido.
 */
?>
<div class="modal fade" id="modalEditarPresupuesto" tabindex="-1" aria-labelledby="tituloEditarPresupuesto" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <form id="formEditarPresupuesto" autocomplete="off">
        <input type="hidden" id="editPresId" name="id" />
        <div class="modal-header text-bg-warning">
          <h5 class="modal-title" id="tituloEditarPresupuesto">
            <i class="bi bi-pencil-square me-2"></i>Editar Presupuesto
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>

        <div class="modal-body">
          <div class="row g-3 mb-3">
            <div class="col-md-5">
              <label for="editPresCliente" class="form-label fw-semibold mb-1">Cliente <span class="text-danger">*</span></label>
              <select class="form-select" id="editPresCliente" name="cliente_id" required>
                <option value="">Selecciona un cliente...</option>
              </select>
            </div>

            <div class="col-md-2">
              <label for="editPresFolio" class="form-label fw-semibold mb-1">Folio <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control text-uppercase fw-semibold"
                id="editPresFolio"
                name="folio"
                maxlength="50"
                required
              />
            </div>

            <div class="col-md-2">
              <label for="editPresFecha" class="form-label fw-semibold mb-1">Fecha <span class="text-danger">*</span></label>
              <input type="date" class="form-control" id="editPresFecha" name="fecha" required />
            </div>

            <div class="col-md-1">
              <label for="editPresValidez" class="form-label fw-semibold mb-1">Días Val.</label>
              <input type="number" class="form-control text-center" id="editPresValidez" name="validez_dias" min="1" max="365" required />
            </div>

            <div class="col-md-2">
              <label for="editPresEstado" class="form-label fw-semibold mb-1">Estado</label>
              <select class="form-select" id="editPresEstado" name="estado">
                <option value="pendiente">Pendiente</option>
                <option value="aprobado">Aprobado</option>
                <option value="pagado">Pagado</option>
                <option value="rechazado">Rechazado</option>
              </select>
            </div>
          </div>

          <!-- Selector rápido desde Catálogo -->
          <div class="card bg-body-tertiary border mb-3">
            <div class="card-body py-2 px-3">
              <div class="row g-2 align-items-end">
                <div class="col-md-7">
                  <label for="editSelectorProducto" class="form-label small fw-semibold mb-1">
                    <i class="bi bi-box-seam me-1 text-primary"></i>Insertar desde Catálogo de Productos / Servicios
                  </label>
                  <select id="editSelectorProducto" class="form-select form-select-sm">
                    <option value="">-- Selecciona un producto o servicio del catálogo --</option>
                  </select>
                </div>
                <div class="col-md-2">
                  <label for="editCantCatalogo" class="form-label small fw-semibold mb-1">Cantidad</label>
                  <input type="number" id="editCantCatalogo" class="form-control form-control-sm text-center" min="1" value="1" />
                </div>
                <div class="col-md-3 d-flex gap-2">
                  <button type="button" id="btnAgregarDeCatalogoEditar" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-cart-plus me-1"></i>Insertar
                  </button>
                  <button type="button" id="btnAgregarLibreEditar" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="bi bi-plus-lg me-1"></i>Concepto Libre
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Tabla Dinámica de Conceptos -->
          <div class="table-responsive mb-3">
            <table class="table table-bordered align-middle mb-0" id="tablaItemsEditar">
              <thead class="table-light">
                <tr>
                  <th style="width: 95px;" class="text-center">Cantidad</th>
                  <th>Descripción del Servicio o Concepto <span class="text-danger">*</span></th>
                  <th style="width: 165px;" class="text-end">Precio Unitario</th>
                  <th style="width: 155px;" class="text-end">Importe</th>
                  <th style="width: 60px;" class="text-center">Quitar</th>
                </tr>
              </thead>
              <tbody id="tbodyItemsEditar"></tbody>
            </table>
          </div>

          <!-- Observaciones y Totales -->
          <div class="row g-3">
            <div class="col-md-7">
              <label for="editPresObs" class="form-label fw-semibold">Observaciones / Condiciones Comerciales</label>
              <textarea class="form-control" id="editPresObs" name="observaciones" rows="3"></textarea>
            </div>
            <div class="col-md-5">
              <div class="card border shadow-none mb-0">
                <div class="card-body py-2 px-3">
                  <div class="d-flex justify-content-between align-items-center py-1">
                    <span class="text-secondary">Subtotal:</span>
                    <strong id="editLblSubtotal">$0.00</strong>
                  </div>
                  <!-- Descuento general (antes de IVA) -->
                  <div class="d-flex justify-content-between align-items-center py-1 gap-2">
                    <div class="d-flex align-items-center gap-1">
                      <label for="editDescuentoValor" class="text-secondary mb-0">Descuento:</label>
                      <div class="input-group input-group-sm" style="width: 150px;">
                        <input
                          type="number"
                          step="0.01"
                          min="0"
                          id="editDescuentoValor"
                          class="form-control text-end"
                          value="0"
                          aria-label="Valor del descuento"
                        />
                        <select id="editDescuentoTipo" class="form-select" style="max-width: 62px;" aria-label="Tipo de descuento">
                          <option value="porcentaje">%</option>
                          <option value="monto">$</option>
                        </select>
                      </div>
                    </div>
                    <strong class="text-danger" id="editLblDescuento">-$0.00</strong>
                  </div>
                  <div class="d-flex justify-content-between align-items-center py-1 gap-2">
                    <div class="d-flex align-items-center gap-1">
                      <span class="text-secondary">IVA:</span>
                      <select id="editTipoIva" class="form-select form-select-sm" style="width: 130px;">
                        <option value="0">Sin IVA (0%)</option>
                        <option value="16">IVA 16%</option>
                        <option value="8">IVA 8%</option>
                        <option value="manual">Manual ($)</option>
                      </select>
                    </div>
                    <input
                      type="number"
                      step="0.01"
                      min="0"
                      id="editInputImpuesto"
                      name="impuesto"
                      class="form-control form-control-sm text-end"
                      style="width: 115px;"
                      value="0.00"
                    />
                  </div>
                  <hr class="my-2" />
                  <div class="d-flex justify-content-between align-items-center">
                    <span class="fs-5 fw-bold text-primary">TOTAL:</span>
                    <span class="fs-5 fw-bold text-primary" id="editLblTotal">$0.00</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning" id="btnActualizarPresupuesto">
            <i class="bi bi-save me-1"></i>Actualizar Presupuesto
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

