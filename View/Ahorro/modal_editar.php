<?php
/**
 * Archivo: View/Ahorro/modal_editar.php
 * Tipo: View Modal (Edición de Movimiento de Ahorro)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal Bootstrap 5 / AdminLTE 4 para corregir un depósito o retiro de ahorro existente.
 */
?>
<div class="modal fade" id="modalEditarAhorro" tabindex="-1" aria-labelledby="tituloEditarAhorro" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formEditarAhorro" autocomplete="off">
        <input type="hidden" id="editAhoId" name="id" />
        <div class="modal-header text-bg-warning">
          <h5 class="modal-title" id="tituloEditarAhorro">
            <i class="bi bi-pencil-square me-2"></i>Editar movimiento
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3 mb-3">
            <div class="col-6">
              <label for="editAhoTipo" class="form-label fw-semibold">Tipo <span class="text-danger">*</span></label>
              <select class="form-select" id="editAhoTipo" name="tipo" required>
                <option value="deposito">Depósito (guardé)</option>
                <option value="retiro">Retiro (saqué)</option>
              </select>
            </div>
            <div class="col-6">
              <label for="editAhoFecha" class="form-label fw-semibold">Fecha <span class="text-danger">*</span></label>
              <input type="date" class="form-control" id="editAhoFecha" name="fecha" required />
            </div>
          </div>

          <div class="mb-3">
            <label for="editAhoMonto" class="form-label fw-semibold">Monto ($) <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text">$</span>
              <input
                type="number"
                step="0.01"
                min="0.01"
                class="form-control text-end"
                id="editAhoMonto"
                name="monto"
                required
              />
            </div>
          </div>

          <div class="mb-3">
            <label for="editAhoConcepto" class="form-label fw-semibold">Concepto</label>
            <input type="text" class="form-control" id="editAhoConcepto" name="concepto" maxlength="150" />
          </div>

          <div class="mb-1">
            <label for="editAhoNotas" class="form-label fw-semibold">Notas</label>
            <textarea class="form-control" id="editAhoNotas" name="notas" rows="2"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning">
            <i class="bi bi-save me-1"></i>Actualizar
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
