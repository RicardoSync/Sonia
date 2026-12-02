/**
 * Archivo: assets/js/modulos/ahorro/ahorro.js
 * Módulo: Ahorro
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Lógica frontend del módulo de Ahorro: métricas de lo que se debería tener ahorrado,
 * gráfica del saldo acumulado (últimos 12 meses), historial con filtros por fecha y tipo,
 * y registro/edición/eliminación de depósitos y retiros mediante `modal_crear.php` / `modal_editar.php`.
 */
(() => {
  'use strict';

  const ENDPOINT = SoniaApp.apiUrl('AhorroController.php');
  let tabla = null;
  let grafica = null;

  document.addEventListener('DOMContentLoaded', () => {
    const modalCrearEl = document.getElementById('modalCrearAhorro');
    const modalEditarEl = document.getElementById('modalEditarAhorro');
    const modalCrear = modalCrearEl ? new bootstrap.Modal(modalCrearEl) : null;
    const modalEditar = modalEditarEl ? new bootstrap.Modal(modalEditarEl) : null;

    inicializarTabla();
    recargarTodo();

    const abrirCrear = (tipo) => {
      const form = document.getElementById('formCrearAhorro');
      form?.reset();
      document.getElementById('crearAhoTipo').value = tipo;
      document.getElementById('crearAhoFecha').value = SoniaApp.hoyISO();
      actualizarTituloCrear(tipo);
      modalCrear?.show();
    };

    document.getElementById('btnAbrirDeposito')?.addEventListener('click', () => abrirCrear('deposito'));
    document.getElementById('btnAbrirRetiro')?.addEventListener('click', () => abrirCrear('retiro'));
    document.getElementById('crearAhoTipo')?.addEventListener('change', (e) => actualizarTituloCrear(e.target.value));
    modalCrearEl?.addEventListener('shown.bs.modal', () => document.getElementById('crearAhoMonto')?.focus());

    // Filtros
    document.getElementById('formFiltroAhorro')?.addEventListener('submit', (e) => {
      e.preventDefault();
      cargarMovimientos();
    });

    document.getElementById('btnLimpiarFiltroAhorro')?.addEventListener('click', () => {
      document.getElementById('ahoFechaInicio').value = '';
      document.getElementById('ahoFechaFin').value = '';
      document.getElementById('ahoFiltroTipo').value = '';
      cargarMovimientos();
    });

    // Guardar nuevo movimiento
    document.getElementById('formCrearAhorro')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      const fd = new FormData(form);
      fd.append('accion', 'crear');

      const json = await enviar(fd, 'No se pudo conectar con el servidor.');
      if (!json) return;

      form.reset();
      modalCrear?.hide();
      SoniaApp.toast('success', json.mensaje);
      recargarTodo();
    });

    // Actualizar movimiento
    document.getElementById('formEditarAhorro')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(e.currentTarget);
      fd.append('accion', 'actualizar');

      const json = await enviar(fd, 'Error al actualizar el movimiento.');
      if (!json) return;

      modalEditar?.hide();
      SoniaApp.toast('success', json.mensaje);
      recargarTodo();
    });

    // Acciones de la tabla
    document.querySelector('#tablaAhorro tbody')?.addEventListener('click', async (e) => {
      const btnEditar = e.target.closest('.btn-editar-ahorro');
      if (btnEditar) {
        await abrirModalEditar(btnEditar.dataset.id, modalEditar);
        return;
      }

      const btnEliminar = e.target.closest('.btn-eliminar-ahorro');
      if (btnEliminar) {
        const ok = await SoniaApp.confirmar(
          'Eliminar movimiento',
          '¿Deseas eliminar este movimiento? El saldo de ahorro se recalculará.',
          'Sí, eliminar'
        );
        if (!ok) return;

        const fd = new FormData();
        fd.append('accion', 'eliminar');
        fd.append('id', btnEliminar.dataset.id);
        const json = await enviar(fd, 'Error al eliminar el movimiento.');
        if (!json) return;

        SoniaApp.toast('success', json.mensaje);
        recargarTodo();
      }
    });
  });

  function actualizarTituloCrear(tipo) {
    const titulo = document.getElementById('tituloCrearAhorro');
    if (!titulo) return;
    titulo.innerHTML = tipo === 'retiro'
      ? '<i class="bi bi-box-arrow-up-right me-2"></i>Registrar retiro'
      : '<i class="bi bi-piggy-bank me-2"></i>Registrar ahorro';
  }

  async function enviar(fd, mensajeFallo) {
    try {
      const resp = await fetch(ENDPOINT, { method: 'POST', body: fd });
      const json = await resp.json();
      if (!json.ok) {
        SoniaApp.alertaError(json.mensaje);
        return null;
      }
      return json;
    } catch {
      SoniaApp.alertaError(mensajeFallo);
      return null;
    }
  }

  function recargarTodo() {
    cargarResumen();
    cargarMovimientos();
  }

  function inicializarTabla() {
    tabla = new DataTable('#tablaAhorro', {
      language: SoniaApp.idiomaDataTables,
      order: [[0, 'desc']],
      pageLength: 10,
      columns: [
        {
          data: 'fecha',
          render: (val, type) => (type === 'display' ? SoniaApp.fechaLatina(val) : val),
        },
        {
          data: 'tipo',
          render: (val) => (val === 'retiro'
            ? '<span class="badge text-bg-danger"><i class="bi bi-dash-circle me-1"></i>Retiro</span>'
            : '<span class="badge text-bg-success"><i class="bi bi-plus-circle me-1"></i>Depósito</span>'),
        },
        {
          data: null,
          render: (row) => {
            const concepto = row.concepto
              ? `<div class="fw-semibold">${SoniaApp.escapeHtml(row.concepto)}</div>`
              : '<div class="text-secondary">Sin concepto</div>';
            const notas = row.notas
              ? `<div class="small text-secondary">${SoniaApp.escapeHtml(row.notas)}</div>`
              : '';
            return concepto + notas;
          },
        },
        {
          data: null,
          className: 'text-end fw-semibold',
          render: (row, type) => {
            const signo = row.tipo === 'retiro' ? -1 : 1;
            const valor = signo * Number(row.monto || 0);
            if (type !== 'display') return valor;
            const clase = signo < 0 ? 'text-danger' : 'text-success';
            return `<span class="${clase}">${signo < 0 ? '−' : '+'}${SoniaApp.moneda(row.monto)}</span>`;
          },
        },
        {
          data: null,
          orderable: false,
          searchable: false,
          className: 'text-center',
          render: (row) => `
            <div class="btn-group btn-group-sm" role="group">
              <button type="button" class="btn btn-outline-warning btn-editar-ahorro" data-id="${row.id}" title="Editar">
                <i class="bi bi-pencil-square"></i>
              </button>
              <button type="button" class="btn btn-outline-danger btn-eliminar-ahorro" data-id="${row.id}" title="Eliminar">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          `,
        },
      ],
    });
  }

  async function cargarMovimientos() {
    const params = new URLSearchParams({
      accion: 'listar',
      fecha_inicio: document.getElementById('ahoFechaInicio')?.value || '',
      fecha_fin: document.getElementById('ahoFechaFin')?.value || '',
      tipo: document.getElementById('ahoFiltroTipo')?.value || '',
    });

    try {
      const resp = await fetch(`${ENDPOINT}?${params.toString()}`);
      const json = await resp.json();
      if (!json.ok) return;

      if (tabla) {
        tabla.clear();
        tabla.rows.add(json.data || []);
        tabla.draw();
      }

      const t = json.totales_filtro || {};
      document.getElementById('lblFiltroDepositos').textContent = SoniaApp.moneda(t.depositos || 0);
      document.getElementById('lblFiltroRetiros').textContent = SoniaApp.moneda(t.retiros || 0);
      document.getElementById('lblFiltroNeto').textContent = SoniaApp.moneda(t.neto || 0);
    } catch {
      SoniaApp.alertaError('No se pudo cargar el historial de ahorro.');
    }
  }

  async function cargarResumen() {
    try {
      const resp = await fetch(`${ENDPOINT}?accion=resumen`);
      const json = await resp.json();
      if (!json.ok) return;

      const r = json.resumen || {};
      document.getElementById('kpiAhorroSaldo').textContent = SoniaApp.moneda(r.saldo || 0);
      document.getElementById('kpiAhorroUltimo').textContent = r.ultima_fecha ? SoniaApp.fechaLatina(r.ultima_fecha) : '—';
      document.getElementById('kpiAhorroMes').textContent = SoniaApp.moneda(r.neto_mes || 0);
      document.getElementById('kpiAhorroPromedio').textContent = SoniaApp.moneda(r.promedio_mensual || 0);
      document.getElementById('kpiAhorroMovimientos').textContent = r.movimientos || 0;
      document.getElementById('kpiAhorroRetirado').textContent = SoniaApp.moneda(r.total_retirado || 0);
      document.getElementById('kpiAhorroDepositado').textContent = SoniaApp.moneda(r.total_depositado || 0);

      renderizarGrafica(json.serie || []);
    } catch {
      SoniaApp.alertaError('No se pudo cargar el resumen de ahorro.');
    }
  }

  function renderizarGrafica(serie) {
    const canvas = document.getElementById('graficaAhorro');
    if (!canvas || typeof Chart === 'undefined') return;

    const esOscuro = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    const colorTexto = esOscuro ? '#93a7a2' : '#52635f';
    const colorGrid = esOscuro ? 'rgba(255,255,255,0.08)' : 'rgba(18,33,30,0.08)';
    const colorLinea = esOscuro ? 'rgba(60, 194, 140, 1)' : 'rgba(30, 158, 110, 1)';
    const colorRelleno = esOscuro ? 'rgba(60, 194, 140, 0.15)' : 'rgba(30, 158, 110, 0.12)';
    const fuente = { family: "'Manrope', sans-serif", size: 12, weight: '600' };

    if (grafica) grafica.destroy();

    grafica = new Chart(canvas.getContext('2d'), {
      type: 'line',
      data: {
        labels: serie.map((s) => s.etiqueta),
        datasets: [
          {
            label: 'Deberías tener',
            data: serie.map((s) => Number(s.saldo || 0)),
            borderColor: colorLinea,
            backgroundColor: colorRelleno,
            fill: true,
            tension: 0.3,
            pointRadius: 3,
            pointHoverRadius: 5,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: (ctx) => `Saldo: ${SoniaApp.moneda(ctx.parsed.y || 0)}`,
              afterLabel: (ctx) => {
                const s = serie[ctx.dataIndex] || {};
                const lineas = [];
                if (Number(s.depositos)) lineas.push(`+ ${SoniaApp.moneda(s.depositos)} depositado`);
                if (Number(s.retiros)) lineas.push(`− ${SoniaApp.moneda(s.retiros)} retirado`);
                return lineas;
              },
            },
          },
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { color: colorTexto, font: fuente },
          },
          y: {
            beginAtZero: true,
            grid: { color: colorGrid },
            ticks: {
              color: colorTexto,
              callback: (val) => SoniaApp.moneda(val),
              font: { family: "'Manrope', sans-serif", size: 11 },
            },
          },
        },
      },
    });
  }

  async function abrirModalEditar(id, modalEditar) {
    try {
      const resp = await fetch(`${ENDPOINT}?accion=obtener&id=${encodeURIComponent(id)}`);
      const json = await resp.json();
      if (!json.ok || !json.data) {
        SoniaApp.alertaError(json.mensaje || 'Movimiento no encontrado.');
        return;
      }

      const m = json.data;
      document.getElementById('editAhoId').value = m.id;
      document.getElementById('editAhoTipo').value = m.tipo || 'deposito';
      document.getElementById('editAhoFecha').value = m.fecha || '';
      document.getElementById('editAhoMonto').value = Number(m.monto || 0).toFixed(2);
      document.getElementById('editAhoConcepto').value = m.concepto || '';
      document.getElementById('editAhoNotas').value = m.notas || '';

      modalEditar?.show();
    } catch {
      SoniaApp.alertaError('Error al obtener el movimiento.');
    }
  }
})();
