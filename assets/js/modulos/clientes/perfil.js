/**
 * Archivo: assets/js/modulos/clientes/perfil.js
 * Módulo: Perfil de Cliente (Presupuestos y Pagos)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Carga y gestiona el perfil completo del cliente: información general, KPIs
 * financieros, tabla de presupuestos con barra de progreso de pago, tabla de
 * recibos emitidos, registro de pagos (semanal, quincenal, mensual) sobre
 * presupuestos en estado "aprobado" y emisión de comprobantes PDF.
 */
(() => {
  'use strict';

  const ENDPOINT_CLIENTES = SoniaApp.apiUrl('ClienteController.php');
  const ENDPOINT_PRESUPUESTOS = SoniaApp.apiUrl('PresupuestoController.php');
  const ENDPOINT_PAGOS = SoniaApp.apiUrl('PagoPresupuestoController.php');

  let clienteId = 0;
  let tablaPresupuestos = null;
  let tablaPagos = null;
  let presupuestosCliente = [];
  let presupuestoActivoPago = null;

  document.addEventListener('DOMContentLoaded', async () => {
    const mainEl = document.getElementById('perfilClienteMain');
    clienteId = Number.parseInt(mainEl?.dataset?.clienteId || '0', 10);

    if (!clienteId) {
      SoniaApp.alertaError('No se especificó un cliente válido.');
      window.location.href = `${SoniaApp.baseUrl}/View/Clientes/index.php`;
      return;
    }

    const modalPagoEl = document.getElementById('modalRegistrarPago');
    const modalVerEl = document.getElementById('modalVerPresupuesto');
    const modalPago = modalPagoEl ? new bootstrap.Modal(modalPagoEl) : null;
    const modalVer = modalVerEl ? new bootstrap.Modal(modalVerEl) : null;

    inicializarTablas();
    await cargarPerfil();

    // Botón general "Registrar Pago" en encabezado del perfil
    document.getElementById('btnPerfilRegistrarPago')?.addEventListener('click', () => {
      const aprobados = obtenerPresupuestosAprobadosConSaldo();
      if (!aprobados.length) {
        SoniaApp.toast('info', 'Este cliente no tiene presupuestos aprobados con saldo pendiente.');
        return;
      }
      abrirModalPago(aprobados[0].id, true, modalPago);
    });

    // Cambio en el selector de presupuestos dentro del modal de pago
    document.getElementById('pagoSelectPresupuesto')?.addEventListener('change', (e) => {
      const idSel = Number.parseInt(e.target.value || '0', 10);
      const pres = presupuestosCliente.find((p) => Number(p.id) === idSel);
      if (pres) {
        aplicarPresupuestoEnModalPago(pres);
      }
    });

    // Botón rápido "Liquidar saldo total"
    document.getElementById('btnLiquidarTotalPago')?.addEventListener('click', () => {
      if (!presupuestoActivoPago) return;
      const restante = Number(presupuestoActivoPago.saldo_restante || 0);
      const inputMonto = document.getElementById('pagoMonto');
      if (inputMonto) {
        inputMonto.value = restante.toFixed(2);
        actualizarPreviewSaldo();
      }
    });

    // Recalcular saldo restante en vivo al teclear monto
    document.getElementById('pagoMonto')?.addEventListener('input', () => {
      actualizarPreviewSaldo();
    });

    // Guardar pago
    document.getElementById('formRegistrarPago')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      await registrarPago(modalPago);
    });

    // Delegación de eventos en tabla de presupuestos
    document.querySelector('#tablaPerfilPresupuestos tbody')?.addEventListener('click', async (e) => {
      const btnPagar = e.target.closest('.btn-registrar-pago-pres');
      if (btnPagar) {
        const idPres = Number.parseInt(btnPagar.dataset.id || '0', 10);
        abrirModalPago(idPres, false, modalPago);
        return;
      }

      const btnVer = e.target.closest('.btn-ver-pres');
      if (btnVer) {
        e.preventDefault();
        await abrirModalVerPresupuesto(btnVer.dataset.id, modalVer);
      }
    });

    // Delegación de eventos en tabla de pagos (Eliminar)
    document.querySelector('#tablaPerfilPagos tbody')?.addEventListener('click', async (e) => {
      const btnEliminar = e.target.closest('.btn-eliminar-pago');
      if (!btnEliminar) return;

      const idPago = btnEliminar.dataset.id;
      const folio = btnEliminar.dataset.folio || '';
      const ok = await SoniaApp.confirmar(
        'Eliminar pago',
        `¿Deseas eliminar el recibo "${folio}"? Si el presupuesto estaba Pagado, regresará a estado Aprobado.`,
        'Sí, eliminar'
      );
      if (!ok) return;

      await eliminarPago(idPago);
    });
  });

  function obtenerPresupuestosAprobadosConSaldo() {
    return presupuestosCliente.filter(
      (p) => String(p.estado).toLowerCase() === 'aprobado' && Number(p.saldo_restante || 0) > 0
    );
  }

  function inicializarTablas() {
    tablaPresupuestos = new DataTable('#tablaPerfilPresupuestos', {
      language: SoniaApp.idiomaDataTables,
      order: [[1, 'desc']],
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
          data: 'fecha',
          render: (val, type) => (type === 'sort' ? val : SoniaApp.fechaLatina(val)),
        },
        {
          data: 'total',
          className: 'text-end fw-semibold',
          render: (val) => SoniaApp.moneda(val),
        },
        {
          data: 'total_pagado',
          className: 'text-end text-success fw-semibold',
          render: (val) => SoniaApp.moneda(val),
        },
        {
          data: 'saldo_restante',
          className: 'text-end fw-bold',
          render: (val, type, row) => {
            const num = Number(val || 0);
            if (row.estado === 'pagado' || num <= 0) {
              return '<span class="text-success">$0.00</span>';
            }
            return `<span class="text-danger">${SoniaApp.moneda(num)}</span>`;
          },
        },
        {
          data: null,
          orderable: false,
          render: (row) => {
            const total = Number(row.total || 0);
            const pagado = Number(row.total_pagado || 0);
            const pct = total > 0 ? Math.min(100, Math.round((pagado / total) * 100)) : 0;
            const color = pct >= 100 ? 'bg-success' : (pct > 0 ? 'bg-primary' : 'bg-secondary');
            return `
              <div class="d-flex align-items-center gap-2">
                <div class="progress flex-grow-1" style="height: 8px;">
                  <div class="progress-bar ${color}" style="width: ${pct}%"></div>
                </div>
                <small class="text-secondary fw-semibold" style="min-width: 34px;">${pct}%</small>
              </div>`;
          },
        },
        {
          data: 'estado',
          className: 'text-center',
          render: (val) => SoniaApp.badgeEstado(val),
        },
        {
          data: null,
          orderable: false,
          searchable: false,
          className: 'text-center',
          render: (row) => {
            const puedePagar = String(row.estado).toLowerCase() === 'aprobado' && Number(row.saldo_restante || 0) > 0;
            const urlPdf = `${ENDPOINT_PRESUPUESTOS}?accion=pdf&id=${encodeURIComponent(row.id)}`;
            const btnPagar = puedePagar
              ? `<button type="button" class="btn btn-success btn-registrar-pago-pres" data-id="${row.id}" title="Registrar pago">
                   <i class="bi bi-cash-coin me-1"></i>Pagar
                 </button>`
              : '';

            return `
              <div class="btn-group btn-group-sm" role="group">
                ${btnPagar}
                <button type="button" class="btn btn-outline-info btn-ver-pres" data-id="${row.id}" title="Ver presupuesto">
                  <i class="bi bi-eye"></i>
                </button>
                <a href="${urlPdf}" target="_blank" class="btn btn-outline-danger" title="Ver PDF del presupuesto">
                  <i class="bi bi-file-earmark-pdf-fill"></i>
                </a>
              </div>`;
          },
        },
      ],
    });

    tablaPagos = new DataTable('#tablaPerfilPagos', {
      language: SoniaApp.idiomaDataTables,
      order: [[2, 'desc']],
      pageLength: 10,
      columns: [
        {
          data: 'folio_recibo',
          render: (val) => `<span class="fw-bold text-success">${SoniaApp.escapeHtml(val)}</span>`,
        },
        {
          data: 'presupuesto_folio',
          render: (val) => `<span class="fw-semibold">${SoniaApp.escapeHtml(val || '')}</span>`,
        },
        {
          data: 'fecha_pago',
          render: (val, type) => (type === 'sort' ? val : SoniaApp.fechaLatina(val)),
        },
        {
          data: 'periodicidad',
          className: 'text-center',
          render: (val) => badgePeriodicidad(val),
        },
        {
          data: 'metodo_pago',
          render: (val, type, row) => {
            const ref = row.referencia ? `<div class="small text-secondary">Ref: ${SoniaApp.escapeHtml(row.referencia)}</div>` : '';
            return `${SoniaApp.escapeHtml(val || 'Efectivo')}${ref}`;
          },
        },
        {
          data: 'monto',
          className: 'text-end fw-bold text-success',
          render: (val) => SoniaApp.moneda(val),
        },
        {
          data: 'saldo_restante',
          className: 'text-end fw-semibold',
          render: (val) => {
            const num = Number(val || 0);
            return num <= 0
              ? '<span class="badge text-bg-success">Liquidado</span>'
              : SoniaApp.moneda(num);
          },
        },
        {
          data: null,
          orderable: false,
          searchable: false,
          className: 'text-center',
          render: (row) => {
            const urlInline = `${ENDPOINT_PAGOS}?accion=pdf&id=${encodeURIComponent(row.id)}`;
            const urlDownload = `${ENDPOINT_PAGOS}?accion=pdf&id=${encodeURIComponent(row.id)}&descargar=1`;
            return `
              <div class="btn-group btn-group-sm" role="group">
                <a href="${urlInline}" target="_blank" class="btn btn-outline-danger" title="Ver comprobante PDF">
                  <i class="bi bi-file-earmark-pdf-fill"></i>
                </a>
                <a href="${urlDownload}" class="btn btn-outline-primary" title="Descargar comprobante PDF">
                  <i class="bi bi-download"></i>
                </a>
                <button
                  type="button"
                  class="btn btn-outline-secondary btn-eliminar-pago"
                  data-id="${row.id}"
                  data-folio="${SoniaApp.escapeHtml(row.folio_recibo)}"
                  title="Eliminar pago"
                >
                  <i class="bi bi-trash"></i>
                </button>
              </div>`;
          },
        },
      ],
    });
  }

  function badgePeriodicidad(per) {
    const mapa = {
      semanal: { clase: 'text-bg-info', texto: 'Semanal' },
      quincenal: { clase: 'text-bg-warning', texto: 'Quincenal' },
      mensual: { clase: 'text-bg-primary', texto: 'Mensual' },
    };
    const conf = mapa[String(per || '').toLowerCase()] || { clase: 'text-bg-secondary', texto: per || '—' };
    return `<span class="badge ${conf.clase}">${conf.texto}</span>`;
  }

  async function cargarPerfil() {
    try {
      const resp = await fetch(`${ENDPOINT_CLIENTES}?accion=perfil&id=${encodeURIComponent(clienteId)}`);
      const json = await resp.json();

      if (!json.ok || !json.cliente) {
        SoniaApp.alertaError(json.mensaje || 'No se encontró el cliente solicitado.');
        return;
      }

      const c = json.cliente;
      const r = json.resumen || {};
      presupuestosCliente = json.presupuestos || [];
      const pagos = json.pagos || [];

      // Encabezado del cliente
      const iniciales = (c.nombre || 'CL')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((p) => p[0]?.toUpperCase() || '')
        .join('') || 'CL';

      document.getElementById('perfilAvatar').textContent = iniciales;
      document.getElementById('perfilNombre').textContent = c.nombre || '';

      const partes = [
        `<span><i class="bi bi-telephone me-1 text-primary"></i>${SoniaApp.escapeHtml(c.telefono || 'Sin teléfono')}</span>`,
        c.correo ? `<span><i class="bi bi-envelope me-1 text-primary"></i>${SoniaApp.escapeHtml(c.correo)}</span>` : '',
        c.direccion ? `<span><i class="bi bi-geo-alt me-1 text-primary"></i>${SoniaApp.escapeHtml(c.direccion)}</span>` : '',
        c.created_at ? `<span><i class="bi bi-calendar3 me-1 text-primary"></i>Cliente desde ${SoniaApp.fechaLatina(c.created_at)}</span>` : '',
      ].filter(Boolean);
      document.getElementById('perfilContacto').innerHTML = partes.join('');

      // Habilitar botón general de pago si existen presupuestos aprobados con saldo
      const aprobadosConSaldo = obtenerPresupuestosAprobadosConSaldo();
      const btnPagoGen = document.getElementById('btnPerfilRegistrarPago');
      if (btnPagoGen) {
        btnPagoGen.disabled = aprobadosConSaldo.length === 0;
      }

      // KPIs
      document.getElementById('kpiTotalPresupuestos').textContent = String(r.total_presupuestos || 0);
      document.getElementById('kpiMontoCotizado').textContent = `Cotizado: ${SoniaApp.moneda(r.monto_cotizado || 0)}`;
      document.getElementById('kpiMontoAprobado').textContent = SoniaApp.moneda(r.monto_aprobado_pagado || 0);
      document.getElementById('kpiDetalleEstados').textContent = `${r.cant_aprobados || 0} aprobados · ${r.cant_pagados || 0} pagados`;
      document.getElementById('kpiTotalPagado').textContent = SoniaApp.moneda(r.total_pagado || 0);
      document.getElementById('kpiTotalRecibos').textContent = `${r.total_pagos || 0} recibo(s) emitidos`;
      document.getElementById('kpiSaldoPendiente').textContent = SoniaApp.moneda(r.saldo_pendiente || 0);

      document.getElementById('badgeCountPresupuestos').textContent = String(presupuestosCliente.length);
      document.getElementById('badgeCountPagos').textContent = String(pagos.length);

      // Tablas
      if (tablaPresupuestos) {
        tablaPresupuestos.clear();
        tablaPresupuestos.rows.add(presupuestosCliente);
        tablaPresupuestos.draw();
      }
      if (tablaPagos) {
        tablaPagos.clear();
        tablaPagos.rows.add(pagos);
        tablaPagos.draw();
      }
    } catch {
      SoniaApp.alertaError('No fue posible cargar el perfil del cliente.');
    }
  }

  function abrirModalPago(presupuestoId, mostrarSelector, modalPago) {
    const form = document.getElementById('formRegistrarPago');
    form?.reset();

    const wrapSel = document.getElementById('wrapSelectorPresupuestoPago');
    const selPres = document.getElementById('pagoSelectPresupuesto');
    const aprobados = obtenerPresupuestosAprobadosConSaldo();

    if (mostrarSelector && aprobados.length > 1 && wrapSel && selPres) {
      wrapSel.classList.remove('d-none');
      selPres.innerHTML = aprobados
        .map(
          (p) =>
            `<option value="${p.id}" ${Number(p.id) === Number(presupuestoId) ? 'selected' : ''}>${SoniaApp.escapeHtml(p.folio)} — Restante: ${SoniaApp.moneda(p.saldo_restante)}</option>`
        )
        .join('');
    } else if (wrapSel) {
      wrapSel.classList.add('d-none');
    }

    const pres = presupuestosCliente.find((p) => Number(p.id) === Number(presupuestoId));
    if (!pres) {
      SoniaApp.alertaError('Presupuesto no encontrado.');
      return;
    }

    document.getElementById('pagoFecha').value = SoniaApp.hoyISO();
    document.getElementById('pagoPeriodicidad').value = 'mensual';
    document.getElementById('pagoMetodo').value = 'Efectivo';

    aplicarPresupuestoEnModalPago(pres);
    modalPago?.show();
  }

  function aplicarPresupuestoEnModalPago(pres) {
    presupuestoActivoPago = pres;
    const total = Number(pres.total || 0);
    const pagado = Number(pres.total_pagado || 0);
    const restante = Number(pres.saldo_restante || 0);

    document.getElementById('pagoPresupuestoId').value = pres.id;
    document.getElementById('pagoInfoFolio').textContent = pres.folio || '';
    document.getElementById('pagoInfoTotal').textContent = SoniaApp.moneda(total);
    document.getElementById('pagoInfoPagado').textContent = SoniaApp.moneda(pagado);
    document.getElementById('pagoInfoRestante').textContent = SoniaApp.moneda(restante);

    const inputMonto = document.getElementById('pagoMonto');
    if (inputMonto) {
      inputMonto.max = restante.toFixed(2);
      inputMonto.value = restante.toFixed(2);
    }

    actualizarPreviewSaldo();
  }

  function actualizarPreviewSaldo() {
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

  async function registrarPago(modalPago) {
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
      await cargarPerfil();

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

  async function eliminarPago(idPago) {
    const fd = new FormData();
    fd.append('accion', 'eliminar');
    fd.append('id', idPago);

    try {
      const resp = await fetch(ENDPOINT_PAGOS, { method: 'POST', body: fd });
      const json = await resp.json();
      if (!json.ok) {
        SoniaApp.alertaError(json.mensaje);
        return;
      }
      SoniaApp.toast('success', json.mensaje);
      await cargarPerfil();
    } catch {
      SoniaApp.alertaError('No se pudo eliminar el pago.');
    }
  }

  async function abrirModalVerPresupuesto(id, modalVer) {
    try {
      const resp = await fetch(`${ENDPOINT_PRESUPUESTOS}?accion=obtener&id=${encodeURIComponent(id)}`);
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
      document.getElementById('verImpuesto').textContent = SoniaApp.moneda(p.impuesto);
      document.getElementById('verTotal').textContent = SoniaApp.moneda(p.total);

      document.getElementById('btnVerAbrirPdf').href = `${ENDPOINT_PRESUPUESTOS}?accion=pdf&id=${encodeURIComponent(p.id)}`;
      document.getElementById('btnVerDescargarPdf').href = `${ENDPOINT_PRESUPUESTOS}?accion=pdf&id=${encodeURIComponent(p.id)}&descargar=1`;

      modalVer?.show();
    } catch {
      SoniaApp.alertaError('No se pudo cargar el detalle del presupuesto.');
    }
  }
})();

