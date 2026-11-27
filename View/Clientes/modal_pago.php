<?php
/**
 * Archivo: View/Clientes/modal_pago.php
 * Tipo: Modal Reutilizable (Registro de Pagos de Presupuestos Aprobados)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal para registrar abonos (periodicidad semanal, quincenal o mensual) sobre
 * presupuestos en estado "aprobado". Muestra el resumen financiero en vivo,
 * botón rápido para liquidar el total restante y aviso automático cuando el pago
 * liquida el presupuesto y cambia su estado a "pagado".
 */
?>
<div class="modal fade" id="modalRegistrarPago" tabindex="-1" aria-labelledby="modalRegistrarPagoLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title fw-semibold" id="modalRegistrarPagoLabel">
          <i class="bi bi-cash-coin me-2"></i>Registrar Pago de Presupuesto
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>

      <form id="formRegistrarPago" autocomplete="off">
        <div class="modal-body">
          <input type="hidden" id="pagoPresupuestoId" name="presupuesto_id" value="" />

          <!-- Selector de presupuesto (visible cuando se abre desde botón general del perfil) -->
          <div class="mb-3 d-none" id="wrapSelectorPresupuestoPago">
            <label for="pagoSelectPresupuesto" class="form-label fw-semibold small">
              Presupuesto Aprobado <span class="text-danger">*</span>
            </label>
            <select id="pagoSelectPresupuesto" class="form-select form-select-sm"></select>
          </div>

          <!-- Tarjeta resumen del presupuesto seleccionado -->
          <div class="p-3 rounded border bg-body-tertiary mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="fw-bold text-primary" id="pagoInfoFolio">—</span>
              <span class="badge text-bg-success"><i class="bi bi-check-circle-fill me-1"></i>Aprobado</span>
            </div>
            <div class="row text-center g-2 small">
              <div class="col-4">
                <div class="text-secondary">Total</div>
                <div class="fw-bold" id="pagoInfoTotal">$0.00</div>
              </div>
              <div class="col-4">
                <div class="text-secondary">Pagado</div>
                <div class="fw-bold text-success" id="pagoInfoPagado">$0.00</div>
              </div>
              <div class="col-4">
                <div class="text-secondary">Restante</div>
                <div class="fw-bold text-danger" id="pagoInfoRestante">$0.00</div>
              </div>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-12 col-sm-6">
              <label for="pagoFecha" class="form-label fw-semibold small">
                Fecha de Pago <span class="text-danger">*</span>
              </label>
              <input type="date" id="pagoFecha" name="fecha_pago" class="form-control form-control-sm" required />
            </div>

            <div class="col-12 col-sm-6">
              <label for="pagoPeriodicidad" class="form-label fw-semibold small">
                Periodicidad <span class="text-danger">*</span>
              </label>
              <select id="pagoPeriodicidad" name="periodicidad" class="form-select form-select-sm" required>
                <option value="semanal">Semanal (cada 7 días)</option>
                <option value="quincenal">Quincenal (cada 15 días)</option>
                <option value="mensual" selected>Mensual (cada mes)</option>
              </select>
            </div>

            <div class="col-12">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="pagoMonto" class="form-label fw-semibold small mb-0">
                  Monto a Pagar (MXN) <span class="text-danger">*</span>
                </label>
                <button type="button" id="btnLiquidarTotalPago" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold">
                  <i class="bi bi-check2-all me-1"></i>Liquidar saldo total
                </button>
              </div>
              <div class="input-group input-group-sm">
                <span class="input-group-text fw-bold">$</span>
                <input
                  type="number"
                  id="pagoMonto"
                  name="monto"
                  class="form-control fw-bold"
                  min="0.01"
                  step="0.01"
                  placeholder="0.00"
                  required
                />
              </div>
            </div>

            <div class="col-12 col-sm-6">
              <label for="pagoMetodo" class="form-label fw-semibold small">
                Método de Pago <span class="text-danger">*</span>
              </label>
              <select id="pagoMetodo" name="metodo_pago" class="form-select form-select-sm" required>
                <option value="Efectivo">Efectivo</option>
                <option value="Transferencia">Transferencia bancaria</option>
                <option value="Tarjeta">Tarjeta de crédito / débito</option>
                <option value="Depósito">Depósito bancario</option>
                <option value="Cheque">Cheque</option>
                <option value="Otro">Otro</option>
              </select>
            </div>

            <div class="col-12 col-sm-6">
              <label for="pagoReferencia" class="form-label fw-semibold small">Referencia / Folio (Opcional)</label>
              <input
                type="text"
                id="pagoReferencia"
                name="referencia"
                class="form-control form-control-sm"
                maxlength="100"
                placeholder="Ej. SPEI-84920"
              />
            </div>

            <div class="col-12">
              <label for="pagoNotas" class="form-label fw-semibold small">Notas / Observaciones (Opcional)</label>
              <textarea
                id="pagoNotas"
                name="notas"
                class="form-control form-control-sm"
                rows="2"
                placeholder="Detalles adicionales del abono..."
              ></textarea>
            </div>
          </div>

          <!-- Simulación en vivo del saldo después del pago -->
          <div id="pagoPreviewSaldo" class="alert alert-light border mt-3 mb-0 py-2 px-3 small">
            <div class="d-flex justify-content-between align-items-center">
              <span>Saldo después de este pago:</span>
              <strong id="pagoSaldoDespues" class="fs-6">$0.00</strong>
            </div>
            <div id="pagoAvisoLiquidacion" class="text-success fw-semibold mt-1 d-none">
              <i class="bi bi-patch-check-fill me-1"></i>Este pago liquidará el presupuesto y cambiará su estado a <strong>PAGADO</strong>.
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success btn-sm fw-semibold" id="btnGuardarPago">
            <i class="bi bi-check-circle-fill me-1"></i>Registrar Pago y Generar Recibo
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

