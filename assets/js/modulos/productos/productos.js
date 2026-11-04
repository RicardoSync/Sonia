/**
 * Archivo: assets/js/modulos/productos/productos.js
 * Módulo: Productos y Servicios
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Lógica frontend CRUD para el catálogo de Productos y Servicios.
 * Administra sugerencia automática de código SKU, filtros por rango de fechas
 * y tipo de ítem, tabla DataTables y modales `modal_crear.php` / `modal_editar.php`.
 */
(() => {
  'use strict';

  const ENDPOINT = SoniaApp.apiUrl('ProductoController.php');
  let tabla = null;

  document.addEventListener('DOMContentLoaded', () => {
    const modalCrearEl = document.getElementById('modalCrearProducto');
    const modalEditarEl = document.getElementById('modalEditarProducto');
    const modalCrear = modalCrearEl ? new bootstrap.Modal(modalCrearEl) : null;
    const modalEditar = modalEditarEl ? new bootstrap.Modal(modalEditarEl) : null;

    inicializarTabla();
    cargarProductos();

    // Abrir modal crear con código SKU sugerido automáticamente
    document.getElementById('btnAbrirCrearProducto')?.addEventListener('click', async () => {
      const form = document.getElementById('formCrearProducto');
      form?.reset();
      document.getElementById('crearProdEstado').checked = true;
      document.getElementById('crearProdUnidad').value = 'Servicio';
      await actualizarCodigoSugerido('servicio');
      modalCrear?.show();
    });

    // Cambiar código y unidad sugerida al alternar Producto / Servicio
    document.getElementById('crearProdTipo')?.addEventListener('change', async (e) => {
      const tipo = e.target.value;
      const inputUnidad = document.getElementById('crearProdUnidad');
      if (inputUnidad) {
        inputUnidad.value = tipo === 'producto' ? 'Pieza' : 'Servicio';
      }
      await actualizarCodigoSugerido(tipo);
    });

    // Filtros por fecha y tipo
    document.getElementById('formFiltroProductos')?.addEventListener('submit', (e) => {
      e.preventDefault();
      cargarProductos();
    });

    document.getElementById('btnLimpiarFiltroProductos')?.addEventListener('click', () => {
      document.getElementById('prodFechaInicio').value = '';
      document.getElementById('prodFechaFin').value = '';
      document.getElementById('prodFiltroTipo').value = '';
      cargarProductos();
    });

    // Guardar nuevo producto/servicio
    document.getElementById('formCrearProducto')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      const fd = new FormData(form);
      fd.set('estado', document.getElementById('crearProdEstado').checked ? '1' : '0');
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
        cargarProductos();
      } catch {
        SoniaApp.alertaError('No se pudo conectar con el servidor.');
      }
    });

    // Actualizar producto/servicio
    document.getElementById('formEditarProducto')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      const fd = new FormData(form);
      fd.set('estado', document.getElementById('editProdEstado').checked ? '1' : '0');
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
        cargarProductos();
      } catch {
        SoniaApp.alertaError('Error al actualizar el producto/servicio.');
      }
    });

    // Eventos en tabla (Editar / Eliminar)
    document.querySelector('#tablaProductos tbody')?.addEventListener('click', async (e) => {
      const btnEditar = e.target.closest('.btn-editar-producto');
      if (btnEditar) {
        await abrirModalEditar(btnEditar.dataset.id, modalEditar);
        return;
      }

      const btnEliminar = e.target.closest('.btn-eliminar-producto');
      if (btnEliminar) {
        const id = btnEliminar.dataset.id;
        const nombre = btnEliminar.dataset.nombre || '';
        const ok = await SoniaApp.confirmar(
          'Eliminar del catálogo',
          `¿Deseas eliminar "${nombre}"? Los presupuestos ya emitidos conservarán su historial.`,
          'Sí, eliminar'
        );
        if (!ok) return;
        await eliminarProducto(id);
      }
    });
  });

  function inicializarTabla() {
    tabla = new DataTable('#tablaProductos', {
      language: SoniaApp.idiomaDataTables,
      order: [[0, 'asc']],
      pageLength: 10,
      columns: [
        {
          data: 'codigo',
          render: (val) => `<code class="fw-bold text-primary">${SoniaApp.escapeHtml(val)}</code>`,
        },
        {
          data: null,
          render: (row) => {
            const desc = row.descripcion
              ? `<div class="small text-secondary">${SoniaApp.escapeHtml(row.descripcion)}</div>`
              : '';
            return `<div class="fw-semibold">${SoniaApp.escapeHtml(row.nombre)}</div>${desc}`;
          },
        },
        {
          data: 'tipo',
          render: (val) => (val === 'producto'
            ? '<span class="badge text-bg-info"><i class="bi bi-box me-1"></i>Producto</span>'
            : '<span class="badge text-bg-secondary"><i class="bi bi-tools me-1"></i>Servicio</span>'),
        },
        {
          data: 'unidad',
          render: (val) => SoniaApp.escapeHtml(val || 'Servicio'),
        },
        {
          data: 'precio',
          className: 'text-end fw-semibold',
          render: (val) => SoniaApp.moneda(val),
        },
        {
          data: 'estado',
          className: 'text-center',
          render: (val) => (Number(val) === 1
            ? '<span class="badge text-bg-success">Activo</span>'
            : '<span class="badge text-bg-danger">Inactivo</span>'),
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
              <button
                type="button"
                class="btn btn-outline-warning btn-editar-producto"
                data-id="${row.id}"
                title="Editar"
              >
                <i class="bi bi-pencil-square"></i>
              </button>
              <button
                type="button"
                class="btn btn-outline-danger btn-eliminar-producto"
                data-id="${row.id}"
                data-nombre="${SoniaApp.escapeHtml(row.nombre)}"
                title="Eliminar"
              >
                <i class="bi bi-trash"></i>
              </button>
            </div>
          `,
        },
      ],
    });
  }

  async function actualizarCodigoSugerido(tipo) {
    try {
      const resp = await fetch(`${ENDPOINT}?accion=sugerir_codigo&tipo=${encodeURIComponent(tipo)}`);
      const json = await resp.json();
      if (json.ok && json.codigo) {
        const input = document.getElementById('crearProdCodigo');
        if (input) input.value = json.codigo;
      }
    } catch {
      // Silencioso si no hay red
    }
  }

  async function cargarProductos() {
    const params = new URLSearchParams({
      accion: 'listar',
      fecha_inicio: document.getElementById('prodFechaInicio')?.value || '',
      fecha_fin: document.getElementById('prodFechaFin')?.value || '',
      tipo: document.getElementById('prodFiltroTipo')?.value || '',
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
      SoniaApp.alertaError('No se pudo cargar el catálogo de productos y servicios.');
    }
  }

  async function abrirModalEditar(id, modalEditar) {
    try {
      const resp = await fetch(`${ENDPOINT}?accion=obtener&id=${encodeURIComponent(id)}`);
      const json = await resp.json();
      if (!json.ok || !json.data) {
        SoniaApp.alertaError(json.mensaje || 'Registro no encontrado.');
        return;
      }

      const p = json.data;
      document.getElementById('editProdId').value = p.id;
      document.getElementById('editProdTipo').value = p.tipo || 'servicio';
      document.getElementById('editProdCodigo').value = p.codigo || '';
      document.getElementById('editProdUnidad').value = p.unidad || 'Servicio';
      document.getElementById('editProdNombre').value = p.nombre || '';
      document.getElementById('editProdPrecio').value = Number(p.precio || 0).toFixed(2);
      document.getElementById('editProdDescripcion').value = p.descripcion || '';
      document.getElementById('editProdEstado').checked = Number(p.estado) === 1;

      modalEditar?.show();
    } catch {
      SoniaApp.alertaError('Error al obtener el producto/servicio.');
    }
  }

  async function eliminarProducto(id) {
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
      cargarProductos();
    } catch {
      SoniaApp.alertaError('Error al eliminar el registro.');
    }
  }
})();

