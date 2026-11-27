/**
 * Archivo: assets/js/modulos/dashboard/dashboard.js
 * Módulo: Tablero General (Dashboard con Gráfica de Últimos 3 Meses)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 */
(() => {
  'use strict';

  const ENDPOINT = SoniaApp.apiUrl('PresupuestoController.php');
  let grafica3Meses = null;

  document.addEventListener('DOMContentLoaded', () => {
    cargarDashboard();
  });

  async function cargarDashboard() {
    const params = new URLSearchParams({
      accion: 'listar',
      limite: '10',
      incluir_estadisticas: '1',
    });

    try {
      const resp = await fetch(`${ENDPOINT}?${params.toString()}`);
      const json = await resp.json();
      if (!json.ok) return;

      renderizarKPIs(json.metricas || {});
      renderizarGrafica3Meses(json.estadisticas_3m || []);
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

  function renderizarGrafica3Meses(serie) {
    const canvas = document.getElementById('graficaUltimos3Meses');
    if (!canvas || typeof Chart === 'undefined') return;

    const esOscuro = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    const colorTexto = esOscuro ? '#93a7a2' : '#52635f';
    const colorGrid = esOscuro ? 'rgba(255,255,255,0.08)' : 'rgba(18,33,30,0.08)';

    const labels = serie.map((item) => item.etiqueta);
    const cotizado = serie.map((item) => Number(item.monto_cotizado || 0));
    const aprobadoPagado = serie.map((item) => Number(item.monto_aprobado_pagado || 0));
    const cobrado = serie.map((item) => Number(item.monto_cobrado || 0));

    if (grafica3Meses) {
      grafica3Meses.destroy();
    }

    grafica3Meses = new Chart(canvas.getContext('2d'), {
      type: 'bar',
      data: {
        labels,
        datasets: [
          {
            label: 'Cotizado',
            data: cotizado,
            backgroundColor: esOscuro ? 'rgba(45, 212, 191, 0.78)' : 'rgba(15, 118, 110, 0.85)',
            borderRadius: 6,
            maxBarThickness: 36,
          },
          {
            label: 'Aprobado / Pagado',
            data: aprobadoPagado,
            backgroundColor: esOscuro ? 'rgba(74, 222, 128, 0.78)' : 'rgba(21, 128, 61, 0.85)',
            borderRadius: 6,
            maxBarThickness: 36,
          },
          {
            label: 'Cobrado en abonos',
            data: cobrado,
            backgroundColor: esOscuro ? 'rgba(148, 163, 184, 0.72)' : 'rgba(18, 33, 30, 0.78)',
            borderRadius: 6,
            maxBarThickness: 36,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              color: colorTexto,
              usePointStyle: true,
              boxWidth: 8,
              padding: 16,
              font: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: '600' },
            },
          },
          tooltip: {
            callbacks: {
              label: (ctx) => `${ctx.dataset.label}: ${SoniaApp.moneda(ctx.parsed.y || 0)}`,
            },
          },
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: {
              color: colorTexto,
              font: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: '600' },
            },
          },
          y: {
            beginAtZero: true,
            grid: { color: colorGrid },
            ticks: {
              color: colorTexto,
              callback: (val) => SoniaApp.moneda(val),
              font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 },
            },
          },
        },
      },
    });
  }

  function renderizarTablaRecientes(lista) {
    const tbody = document.getElementById('tbodyRecientesDashboard');
    if (!tbody) return;

    if (!lista.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="6" class="text-center py-4 text-secondary">
            No se encontraron presupuestos registrados.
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
