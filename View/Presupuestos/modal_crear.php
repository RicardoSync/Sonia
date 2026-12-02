<?php
/**
 * Archivo: View/Presupuestos/modal_crear.php
 * Tipo: View Modal (Creación Maestro-Detalle de Presupuesto)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal amplio (`modal-xl`) de Bootstrap 5 / AdminLTE 4 para elaborar un nuevo
 * presupuesto seleccionando ítems del catálogo de Productos/Servicios o agregando
 * conceptos personalizados libres con cálculo automático de subtotal, IVA y total.
 */
?>
<div class="modal fade" id="modalCrearPresupuesto" tabindex="-1" aria-labelledby="tituloCrearPresupuesto" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <form id="formCrearPresupuesto" autocomplete="off">
        <div class="modal-header text-bg-primary">
          <h5 class="modal-title" id="tituloCrearPresupuesto">
            <i class="bi bi-file-earmark-plus me-2"></i>Nuevo Presupuesto
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>

        <div class="modal-body">
          <!-- Encabezado del Presupuesto -->
          <div class="row g-3 mb-3">
            <div class="col-md-5">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="crearPresCliente" class="form-label fw-semibold mb-0">Cliente <span class="text-danger">*</span></label>
                <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/View/Clientes/index.php" class="small text-decoration-none">
                  <i class="bi bi-person-plus"></i> Administrar clientes
                </a>
              </div>
              <select class="form-select" id="crearPresCliente" name="cliente_id" required>
                <option value="">Selecciona un cliente...</option>
              </select>
            </div>

            <div class="col-md-2">
              <label for="crearPresFolio" class="form-label fw-semibold mb-1">Folio <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control text-uppercase fw-semibold"
                id="crearPresFolio"
                name="folio"
                maxlength="50"
                required
              />
            </div>

            <div class="col-md-2">
              <label for="crearPresFecha" class="form-label fw-semibold mb-1">Fecha <span class="text-danger">*</span></label>
              <input type="date" class="form-control" id="crearPresFecha" name="fecha" required />
            </div>

            <div class="col-md-1">
              <label for="crearPresValidez" class="form-label fw-semibold mb-1">Días Val.</label>
              <input type="number" class="form-control text-center" id="crearPresValidez" name="validez_dias" min="1" max="365" value="15" required />
            </div>

            <div class="col-md-2">
              <label for="crearPresEstado" class="form-label fw-semibold mb-1">Estado</label>
              <select class="form-select" id="crearPresEstado" name="estado">
                <option value="pendiente">Pendiente</option>
                <option value="aprobado">Aprobado</option>
                <option value="pagado">Pagado</option>
                <option value="rechazado">Rechazado</option>
              </select>
            </div>
          </div>

          <!-- Selector rápido desde Catálogo de Productos / Servicios -->
          <div class="card bg-body-tertiary border mb-3">
            <div class="card-body py-2 px-3">
              <div class="row g-2 align-items-end">
                <div class="col-md-7">
                  <label for="crearSelectorProducto" class="form-label small fw-semibold mb-1">
                    <i class="bi bi-box-seam me-1 text-primary"></i>Insertar desde Catálogo de Productos / Servicios
                  </label>
                  <select id="crearSelectorProducto" class="form-select form-select-sm">
                    <option value="">-- Selecciona un producto o servicio del catálogo --</option>
                  </select>
                </div>
                <div class="col-md-2">
                  <label for="crearCantCatalogo" class="form-label small fw-semibold mb-1">Cantidad</label>
                  <input type="number" id="crearCantCatalogo" class="form-control form-control-sm text-center" min="1" value="1" />
                </div>
                <div class="col-md-3 d-flex gap-2">
                  <button type="button" id="btnAgregarDeCatalogoCrear" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-cart-plus me-1"></i>Insertar
                  </button>
                  <button type="button" id="btnAgregarLibreCrear" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="bi bi-plus-lg me-1"></i>Concepto Libre
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Tabla Dinámica de Conceptos -->
          <div class="table-responsive mb-3">
            <table class="table table-bordered align-middle mb-0" id="tablaItemsCrear">
              <thead class="table-light">
                <tr>
                  <th style="width: 95px;" class="text-center">Cantidad</th>
                  <th>Descripción del Servicio o Concepto <span class="text-danger">*</span></th>
                  <th style="width: 165px;" class="text-end">Precio Unitario</th>
                  <th style="width: 155px;" class="text-end">Importe</th>
                  <th style="width: 60px;" class="text-center">Quitar</th>
                </tr>
              </thead>
              <tbody id="tbodyItemsCrear"></tbody>
            </table>
          </div>

          <!-- Observaciones y Totales -->
          <div class="row g-3">
            <div class="col-md-7">
              <label for="crearPresObs" class="form-label fw-semibold">Observaciones / Condiciones Comerciales</label>
              <textarea
                class="form-control"
                id="crearPresObs"
                name="observaciones"
                rows="3"
                placeholder="Ej. Tiempo de entrega inmediato, incluye soporte técnico y traslado..."
              ></textarea>
            </div>
            <div class="col-md-5">
              <div class="card border shadow-none mb-0">
                <div class="card-body py-2 px-3">
                  <div class="d-flex justify-content-between align-items-center py-1">
                    <span class="text-secondary">Subtotal:</span>
                    <strong id="crearLblSubtotal">$0.00</strong>
                  </div>
                  <!-- Descuento general (antes de IVA) -->
                  <div class="d-flex justify-content-between align-items-center py-1 gap-2">
                    <div class="d-flex align-items-center gap-1">
                      <label for="crearDescuentoValor" class="text-secondary mb-0">Descuento:</label>
                      <div class="input-group input-group-sm" style="width: 150px;">
                        <input
                          type="number"
                          step="0.01"
                          min="0"
                          id="crearDescuentoValor"
                          class="form-control text-end"
                          value="0"
                          aria-label="Valor del descuento"
                        />
                        <select id="crearDescuentoTipo" class="form-select" style="max-width: 62px;" aria-label="Tipo de descuento">
                          <option value="porcentaje">%</option>
                          <option value="monto">$</option>
                        </select>
                      </div>
                    </div>
                    <strong class="text-danger" id="crearLblDescuento">-$0.00</strong>
                  </div>
                  <div class="d-flex justify-content-between align-items-center py-1 gap-2">
                    <div class="d-flex align-items-center gap-1">
                      <span class="text-secondary">IVA:</span>
                      <select id="crearTipoIva" class="form-select form-select-sm" style="width: 130px;">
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
                      id="crearInputImpuesto"
                      name="impuesto"
                      class="form-control form-control-sm text-end"
                      style="width: 115px;"
                      value="0.00"
                      readonly
                    />
                  </div>
                  <hr class="my-2" />
                  <div class="d-flex justify-content-between align-items-center">
                    <span class="fs-5 fw-bold text-primary">TOTAL:</span>
                    <span class="fs-5 fw-bold text-primary" id="crearLblTotal">$0.00</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary" id="btnGuardarPresupuesto">
            <i class="bi bi-check2-circle me-1"></i>Guardar Presupuesto
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

