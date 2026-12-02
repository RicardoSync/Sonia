<?php
/**
 * Archivo: View/Ahorro/modal_crear.php
 * Tipo: View Modal (Registro de Movimiento de Ahorro)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal Bootstrap 5 / AdminLTE 4 para registrar un depósito o retiro de ahorro.
 */
?>
<div class="modal fade" id="modalCrearAhorro" tabindex="-1" aria-labelledby="tituloCrearAhorro" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formCrearAhorro" autocomplete="off">
        <div class="modal-header text-bg-primary">
          <h5 class="modal-title" id="tituloCrearAhorro">
            <i class="bi bi-piggy-bank me-2"></i>Registrar ahorro
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3 mb-3">
            <div class="col-6">
              <label for="crearAhoTipo" class="form-label fw-semibold">Tipo <span class="text-danger">*</span></label>
              <select class="form-select" id="crearAhoTipo" name="tipo" required>
                <option value="deposito">Depósito (guardé)</option>
                <option value="retiro">Retiro (saqué)</option>
              </select>
            </div>
            <div class="col-6">
              <label for="crearAhoFecha" class="form-label fw-semibold">Fecha <span class="text-danger">*</span></label>
              <input type="date" class="form-control" id="crearAhoFecha" name="fecha" required />
            </div>
          </div>

          <div class="mb-3">
            <label for="crearAhoMonto" class="form-label fw-semibold">Monto ($) <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text">$</span>
              <input
                type="number"
                step="0.01"
                min="0.01"
                class="form-control text-end"
                id="crearAhoMonto"
                name="monto"
                placeholder="0.00"
                required
              />
            </div>
          </div>

          <div class="mb-3">
            <label for="crearAhoConcepto" class="form-label fw-semibold">Concepto</label>
            <input
              type="text"
              class="form-control"
              id="crearAhoConcepto"
              name="concepto"
              maxlength="150"
              placeholder="Ej. Quincena, Aguinaldo, Fondo de emergencia"
            />
          </div>

          <div class="mb-1">
            <label for="crearAhoNotas" class="form-label fw-semibold">Notas</label>
            <textarea class="form-control" id="crearAhoNotas" name="notas" rows="2" placeholder="Dónde lo guardaste, para qué es..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>Guardar
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
