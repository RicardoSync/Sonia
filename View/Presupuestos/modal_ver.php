<?php
/**
 * Archivo: View/Presupuestos/modal_ver.php
 * Tipo: View Modal (Vista Previa Ejecutiva de Presupuesto)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modal inspirado en la plantilla Invoice de AdminLTE 4 (`/dist/pages/invoice.html`)
 * para inspeccionar todas las partidas de un presupuesto y abrir o descargar su PDF.
 */
?>
<div class="modal fade" id="modalVerPresupuesto" tabindex="-1" aria-labelledby="tituloVerPresupuesto" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-semibold" id="tituloVerPresupuesto">
          <i class="bi bi-file-earmark-text me-2 text-primary"></i>Detalle del Presupuesto
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body p-4">
        <div class="row mb-4 pb-3 border-bottom align-items-center">
          <div class="col-sm-7">
            <h4 class="h5 mb-1 fw-bold text-primary" id="verEmpNombre">Empresa</h4>
            <p class="text-secondary small mb-0" id="verEmpDatos"></p>
          </div>
          <div class="col-sm-5 text-sm-end mt-3 mt-sm-0">
            <div class="fs-5 fw-bold" id="verFolio">PRES-000</div>
            <div id="verEstadoBadge" class="my-1"></div>
            <div class="small text-secondary" id="verFechas"></div>
          </div>
        </div>

        <div class="p-3 rounded bg-body-tertiary border mb-3">
          <div class="small text-uppercase fw-bold text-primary mb-1">Cliente</div>
          <div class="fw-semibold" id="verClienteNombre"></div>
          <div class="small text-secondary" id="verClienteContacto"></div>
        </div>

        <div class="table-responsive mb-3">
          <table class="table table-sm table-bordered align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="text-center" style="width: 50px;">#</th>
                <th class="text-center" style="width: 75px;">Cant.</th>
                <th>Descripción / Concepto</th>
                <th class="text-end" style="width: 120px;">P. Unitario</th>
                <th class="text-end" style="width: 120px;">Importe</th>
              </tr>
            </thead>
            <tbody id="verTbodyDetalles"></tbody>
          </table>
        </div>

        <div class="row justify-content-between align-items-start">
          <div class="col-md-7 mb-2 mb-md-0">
            <div id="verBloqueObservaciones" class="p-2 border-start border-4 border-primary bg-body-tertiary rounded small d-none">
              <strong class="d-block mb-1">Observaciones:</strong>
              <span id="verObservacionesTexto"></span>
            </div>
          </div>
          <div class="col-md-5">
            <dl class="row mb-0">
              <dt class="col-6 text-secondary fw-normal">Subtotal:</dt>
              <dd class="col-6 text-end mb-1 fw-semibold" id="verSubtotal">$0.00</dd>
              <dt class="col-6 text-secondary fw-normal d-none" id="verDescuentoLbl">Descuento:</dt>
              <dd class="col-6 text-end mb-1 fw-semibold text-danger d-none" id="verDescuento">-$0.00</dd>
              <dt class="col-6 text-secondary fw-normal">Impuesto (IVA):</dt>
              <dd class="col-6 text-end mb-2 fw-semibold" id="verImpuesto">$0.00</dd>
              <dt class="col-6 border-top pt-2 fs-5 fw-bold text-primary">Total:</dt>
              <dd class="col-6 border-top pt-2 text-end fs-5 fw-bold text-primary mb-0" id="verTotal">$0.00</dd>
            </dl>
          </div>
        </div>
      </div>
      <div class="modal-footer justify-content-between">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
        <div class="d-flex gap-2">
          <a href="#" target="_blank" id="btnVerAbrirPdf" class="btn btn-danger">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i>Ver PDF
          </a>
          <a href="#" id="btnVerDescargarPdf" class="btn btn-primary">
            <i class="bi bi-download me-1"></i>Descargar PDF
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

