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
  let tabla = null;

  document.addEventListener('DOMContentLoaded', () => {
    const modalCrearEl = document.getElementById('modalCrearCliente');
    const modalEditarEl = document.getElementById('modalEditarCliente');
    const modalCrear = modalCrearEl ? new bootstrap.Modal(modalCrearEl) : null;
    const modalEditar = modalEditarEl ? new bootstrap.Modal(modalEditarEl) : null;

    inicializarTabla();
    cargarClientes();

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
})();

