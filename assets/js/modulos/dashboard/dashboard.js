/**
 * Archivo: assets/js/modulos/dashboard/dashboard.js
 * Módulo: Tablero General (Dashboard)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Consulta indicadores clave, distribución por estado y presupuestos recientes
 * aplicando filtros dinámicos por rango de fechas.
 */
(() => {
  'use strict';

  const ENDPOINT = SoniaApp.apiUrl('PresupuestoController.php');

  document.addEventListener('DOMContentLoaded', () => {
    cargarDashboard();

    document.getElementById('formFiltroDashboard')?.addEventListener('submit', (e) => {
      e.preventDefault();
      cargarDashboard();
    });

    document.getElementById('btnDashHoy')?.addEventListener('click', () => {
      const hoy = SoniaApp.hoyISO();
      document.getElementById('dashFechaInicio').value = hoy;
      document.getElementById('dashFechaFin').value = hoy;
      cargarDashboard();
    });

    document.getElementById('btnDashMes')?.addEventListener('click', () => {
      const mes = SoniaApp.rangoMesActual();
      document.getElementById('dashFechaInicio').value = mes.inicio;
      document.getElementById('dashFechaFin').value = mes.fin;
      cargarDashboard();
    });

    document.getElementById('btnDashLimpiar')?.addEventListener('click', () => {
      document.getElementById('dashFechaInicio').value = '';
      document.getElementById('dashFechaFin').value = '';
      cargarDashboard();
    });
  });

  async function cargarDashboard() {
    const fechaInicio = document.getElementById('dashFechaInicio')?.value || '';
    const fechaFin = document.getElementById('dashFechaFin')?.value || '';

    const params = new URLSearchParams({
      accion: 'listar',
      fecha_inicio: fechaInicio,
      fecha_fin: fechaFin,
      limite: '10',
    });

    try {
      const resp = await fetch(`${ENDPOINT}?${params.toString()}`);
      const json = await resp.json();
      if (!json.ok) return;

      renderizarKPIs(json.metricas || {});
      renderizarTablaRecientes(json.data || []);
    } catch {
      SoniaApp.alertaError('No se pudieron cargar los indicadores del tablero.');
    }
  }

  function renderizarKPIs(m) {
    const totalPres = Number(m.total_presupuestos || 0);
    const cantExito = Number(m.cant_aprobados || 0) + Number(m.cant_pagados || 0);
    const montoExito = Number(m.monto_aprobados || 0) + Number(m.monto_pagados || 0);

    document.getElementById('kpiMontoTotal').textContent = SoniaApp.moneda(m.monto_total_cotizado || 0);
    document.getElementById('kpiTotalPresupuestos').textContent = String(totalPres);
    document.getElementById('kpiPendientes').textContent = String(m.cant_pendientes || 0);
    document.getElementById('kpiMontoPendientes').textContent = SoniaApp.moneda(m.monto_pendientes || 0);
    document.getElementById('kpiAprobadosPagados').textContent = String(cantExito);
    document.getElementById('kpiMontoExito').textContent = SoniaApp.moneda(montoExito);
    document.getElementById('kpiTotalClientes').textContent = String(m.total_clientes || 0);
    document.getElementById('kpiTotalProductos').textContent = String(m.total_productos || 0);

    // Barras de distribución
    const pct = (cant) => (totalPres > 0 ? Math.round((Number(cant || 0) / totalPres) * 100) : 0);

    document.getElementById('lblDistPendientes').textContent = `${m.cant_pendientes || 0} (${SoniaApp.moneda(m.monto_pendientes || 0)})`;
    document.getElementById('barPendientes').style.width = `${pct(m.cant_pendientes)}%`;

    document.getElementById('lblDistAprobados').textContent = `${m.cant_aprobados || 0} (${SoniaApp.moneda(m.monto_aprobados || 0)})`;
    document.getElementById('barAprobados').style.width = `${pct(m.cant_aprobados)}%`;

    document.getElementById('lblDistPagados').textContent = `${m.cant_pagados || 0} (${SoniaApp.moneda(m.monto_pagados || 0)})`;
    document.getElementById('barPagados').style.width = `${pct(m.cant_pagados)}%`;

    document.getElementById('lblDistRechazados').textContent = `${m.cant_rechazados || 0} (${SoniaApp.moneda(m.monto_rechazados || 0)})`;
    document.getElementById('barRechazados').style.width = `${pct(m.cant_rechazados)}%`;
  }

  function renderizarTablaRecientes(lista) {
    const tbody = document.getElementById('tbodyRecientesDashboard');
    if (!tbody) return;

    if (!lista.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="6" class="text-center py-4 text-secondary">
            No se encontraron presupuestos en el periodo seleccionado.
          </td>
        </tr>`;
      return;
    }

    tbody.innerHTML = lista
      .map((p) => {
        const urlPdfVer = `${ENDPOINT}?accion=pdf&id=${encodeURIComponent(p.id)}`;
        const urlPdfDesc = `${ENDPOINT}?accion=pdf&id=${encodeURIComponent(p.id)}&descargar=1`;

        return `
          <tr>
            <td class="fw-bold text-primary">${SoniaApp.escapeHtml(p.folio)}</td>
            <td>${SoniaApp.escapeHtml(p.cliente_nombre)}</td>
            <td>${SoniaApp.fechaLatina(p.fecha)}</td>
            <td>${SoniaApp.badgeEstado(p.estado)}</td>
            <td class="text-end fw-semibold">${SoniaApp.moneda(p.total)}</td>
            <td class="text-center">
              <div class="btn-group btn-group-sm">
                <a href="${urlPdfVer}" target="_blank" class="btn btn-outline-danger" title="Ver PDF">
                  <i class="bi bi-file-earmark-pdf"></i>
                </a>
                <a href="${urlPdfDesc}" class="btn btn-outline-primary" title="Descargar PDF">
                  <i class="bi bi-download"></i>
                </a>
              </div>
            </td>
          </tr>`;
      })
      .join('');
  }
})();

