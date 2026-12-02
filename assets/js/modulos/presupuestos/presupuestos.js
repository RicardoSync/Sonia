/**
 * Archivo: assets/js/modulos/presupuestos/presupuestos.js
 * Módulo: Presupuestos
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Lógica integral del módulo de Presupuestos:
 * - Listado DataTables con filtros por rango de fechas y estado.
 * - Captura maestro-detalle en `modal_crear.php` y `modal_editar.php`.
 * - Inserción rápida desde el catálogo de Productos/Servicios o conceptos libres.
 * - Cálculo reactivo de importes por línea, Subtotal, descuento general (% o $), IVA (0%, 8%, 16% o manual) y Total.
 * - Cambio rápido de estado, duplicación de cotización, vista previa y emisión de PDF.
 */
(() => {
  'use strict';

  const ENDPOINT = SoniaApp.apiUrl('PresupuestoController.php');
  const ENDPOINT_PAGOS = SoniaApp.apiUrl('PagoPresupuestoController.php');
  let tabla = null;
  let catalogoProductos = [];
  let catalogoClientes = [];
  let presupuestosCache = [];
  let presupuestoActivoPago = null;

  document.addEventListener('DOMContentLoaded', async () => {
    const modalCrearEl = document.getElementById('modalCrearPresupuesto');
    const modalEditarEl = document.getElementById('modalEditarPresupuesto');
    const modalVerEl = document.getElementById('modalVerPresupuesto');
    const modalPagoEl = document.getElementById('modalRegistrarPago');

    const modalCrear = modalCrearEl ? new bootstrap.Modal(modalCrearEl) : null;
    const modalEditar = modalEditarEl ? new bootstrap.Modal(modalEditarEl) : null;
    const modalVer = modalVerEl ? new bootstrap.Modal(modalVerEl) : null;
    const modalPago = modalPagoEl ? new bootstrap.Modal(modalPagoEl) : null;

    // Leer parámetros iniciales de URL (ej. ?estado=pendiente o ?nuevo=1)
    const query = new URLSearchParams(window.location.search);
    if (query.get('estado')) {
      const selEst = document.getElementById('presFiltroEstado');
      if (selEst) selEst.value = query.get('estado');
    }

    inicializarTabla();
    await cargarPresupuestos();

    if (query.get('nuevo') === '1') {
      await abrirModalCrear(modalCrear);
    }

    // Eventos de barra de filtros
    document.getElementById('formFiltroPresupuestos')?.addEventListener('submit', (e) => {
      e.preventDefault();
      cargarPresupuestos();
    });

    document.getElementById('btnPresMesActual')?.addEventListener('click', () => {
      const mes = SoniaApp.rangoMesActual();
      document.getElementById('presFechaInicio').value = mes.inicio;
      document.getElementById('presFechaFin').value = mes.fin;
      cargarPresupuestos();
    });

    document.getElementById('btnLimpiarFiltroPres')?.addEventListener('click', () => {
      document.getElementById('presFechaInicio').value = '';
      document.getElementById('presFechaFin').value = '';
      document.getElementById('presFiltroEstado').value = '';
      cargarPresupuestos();
    });

    // Botón abrir Nuevo Presupuesto
    document.getElementById('btnAbrirNuevoPresupuesto')?.addEventListener('click', () => {
      abrirModalCrear(modalCrear);
    });

    // Controles de partidas e impuestos para Modal Crear
    configurarEventosPartidas('crear');
    // Controles de partidas e impuestos para Modal Editar
    configurarEventosPartidas('editar');

    // Guardar nuevo presupuesto
    document.getElementById('formCrearPresupuesto')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      await guardarPresupuesto('crear', modalCrear);
    });

    // Actualizar presupuesto existente
    document.getElementById('formEditarPresupuesto')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      await guardarPresupuesto('editar', modalEditar);
    });

    // Delegación de eventos en la tabla de presupuestos
    const tbody = document.querySelector('#tablaPresupuestos tbody');
    tbody?.addEventListener('click', async (e) => {
      const btnPagar = e.target.closest('.btn-pagar-pres');
      if (btnPagar) {
        abrirModalPagoPres(Number.parseInt(btnPagar.dataset.id || '0', 10), modalPago);
        return;
      }

      const btnVer = e.target.closest('.btn-ver-pres');
      if (btnVer) {
        await abrirModalVer(btnVer.dataset.id, modalVer);
        return;
      }

      const btnEditar = e.target.closest('.btn-editar-pres');
      if (btnEditar) {
        await abrirModalEditar(btnEditar.dataset.id, modalEditar);
        return;
      }

      const btnDuplicar = e.target.closest('.btn-duplicar-pres');
      if (btnDuplicar) {
        const folio = btnDuplicar.dataset.folio || '';
        const confirmar = await SoniaApp.confirmar(
          'Duplicar presupuesto',
          `Se creará una copia de "${folio}" con nuevo folio consecutivo y fecha de hoy.`,
          'Sí, duplicar'
        );
        if (!confirmar) return;
        await duplicarPresupuesto(btnDuplicar.dataset.id);
        return;
      }

      const btnEliminar = e.target.closest('.btn-eliminar-pres');
      if (btnEliminar) {
        const folio = btnEliminar.dataset.folio || '';
        const confirmar = await SoniaApp.confirmar(
          'Eliminar presupuesto',
          `¿Seguro que deseas eliminar permanentemente el presupuesto "${folio}"?`,
          'Sí, eliminar'
        );
        if (!confirmar) return;
        await eliminarPresupuesto(btnEliminar.dataset.id);
      }
    });

    // Cambio rápido de estado directo en la tabla
    tbody?.addEventListener('change', async (e) => {
      const selectEstado = e.target.closest('.select-estado-rapido');
      if (!selectEstado) return;
      await cambiarEstadoRapido(selectEstado.dataset.id, selectEstado.value);
    });

    // Eventos del modal de pagos
    document.getElementById('btnLiquidarTotalPago')?.addEventListener('click', () => {
      if (!presupuestoActivoPago) return;
      const inputMonto = document.getElementById('pagoMonto');
      if (inputMonto) {
        inputMonto.value = Number(presupuestoActivoPago.saldo_restante || 0).toFixed(2);
        actualizarPreviewSaldoPres();
      }
    });

    document.getElementById('pagoMonto')?.addEventListener('input', actualizarPreviewSaldoPres);

    document.getElementById('formRegistrarPago')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      await registrarPagoPres(modalPago);
    });
  });

  function inicializarTabla() {
    tabla = new DataTable('#tablaPresupuestos', {
      language: SoniaApp.idiomaDataTables,
      order: [[2, 'desc'], [0, 'desc']],
      pageLength: 10,
      columns: [
        {
          data: 'folio',
          render: (val, type, row) => `
            <a href="#" class="fw-bold text-primary text-decoration-none btn-ver-pres" data-id="${row.id}">
              ${SoniaApp.escapeHtml(val)}
            </a>`,
        },
        {
          data: null,
          render: (row) => `
            <div class="fw-semibold">${SoniaApp.escapeHtml(row.cliente_nombre)}</div>
            <div class="small text-secondary"><i class="bi bi-telephone me-1"></i>${SoniaApp.escapeHtml(row.cliente_telefono || '')}</div>
          `,
        },
        {
          data: 'fecha',
          render: (val, type) => (type === 'sort' ? val : SoniaApp.fechaLatina(val)),
        },
        {
          data: null,
          render: (row) => `
            <div>${SoniaApp.fechaLatina(row.fecha_vencimiento)}</div>
            <small class="text-secondary">${row.validez_dias} días</small>
          `,
        },
        {
          data: 'subtotal',
          className: 'text-end',
          render: (val) => SoniaApp.moneda(val),
        },
        {
          data: 'impuesto',
          className: 'text-end text-secondary',
          render: (val) => SoniaApp.moneda(val),
        },
        {
          data: 'total',
          className: 'text-end fw-bold',
          render: (val) => SoniaApp.moneda(val),
        },
        {
          data: 'estado',
          className: 'text-center',
          render: (val, type, row) => {
            if (type !== 'display') return val;
            const clasesBorde = {
              pendiente: 'border-warning text-warning-emphasis bg-warning-subtle',
              aprobado: 'border-success text-success-emphasis bg-success-subtle',
              pagado: 'border-primary text-primary-emphasis bg-primary-subtle',
              rechazado: 'border-danger text-danger-emphasis bg-danger-subtle',
            };
            const estilo = clasesBorde[val] || '';
            return `
              <select
                class="form-select form-select-sm fw-semibold select-estado-rapido ${estilo}"
                data-id="${row.id}"
                aria-label="Cambiar estado"
              >
                <option value="pendiente" ${val === 'pendiente' ? 'selected' : ''}>Pendiente</option>
                <option value="aprobado" ${val === 'aprobado' ? 'selected' : ''}>Aprobado</option>
                <option value="pagado" ${val === 'pagado' ? 'selected' : ''}>Pagado</option>
                <option value="rechazado" ${val === 'rechazado' ? 'selected' : ''}>Rechazado</option>
              </select>`;
          },
        },
        {
          data: null,
          orderable: false,
          searchable: false,
          className: 'text-center',
          render: (row) => {
            const urlPdfInline = `${ENDPOINT}?accion=pdf&id=${encodeURIComponent(row.id)}`;
            const urlPdfDownload = `${ENDPOINT}?accion=pdf&id=${encodeURIComponent(row.id)}&descargar=1`;
            const puedePagar = String(row.estado).toLowerCase() === 'aprobado' && Number(row.saldo_restante || 0) > 0;
            const btnPagar = puedePagar
              ? `<button type="button" class="btn btn-success btn-pagar-pres" data-id="${row.id}" title="Registrar pago">
                   <i class="bi bi-cash-coin"></i>
                 </button>`
              : '';

            return `
              <div class="btn-group btn-group-sm" role="group">
                ${btnPagar}
                <button type="button" class="btn btn-outline-info btn-ver-pres" data-id="${row.id}" title="Ver detalle">
                  <i class="bi bi-eye"></i>
                </button>
                <a href="${urlPdfInline}" target="_blank" class="btn btn-outline-danger" title="Abrir PDF">
                  <i class="bi bi-file-earmark-pdf-fill"></i>
                </a>
                <a href="${urlPdfDownload}" class="btn btn-outline-primary" title="Descargar PDF">
                  <i class="bi bi-download"></i>
                </a>
                <button type="button" class="btn btn-outline-warning btn-editar-pres" data-id="${row.id}" title="Editar">
                  <i class="bi bi-pencil-square"></i>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-duplicar-pres" data-id="${row.id}" data-folio="${SoniaApp.escapeHtml(row.folio)}" title="Duplicar">
                  <i class="bi bi-copy"></i>
                </button>
                <button type="button" class="btn btn-outline-danger btn-eliminar-pres" data-id="${row.id}" data-folio="${SoniaApp.escapeHtml(row.folio)}" title="Eliminar">
                  <i class="bi bi-trash"></i>
                </button>
              </div>`;
          },
        },
      ],
    });
  }

  async function cargarPresupuestos() {
    const params = new URLSearchParams({
      accion: 'listar',
      fecha_inicio: document.getElementById('presFechaInicio')?.value || '',
      fecha_fin: document.getElementById('presFechaFin')?.value || '',
      estado: document.getElementById('presFiltroEstado')?.value || '',
    });

    try {
      const resp = await fetch(`${ENDPOINT}?${params.toString()}`);
      const json = await resp.json();

      if (!json.ok) return;

      presupuestosCache = json.data || [];

      if (tabla) {
        tabla.clear();
        tabla.rows.add(presupuestosCache);
        tabla.draw();
      }

      const m = json.metricas || {};
      const aprobadosMasPagados = Number(m.monto_aprobados || 0) + Number(m.monto_pagados || 0);
      document.getElementById('resumenCantTotal').textContent = String((json.data || []).length);
      document.getElementById('resumenMontoTotal').textContent = SoniaApp.moneda(m.monto_total_cotizado || 0);
      document.getElementById('resumenMontoPendiente').textContent = SoniaApp.moneda(m.monto_pendientes || 0);
      document.getElementById('resumenMontoAprobado').textContent = SoniaApp.moneda(aprobadosMasPagados);
    } catch {
      SoniaApp.alertaError('No se pudo cargar la lista de presupuestos.');
    }
  }

  async function sincronizarCatalogos() {
    const resp = await fetch(`${ENDPOINT}?accion=catalogos`);
    const json = await resp.json();
    if (json.ok) {
      catalogoClientes = json.clientes || [];
      catalogoProductos = json.productos || [];
    }
    return json;
  }

  function poblarSelectoresCatalogo(modo, clienteSeleccionado = '') {
    const pref = modo === 'crear' ? 'crear' : 'edit';
    const selCliente = document.getElementById(`${pref}PresCliente`);
    const selProd = document.getElementById(`${pref}SelectorProducto`);

    if (selCliente) {
      selCliente.innerHTML = '<option value="">Selecciona un cliente...</option>' +
        catalogoClientes
          .map((c) => `<option value="${c.id}" ${String(c.id) === String(clienteSeleccionado) ? 'selected' : ''}>${SoniaApp.escapeHtml(c.nombre)} (${SoniaApp.escapeHtml(c.telefono)})</option>`)
          .join('');
    }

    if (selProd) {
      selProd.innerHTML = '<option value="">-- Selecciona un producto o servicio del catálogo --</option>' +
        catalogoProductos
          .map((p) => `<option value="${p.id}">[${SoniaApp.escapeHtml(p.codigo)}] ${SoniaApp.escapeHtml(p.nombre)} — ${SoniaApp.moneda(p.precio)}</option>`)
          .join('');
    }
  }

  function configurarEventosPartidas(modo) {
    const esCrear = modo === 'crear';
    const sufijoBtn = esCrear ? 'Crear' : 'Editar';
    const pref = esCrear ? 'crear' : 'edit';

    const tbody = document.getElementById(`tbodyItems${sufijoBtn}`);
    const selCatalogo = document.getElementById(`${pref}SelectorProducto`);
    const inputCantCat = document.getElementById(`${pref}CantCatalogo`);
    const selTipoIva = document.getElementById(`${pref}TipoIva`);
    const inputImpuesto = document.getElementById(`${pref}InputImpuesto`);

    // Insertar ítem desde catálogo
    document.getElementById(`btnAgregarDeCatalogo${sufijoBtn}`)?.addEventListener('click', () => {
      const idProd = Number.parseInt(selCatalogo?.value || '0', 10);
      if (!idProd) {
        SoniaApp.toast('info', 'Selecciona primero un concepto del catálogo.');
        return;
      }

      const prod = catalogoProductos.find((p) => Number(p.id) === idProd);
      if (!prod) return;

      const cant = Math.max(1, Number.parseInt(inputCantCat?.value || '1', 10));
      const textoDesc = prod.descripcion
        ? `${prod.nombre} - ${prod.descripcion}`
        : prod.nombre;

      agregarFilaDetalle(modo, {
        producto_id: prod.id,
        cantidad: cant,
        descripcion: textoDesc,
        precio_unitario: Number(prod.precio || 0),
      });

      selCatalogo.value = '';
      if (inputCantCat) inputCantCat.value = '1';
      recalcularTotales(modo);
    });

    // Agregar fila vacía para concepto libre
    document.getElementById(`btnAgregarLibre${sufijoBtn}`)?.addEventListener('click', () => {
      agregarFilaDetalle(modo, {
        producto_id: null,
        cantidad: 1,
        descripcion: '',
        precio_unitario: 0,
      });
      recalcularTotales(modo);
    });

    // Eventos de cambio en filas (cantidad, precio o botón quitar)
    tbody?.addEventListener('input', (e) => {
      if (e.target.matches('.input-item-cantidad, .input-item-precio')) {
        recalcularTotales(modo);
      }
    });

    tbody?.addEventListener('click', (e) => {
      const btnQuitar = e.target.closest('.btn-quitar-fila');
      if (!btnQuitar) return;
      const filas = tbody.querySelectorAll('tr.item-row-presupuesto');
      if (filas.length <= 1) {
        SoniaApp.toast('warning', 'El presupuesto requiere al menos una partida.');
        return;
      }
      btnQuitar.closest('tr')?.remove();
      recalcularTotales(modo);
    });

    // Eventos de IVA
    selTipoIva?.addEventListener('change', () => {
      if (inputImpuesto) {
        inputImpuesto.readOnly = selTipoIva.value !== 'manual';
      }
      recalcularTotales(modo);
    });

    // Eventos de descuento general
    document.getElementById(`${pref}DescuentoValor`)?.addEventListener('input', () => recalcularTotales(modo));
    document.getElementById(`${pref}DescuentoTipo`)?.addEventListener('change', () => recalcularTotales(modo));

    inputImpuesto?.addEventListener('input', () => {
      recalcularTotales(modo);
    });
  }

  function agregarFilaDetalle(modo, item = {}) {
    const sufijo = modo === 'crear' ? 'Crear' : 'Editar';
    const tbody = document.getElementById(`tbodyItems${sufijo}`);
    if (!tbody) return;

    const cant = Math.max(1, Number.parseInt(item.cantidad ?? 1, 10) || 1);
    const precio = Number.parseFloat(item.precio_unitario ?? 0) || 0;
    const importe = cant * precio;
    const prodId = item.producto_id ? String(item.producto_id) : '';

    const tr = document.createElement('tr');
    tr.className = 'item-row-presupuesto';
    tr.innerHTML = `
      <td>
        <input type="hidden" class="input-item-producto-id" value="${SoniaApp.escapeHtml(prodId)}" />
        <input
          type="number"
          min="1"
          step="1"
          class="form-control form-control-sm text-center input-item-cantidad"
          value="${cant}"
          required
        />
      </td>
      <td>
        <input
          type="text"
          class="form-control form-control-sm input-item-descripcion"
          placeholder="Describe el servicio, equipo o concepto..."
          value="${SoniaApp.escapeHtml(item.descripcion || '')}"
          required
        />
      </td>
      <td>
        <div class="input-group input-group-sm">
          <span class="input-group-text">$</span>
          <input
            type="number"
            min="0"
            step="0.01"
            class="form-control text-end input-item-precio"
            value="${precio.toFixed(2)}"
            required
          />
        </div>
      </td>
      <td class="text-end fw-semibold lbl-item-importe">${SoniaApp.moneda(importe)}</td>
      <td class="text-center">
        <button type="button" class="btn btn-sm btn-outline-danger btn-quitar-fila" title="Quitar partida">
          <i class="bi bi-x-lg"></i>
        </button>
      </td>
    `;
    tbody.appendChild(tr);
  }

  function recalcularTotales(modo) {
    const esCrear = modo === 'crear';
    const sufijo = esCrear ? 'Crear' : 'Editar';
    const pref = esCrear ? 'crear' : 'edit';

    const filas = document.querySelectorAll(`#tbodyItems${sufijo} tr.item-row-presupuesto`);
    let subtotal = 0;

    filas.forEach((tr) => {
      const cant = Math.max(1, Number.parseInt(tr.querySelector('.input-item-cantidad')?.value || '1', 10) || 1);
      const precio = Math.max(0, Number.parseFloat(tr.querySelector('.input-item-precio')?.value || '0') || 0);
      const impLinea = Math.round(cant * precio * 100) / 100;
      subtotal += impLinea;

      const lblImp = tr.querySelector('.lbl-item-importe');
      if (lblImp) lblImp.textContent = SoniaApp.moneda(impLinea);
    });

    subtotal = Math.round(subtotal * 100) / 100;

    // Descuento general: % (máx. 100) o monto fijo (máx. el subtotal), aplicado antes del IVA
    const descuento = calcularDescuento(
      subtotal,
      document.getElementById(`${pref}DescuentoTipo`)?.value || 'porcentaje',
      document.getElementById(`${pref}DescuentoValor`)?.value
    );
    const baseImponible = Math.round((subtotal - descuento) * 100) / 100;

    const selTipoIva = document.getElementById(`${pref}TipoIva`);
    const inputImpuesto = document.getElementById(`${pref}InputImpuesto`);
    let impuesto = 0;

    if (selTipoIva && inputImpuesto) {
      if (selTipoIva.value === 'manual') {
        impuesto = Math.max(0, Number.parseFloat(inputImpuesto.value || '0') || 0);
      } else {
        const tasa = Number.parseFloat(selTipoIva.value || '0') || 0;
        impuesto = Math.round(baseImponible * (tasa / 100) * 100) / 100;
        inputImpuesto.value = impuesto.toFixed(2);
      }
    }

    const total = Math.round((baseImponible + impuesto) * 100) / 100;

    document.getElementById(`${pref}LblSubtotal`).textContent = SoniaApp.moneda(subtotal);
    document.getElementById(`${pref}LblDescuento`).textContent = `-${SoniaApp.moneda(descuento)}`;
    document.getElementById(`${pref}LblTotal`).textContent = SoniaApp.moneda(total);
  }

  function calcularDescuento(subtotal, tipo, valorRaw) {
    const valor = Math.max(0, Number.parseFloat(valorRaw || '0') || 0);
    const monto = tipo === 'monto' ? Math.min(valor, subtotal) : subtotal * (Math.min(valor, 100) / 100);
    return Math.round(monto * 100) / 100;
  }

  async function abrirModalCrear(modalCrear) {
    try {
      const cat = await sincronizarCatalogos();
      const form = document.getElementById('formCrearPresupuesto');
      form?.reset();

      poblarSelectoresCatalogo('crear');
      document.getElementById('crearPresFolio').value = cat.siguiente_folio || '';
      document.getElementById('crearPresFecha').value = cat.fecha_hoy || SoniaApp.hoyISO();
      document.getElementById('crearPresValidez').value = '15';
      document.getElementById('crearPresEstado').value = 'pendiente';
      document.getElementById('crearTipoIva').value = '0';
      document.getElementById('crearInputImpuesto').readOnly = true;
      document.getElementById('crearInputImpuesto').value = '0.00';
      document.getElementById('crearDescuentoTipo').value = 'porcentaje';
      document.getElementById('crearDescuentoValor').value = '0';

      const tbody = document.getElementById('tbodyItemsCrear');
      tbody.innerHTML = '';
      agregarFilaDetalle('crear', { cantidad: 1, descripcion: '', precio_unitario: 0 });
      recalcularTotales('crear');

      modalCrear?.show();
    } catch {
      SoniaApp.alertaError('Error al preparar el formulario de nuevo presupuesto.');
    }
  }

  async function abrirModalEditar(id, modalEditar) {
    try {
      await sincronizarCatalogos();
      const resp = await fetch(`${ENDPOINT}?accion=obtener&id=${encodeURIComponent(id)}`);
      const json = await resp.json();

      if (!json.ok || !json.data) {
        SoniaApp.alertaError(json.mensaje || 'Presupuesto no encontrado.');
        return;
      }

      const p = json.data;
      poblarSelectoresCatalogo('editar', p.cliente_id);

      document.getElementById('editPresId').value = p.id;
      document.getElementById('editPresFolio').value = p.folio || '';
      document.getElementById('editPresFecha').value = p.fecha || SoniaApp.hoyISO();
      document.getElementById('editPresValidez').value = p.validez_dias || 15;
      document.getElementById('editPresEstado').value = p.estado || 'pendiente';
      document.getElementById('editPresObs').value = p.observaciones || '';

      const tbody = document.getElementById('tbodyItemsEditar');
      tbody.innerHTML = '';
      (p.detalles || []).forEach((d) => agregarFilaDetalle('editar', d));
      if (!tbody.children.length) {
        agregarFilaDetalle('editar', { cantidad: 1, descripcion: '', precio_unitario: 0 });
      }

      document.getElementById('editDescuentoTipo').value = p.descuento_tipo === 'monto' ? 'monto' : 'porcentaje';
      document.getElementById('editDescuentoValor').value = Number(p.descuento_valor || 0);

      // Detectar si el impuesto corresponde exactamente a 0%, 16% u 8% de la base (subtotal - descuento);
      // si no, activar modo manual
      const sub = Number(p.subtotal || 0) - Number(p.descuento || 0);
      const imp = Number(p.impuesto || 0);
      const selIva = document.getElementById('editTipoIva');
      const inpImp = document.getElementById('editInputImpuesto');

      if (imp === 0) {
        selIva.value = '0';
        inpImp.readOnly = true;
      } else if (sub > 0 && Math.abs(imp - Math.round(sub * 0.16 * 100) / 100) <= 0.02) {
        selIva.value = '16';
        inpImp.readOnly = true;
      } else if (sub > 0 && Math.abs(imp - Math.round(sub * 0.08 * 100) / 100) <= 0.02) {
        selIva.value = '8';
        inpImp.readOnly = true;
      } else {
        selIva.value = 'manual';
        inpImp.readOnly = false;
      }
      inpImp.value = imp.toFixed(2);
      recalcularTotales('editar');

      modalEditar?.show();
    } catch {
      SoniaApp.alertaError('Error al cargar el presupuesto para edición.');
    }
  }

  async function guardarPresupuesto(modo, instanciaModal) {
    const esCrear = modo === 'crear';
    const sufijo = esCrear ? 'Crear' : 'Editar';
    const pref = esCrear ? 'crear' : 'edit';

    const filas = document.querySelectorAll(`#tbodyItems${sufijo} tr.item-row-presupuesto`);
    const detalles = [];

    filas.forEach((tr) => {
      const descripcion = (tr.querySelector('.input-item-descripcion')?.value || '').trim();
      const cantidad = Math.max(1, Number.parseInt(tr.querySelector('.input-item-cantidad')?.value || '1', 10) || 1);
      const precioUnitario = Math.max(0, Number.parseFloat(tr.querySelector('.input-item-precio')?.value || '0') || 0);
      const prodIdRaw = tr.querySelector('.input-item-producto-id')?.value || '';

      if (descripcion !== '') {
        detalles.push({
          producto_id: prodIdRaw ? Number.parseInt(prodIdRaw, 10) : null,
          cantidad,
          descripcion,
          precio_unitario: precioUnitario,
        });
      }
    });

    if (!detalles.length) {
      SoniaApp.alertaError('Ingresa al menos una partida con descripción válida.');
      return;
    }

    const selIva = document.getElementById(`${pref}TipoIva`);
    const payload = {
      accion: esCrear ? 'crear' : 'actualizar',
      id: esCrear ? null : document.getElementById('editPresId').value,
      cliente_id: document.getElementById(`${pref}PresCliente`).value,
      folio: document.getElementById(`${pref}PresFolio`).value,
      fecha: document.getElementById(`${pref}PresFecha`).value,
      validez_dias: document.getElementById(`${pref}PresValidez`).value,
      estado: document.getElementById(`${pref}PresEstado`).value,
      impuesto: document.getElementById(`${pref}InputImpuesto`).value,
      porcentaje_iva: selIva.value !== 'manual' ? selIva.value : '',
      descuento_tipo: document.getElementById(`${pref}DescuentoTipo`).value,
      descuento_valor: document.getElementById(`${pref}DescuentoValor`).value,
      observaciones: document.getElementById(`${pref}PresObs`).value,
      detalles,
    };

    try {
      const resp = await fetch(ENDPOINT, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const json = await resp.json();

      if (!json.ok) {
        SoniaApp.alertaError(json.mensaje);
        return;
      }

      instanciaModal?.hide();
      await cargarPresupuestos();

      if (esCrear && json.id && globalThis.Swal) {
        const res = await Swal.fire({
          icon: 'success',
          title: '¡Presupuesto guardado!',
          text: json.mensaje,
          showCancelButton: true,
          confirmButtonText: '<i class="bi bi-file-earmark-pdf me-1"></i>Abrir PDF',
          cancelButtonText: 'Cerrar',
        });
        if (res.isConfirmed) {
          window.open(`${ENDPOINT}?accion=pdf&id=${encodeURIComponent(json.id)}`, '_blank');
        }
      } else {
        SoniaApp.toast('success', json.mensaje);
      }
    } catch {
      SoniaApp.alertaError('No fue posible guardar el presupuesto.');
    }
  }

  async function abrirModalVer(id, modalVer) {
    try {
      const resp = await fetch(`${ENDPOINT}?accion=obtener&id=${encodeURIComponent(id)}`);
      const json = await resp.json();
      if (!json.ok || !json.data) {
        SoniaApp.alertaError(json.mensaje || 'No se encontró el presupuesto.');
        return;
      }

      const p = json.data;
      const emp = json.empresa || {};

      document.getElementById('verEmpNombre').textContent = emp.nombre || 'Sonia';
      document.getElementById('verEmpDatos').innerHTML = `
        RFC: <strong>${SoniaApp.escapeHtml(emp.rfc || '')}</strong><br>
        ${SoniaApp.escapeHtml(emp.direccion || '')}<br>
        Tel: ${SoniaApp.escapeHtml(emp.telefono || '')} | ${SoniaApp.escapeHtml(emp.correo || '')}
      `;

      document.getElementById('verFolio').textContent = p.folio;
      document.getElementById('verEstadoBadge').innerHTML = SoniaApp.badgeEstado(p.estado);
      document.getElementById('verFechas').innerHTML = `
        Emitido: <strong>${SoniaApp.fechaLatina(p.fecha)}</strong><br>
        Vence: <strong>${SoniaApp.fechaLatina(p.fecha_vencimiento)}</strong> (${p.validez_dias} días)
      `;

      document.getElementById('verClienteNombre').textContent = p.cliente_nombre || '';
      const partesContacto = [
        p.cliente_telefono ? `Tel: ${SoniaApp.escapeHtml(p.cliente_telefono)}` : '',
        p.cliente_correo ? `Correo: ${SoniaApp.escapeHtml(p.cliente_correo)}` : '',
        p.cliente_direccion ? `Dirección: ${SoniaApp.escapeHtml(p.cliente_direccion)}` : '',
      ].filter(Boolean);
      document.getElementById('verClienteContacto').innerHTML = partesContacto.join(' &bull; ');

      const tbody = document.getElementById('verTbodyDetalles');
      tbody.innerHTML = (p.detalles || [])
        .map(
          (d, idx) => `
          <tr>
            <td class="text-center text-secondary">${idx + 1}</td>
            <td class="text-center fw-semibold">${d.cantidad}</td>
            <td>${SoniaApp.escapeHtml(d.descripcion)}</td>
            <td class="text-end">${SoniaApp.moneda(d.precio_unitario)}</td>
            <td class="text-end fw-semibold">${SoniaApp.moneda(d.subtotal)}</td>
          </tr>`
        )
        .join('');

      const bloqueObs = document.getElementById('verBloqueObservaciones');
      if (p.observaciones) {
        bloqueObs.classList.remove('d-none');
        document.getElementById('verObservacionesTexto').textContent = p.observaciones;
      } else {
        bloqueObs.classList.add('d-none');
      }

      document.getElementById('verSubtotal').textContent = SoniaApp.moneda(p.subtotal);
      const descuento = Number(p.descuento || 0);
      const lblDescuento = p.descuento_tipo === 'porcentaje' && descuento > 0
        ? `Descuento (${Number(p.descuento_valor)}%):`
        : 'Descuento:';
      document.getElementById('verDescuentoLbl').textContent = lblDescuento;
      document.getElementById('verDescuento').textContent = `-${SoniaApp.moneda(descuento)}`;
      document.getElementById('verDescuentoLbl').classList.toggle('d-none', descuento <= 0);
      document.getElementById('verDescuento').classList.toggle('d-none', descuento <= 0);
      document.getElementById('verImpuesto').textContent = SoniaApp.moneda(p.impuesto);
      document.getElementById('verTotal').textContent = SoniaApp.moneda(p.total);

      document.getElementById('btnVerAbrirPdf').href = `${ENDPOINT}?accion=pdf&id=${encodeURIComponent(p.id)}`;
      document.getElementById('btnVerDescargarPdf').href = `${ENDPOINT}?accion=pdf&id=${encodeURIComponent(p.id)}&descargar=1`;

      modalVer?.show();
    } catch {
      SoniaApp.alertaError('No se pudo cargar el detalle del presupuesto.');
    }
  }

  async function cambiarEstadoRapido(id, estado) {
    const fd = new FormData();
    fd.append('accion', 'cambiar_estado');
    fd.append('id', id);
    fd.append('estado', estado);

    try {
      const resp = await fetch(ENDPOINT, { method: 'POST', body: fd });
      const json = await resp.json();
      if (!json.ok) {
        SoniaApp.alertaError(json.mensaje);
      } else {
        SoniaApp.toast('success', json.mensaje);
      }
      await cargarPresupuestos();
    } catch {
      SoniaApp.alertaError('No se pudo actualizar el estado.');
    }
  }

  async function duplicarPresupuesto(id) {
    const fd = new FormData();
    fd.append('accion', 'duplicar');
    fd.append('id', id);

    try {
      const resp = await fetch(ENDPOINT, { method: 'POST', body: fd });
      const json = await resp.json();
      if (!json.ok) {
        SoniaApp.alertaError(json.mensaje);
        return;
      }
      SoniaApp.toast('success', json.mensaje);
      await cargarPresupuestos();
    } catch {
      SoniaApp.alertaError('No se pudo duplicar el presupuesto.');
    }
  }

  async function eliminarPresupuesto(id) {
    const fd = new FormData();
    fd.append('accion', 'eliminar');
    fd.append('id', id);

    try {
      const resp = await fetch(ENDPOINT, { method: 'POST', body: fd });
      const json = await resp.json();
      if (!json.ok) {
        SoniaApp.alertaError(json.mensaje);
        return;
      }
      SoniaApp.toast('success', json.mensaje);
      await cargarPresupuestos();
    } catch {
      SoniaApp.alertaError('No se pudo eliminar el presupuesto.');
    }
  }

  function abrirModalPagoPres(presupuestoId, modalPago) {
    const pres = presupuestosCache.find((p) => Number(p.id) === Number(presupuestoId));
    if (!pres) {
      SoniaApp.alertaError('Presupuesto no encontrado.');
      return;
    }

    const form = document.getElementById('formRegistrarPago');
    form?.reset();
    document.getElementById('wrapSelectorPresupuestoPago')?.classList.add('d-none');

    presupuestoActivoPago = pres;
    const total = Number(pres.total || 0);
    const pagado = Number(pres.total_pagado || 0);
    const restante = Number(pres.saldo_restante || 0);

    document.getElementById('pagoPresupuestoId').value = pres.id;
    document.getElementById('pagoInfoFolio').textContent = `${pres.folio} · ${pres.cliente_nombre || ''}`;
    document.getElementById('pagoInfoTotal').textContent = SoniaApp.moneda(total);
    document.getElementById('pagoInfoPagado').textContent = SoniaApp.moneda(pagado);
    document.getElementById('pagoInfoRestante').textContent = SoniaApp.moneda(restante);
    document.getElementById('pagoFecha').value = SoniaApp.hoyISO();
    document.getElementById('pagoPeriodicidad').value = 'mensual';
    document.getElementById('pagoMetodo').value = 'Efectivo';

    const inputMonto = document.getElementById('pagoMonto');
    if (inputMonto) {
      inputMonto.max = restante.toFixed(2);
      inputMonto.value = restante.toFixed(2);
    }

    actualizarPreviewSaldoPres();
    modalPago?.show();
  }

  function actualizarPreviewSaldoPres() {
    if (!presupuestoActivoPago) return;
    const restanteActual = Number(presupuestoActivoPago.saldo_restante || 0);
    const monto = Math.max(0, Number.parseFloat(document.getElementById('pagoMonto')?.value || '0') || 0);
    const despues = Math.max(0, Math.round((restanteActual - monto) * 100) / 100);

    const elSaldo = document.getElementById('pagoSaldoDespues');
    const elAviso = document.getElementById('pagoAvisoLiquidacion');

    if (elSaldo) {
      elSaldo.textContent = SoniaApp.moneda(despues);
      elSaldo.className = despues <= 0 && monto > 0 ? 'fs-6 text-success' : 'fs-6 text-body';
    }
    if (elAviso) {
      if (monto > 0 && despues <= 0 && monto <= restanteActual + 0.001) {
        elAviso.classList.remove('d-none');
      } else {
        elAviso.classList.add('d-none');
      }
    }
  }

  async function registrarPagoPres(modalPago) {
    const form = document.getElementById('formRegistrarPago');
    const btnGuardar = document.getElementById('btnGuardarPago');
    const fd = new FormData(form);
    fd.append('accion', 'registrar');

    if (btnGuardar) btnGuardar.disabled = true;

    try {
      const resp = await fetch(ENDPOINT_PAGOS, { method: 'POST', body: fd });
      const json = await resp.json();

      if (!json.ok) {
        SoniaApp.alertaError(json.mensaje);
        return;
      }

      modalPago?.hide();
      await cargarPresupuestos();

      if (json.id && globalThis.Swal) {
        const res = await Swal.fire({
          icon: 'success',
          title: json.liquidado ? '¡Presupuesto Liquidado!' : '¡Pago Registrado!',
          text: json.mensaje,
          showCancelButton: true,
          confirmButtonText: '<i class="bi bi-file-earmark-pdf me-1"></i>Ver Comprobante PDF',
          cancelButtonText: 'Cerrar',
        });
        if (res.isConfirmed) {
          window.open(`${ENDPOINT_PAGOS}?accion=pdf&id=${encodeURIComponent(json.id)}`, '_blank');
        }
      } else {
        SoniaApp.toast('success', json.mensaje);
      }
    } catch {
      SoniaApp.alertaError('Error de conexión al registrar el pago.');
    } finally {
      if (btnGuardar) btnGuardar.disabled = false;
    }
  }
})();

