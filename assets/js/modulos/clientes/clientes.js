/**
 * Archivo: assets/js/modulos/clientes/clientes.js
 * Módulo: Clientes
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Lógica frontend CRUD para el módulo de Clientes.
 * Gestiona listado con DataTables, filtrado por rango de fechas de alta,
 * creación en `modal_crear.php`, edición en `modal_editar.php` y eliminación.
 */
(() => {
  'use strict';

  const ENDPOINT = SoniaApp.apiUrl('ClienteController.php');
  const ENDPOINT_ADMINWISP = SoniaApp.apiUrl('AdminwispApiController.php');
  let tabla = null;
  let timerBusquedaAw = null;
  let resultadosAwCache = [];

  document.addEventListener('DOMContentLoaded', () => {
    const modalCrearEl = document.getElementById('modalCrearCliente');
    const modalEditarEl = document.getElementById('modalEditarCliente');
    const modalCrear = modalCrearEl ? new bootstrap.Modal(modalCrearEl) : null;
    const modalEditar = modalEditarEl ? new bootstrap.Modal(modalEditarEl) : null;

    inicializarTabla();
    cargarClientes();
    inicializarBuscadorAdminwisp(modalCrearEl);

    // Filtro por fechas
    document.getElementById('formFiltroClientes')?.addEventListener('submit', (e) => {
      e.preventDefault();
      cargarClientes();
    });

    document.getElementById('btnLimpiarFiltroClientes')?.addEventListener('click', () => {
      document.getElementById('cliFechaInicio').value = '';
      document.getElementById('cliFechaFin').value = '';
      cargarClientes();
    });

    // Crear cliente
    document.getElementById('formCrearCliente')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      const fd = new FormData(form);
      fd.append('accion', 'crear');

      try {
        const resp = await fetch(ENDPOINT, { method: 'POST', body: fd });
        const json = await resp.json();

        if (!json.ok) {
          SoniaApp.alertaError(json.mensaje);
          return;
        }

        form.reset();
        modalCrear?.hide();
        SoniaApp.toast('success', json.mensaje);
        cargarClientes();
      } catch {
        SoniaApp.alertaError('No fue posible conectar con el servidor.');
      }
    });

    // Actualizar cliente
    document.getElementById('formEditarCliente')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      const fd = new FormData(form);
      fd.append('accion', 'actualizar');

      try {
        const resp = await fetch(ENDPOINT, { method: 'POST', body: fd });
        const json = await resp.json();

        if (!json.ok) {
          SoniaApp.alertaError(json.mensaje);
          return;
        }

        modalEditar?.hide();
        SoniaApp.toast('success', json.mensaje);
        cargarClientes();
      } catch {
        SoniaApp.alertaError('No fue posible actualizar el cliente.');
      }
    });

    // Delegación de eventos en la tabla para Editar y Eliminar
    document.querySelector('#tablaClientes tbody')?.addEventListener('click', async (e) => {
      const btnEditar = e.target.closest('.btn-editar-cliente');
      if (btnEditar) {
        const id = btnEditar.dataset.id;
        await abrirModalEditar(id, modalEditar);
        return;
      }

      const btnEliminar = e.target.closest('.btn-eliminar-cliente');
      if (btnEliminar) {
        const id = btnEliminar.dataset.id;
        const nombre = btnEliminar.dataset.nombre || '';
        const cantPres = Number.parseInt(btnEliminar.dataset.presupuestos || '0', 10);

        const advertencia = cantPres > 0
          ? `Se eliminará a "${nombre}" junto con sus ${cantPres} presupuesto(s) asociado(s).`
          : `¿Deseas eliminar al cliente "${nombre}"?`;

        const ok = await SoniaApp.confirmar('Eliminar cliente', advertencia, 'Sí, eliminar');
        if (!ok) return;

        await eliminarCliente(id);
      }
    });
  });

  function inicializarTabla() {
    tabla = new DataTable('#tablaClientes', {
      language: SoniaApp.idiomaDataTables,
      order: [[0, 'desc']],
      pageLength: 10,
      columns: [
        { data: 'id' },
        {
          data: 'nombre',
          render: (val, type, row) => `
            <a
              href="${SoniaApp.baseUrl}/View/Clientes/perfil.php?id=${encodeURIComponent(row.id)}"
              class="fw-semibold text-decoration-none"
              title="Abrir perfil del cliente"
            >
              ${SoniaApp.escapeHtml(val)}
            </a>`,
        },
        {
          data: 'telefono',
          render: (val) => `<i class="bi bi-telephone text-secondary me-1"></i>${SoniaApp.escapeHtml(val)}`,
        },
        {
          data: 'correo',
          render: (val) => (val ? SoniaApp.escapeHtml(val) : '<span class="text-secondary">—</span>'),
        },
        {
          data: 'direccion',
          render: (val) => (val ? SoniaApp.escapeHtml(val) : '<span class="text-secondary">—</span>'),
        },
        {
          data: 'total_presupuestos',
          className: 'text-center',
          render: (val) => `<span class="badge text-bg-secondary">${Number(val || 0)}</span>`,
        },
        {
          data: 'created_at',
          render: (val) => SoniaApp.fechaLatina(val),
        },
        {
          data: null,
          orderable: false,
          searchable: false,
          className: 'text-center',
          render: (row) => `
            <div class="btn-group btn-group-sm" role="group">
              <a
                href="${SoniaApp.baseUrl}/View/Clientes/perfil.php?id=${encodeURIComponent(row.id)}"
                class="btn btn-outline-primary"
                title="Ver perfil, presupuestos y pagos"
              >
                <i class="bi bi-person-vcard"></i> Perfil
              </a>
              <a
                href="${SoniaApp.apiUrl('ClienteController.php')}?accion=estado_cuenta_pdf&id=${encodeURIComponent(row.id)}"
                target="_blank"
                rel="noopener"
                class="btn btn-outline-secondary"
                title="Estado de cuenta en PDF"
              >
                <i class="bi bi-file-earmark-text"></i>
              </a>
              <button
                type="button"
                class="btn btn-outline-warning btn-editar-cliente"
                data-id="${row.id}"
                title="Editar cliente"
              >
                <i class="bi bi-pencil-square"></i>
              </button>
              <button
                type="button"
                class="btn btn-outline-danger btn-eliminar-cliente"
                data-id="${row.id}"
                data-nombre="${SoniaApp.escapeHtml(row.nombre)}"
                data-presupuestos="${row.total_presupuestos || 0}"
                title="Eliminar cliente"
              >
                <i class="bi bi-trash"></i>
              </button>
            </div>
          `,
        },
      ],
    });
  }

  async function cargarClientes() {
    const fechaInicio = document.getElementById('cliFechaInicio')?.value || '';
    const fechaFin = document.getElementById('cliFechaFin')?.value || '';

    const params = new URLSearchParams({
      accion: 'listar',
      fecha_inicio: fechaInicio,
      fecha_fin: fechaFin,
    });

    try {
      const resp = await fetch(`${ENDPOINT}?${params.toString()}`);
      const json = await resp.json();
      if (json.ok && tabla) {
        tabla.clear();
        tabla.rows.add(json.data || []);
        tabla.draw();
      }
    } catch {
      SoniaApp.alertaError('Error al cargar el listado de clientes.');
    }
  }

  async function abrirModalEditar(id, modalEditar) {
    try {
      const resp = await fetch(`${ENDPOINT}?accion=obtener&id=${encodeURIComponent(id)}`);
      const json = await resp.json();

      if (!json.ok || !json.data) {
        SoniaApp.alertaError(json.mensaje || 'No se encontró el cliente.');
        return;
      }

      const c = json.data;
      document.getElementById('editCliId').value = c.id;
      document.getElementById('editCliNombre').value = c.nombre || '';
      document.getElementById('editCliTelefono').value = c.telefono || '';
      document.getElementById('editCliCorreo').value = c.correo || '';
      document.getElementById('editCliDireccion').value = c.direccion || '';

      modalEditar?.show();
    } catch {
      SoniaApp.alertaError('No se pudo obtener la información del cliente.');
    }
  }

  async function eliminarCliente(id) {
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
      cargarClientes();
    } catch {
      SoniaApp.alertaError('Error de red al intentar eliminar el cliente.');
    }
  }

  function inicializarBuscadorAdminwisp(modalCrearEl) {
    const chk = document.getElementById('chkClientesAdminwisp');
    const bloque = document.getElementById('bloqueBuscadorAdminwisp');
    const input = document.getElementById('buscarClienteAdminwisp');
    const listaEl = document.getElementById('resultadosClienteAdminwisp');
    const estadoEl = document.getElementById('estadoBusquedaAdminwisp');

    const limpiarBuscador = () => {
      if (input) input.value = '';
      if (listaEl) {
        listaEl.innerHTML = '';
        listaEl.classList.add('d-none');
      }
      if (estadoEl) {
        estadoEl.textContent = '';
        estadoEl.classList.add('d-none');
      }
      resultadosAwCache = [];
    };

    modalCrearEl?.addEventListener('show.bs.modal', () => {
      if (chk) chk.checked = false;
      bloque?.classList.add('d-none');
      limpiarBuscador();
    });

    chk?.addEventListener('change', () => {
      const activo = chk.checked;
      bloque?.classList.toggle('d-none', !activo);
      limpiarBuscador();
      if (activo) {
        input?.focus();
      }
    });

    input?.addEventListener('input', () => {
      const q = input.value.trim();
      if (timerBusquedaAw) clearTimeout(timerBusquedaAw);

      if (q.length < 2) {
        if (listaEl) {
          listaEl.innerHTML = '';
          listaEl.classList.add('d-none');
        }
        if (estadoEl) {
          estadoEl.textContent = q.length === 0 ? '' : 'Escribe al menos 2 caracteres para buscar...';
          estadoEl.classList.toggle('d-none', q.length === 0);
        }
        return;
      }

      if (estadoEl) {
        estadoEl.textContent = 'Buscando en AdminWisp...';
        estadoEl.className = 'small text-secondary mt-1';
        estadoEl.classList.remove('d-none');
      }

      timerBusquedaAw = setTimeout(async () => {
        try {
          const resp = await fetch(
            `${ENDPOINT_ADMINWISP}?accion=buscar_clientes&query=${encodeURIComponent(q)}`
          );
          const json = await resp.json();

          if (!json.ok) {
            resultadosAwCache = [];
            listaEl?.classList.add('d-none');
            if (estadoEl) {
              estadoEl.className = 'small text-danger mt-1';
              estadoEl.textContent = json.mensaje || 'No se pudo consultar AdminWisp.';
              estadoEl.classList.remove('d-none');
            }
            return;
          }

          resultadosAwCache = Array.isArray(json.data) ? json.data : [];
          if (!resultadosAwCache.length) {
            listaEl?.classList.add('d-none');
            if (estadoEl) {
              estadoEl.className = 'small text-secondary mt-1';
              estadoEl.textContent = 'Sin coincidencias en AdminWisp.';
              estadoEl.classList.remove('d-none');
            }
            return;
          }

          estadoEl?.classList.add('d-none');
          if (listaEl) {
            listaEl.innerHTML = resultadosAwCache
              .map((c, idx) => {
                const tel = c.telefono ? `Tel: ${SoniaApp.escapeHtml(c.telefono)}` : 'Sin teléfono';
                const dir = c.direccion ? ` · ${SoniaApp.escapeHtml(c.direccion)}` : '';
                return `
                  <button
                    type="button"
                    class="list-group-item list-group-item-action py-2 px-3 text-start btn-sel-aw-cliente"
                    data-idx="${idx}"
                  >
                    <div class="fw-semibold small">${SoniaApp.escapeHtml(c.nombre)}</div>
                    <div class="text-secondary" style="font-size: 0.76rem;">${tel}${dir}</div>
                  </button>`;
              })
              .join('');
            listaEl.classList.remove('d-none');
          }
        } catch {
          listaEl?.classList.add('d-none');
          if (estadoEl) {
            estadoEl.className = 'small text-danger mt-1';
            estadoEl.textContent = 'Error de conexión al consultar AdminWisp.';
            estadoEl.classList.remove('d-none');
          }
        }
      }, 320);
    });

    listaEl?.addEventListener('click', (e) => {
      const btn = e.target.closest('.btn-sel-aw-cliente');
      if (!btn) return;
      const idx = Number.parseInt(btn.dataset.idx || '-1', 10);
      const sel = resultadosAwCache[idx];
      if (!sel) return;

      document.getElementById('crearCliNombre').value = sel.nombre || '';
      document.getElementById('crearCliTelefono').value = sel.telefono || '';
      document.getElementById('crearCliDireccion').value = sel.direccion || '';

      listaEl.classList.add('d-none');
      if (input) input.value = sel.nombre || '';
      if (estadoEl) {
        estadoEl.className = 'small text-success mt-1 fw-semibold';
        estadoEl.textContent = `Cliente cargado desde AdminWisp: ${sel.nombre}. Revisa los datos y guarda.`;
        estadoEl.classList.remove('d-none');
      }
    });
  }
})();

