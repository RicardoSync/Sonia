/**
 * Archivo: assets/js/modulos/usuarios/usuarios.js
 * Módulo: Usuarios
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Lógica frontend CRUD para el módulo de Usuarios.
 * Gestiona tabla interactiva DataTables, filtros por fecha de alta y rol,
 * alta en `modal_crear.php`, actualización en `modal_editar.php` y baja segura.
 */
(() => {
  'use strict';

  const ENDPOINT = SoniaApp.apiUrl('UsuarioController.php');
  let tabla = null;
  let usuarioSesionId = 0;

  document.addEventListener('DOMContentLoaded', () => {
    const modalCrearEl = document.getElementById('modalCrearUsuario');
    const modalEditarEl = document.getElementById('modalEditarUsuario');
    const modalCrear = modalCrearEl ? new bootstrap.Modal(modalCrearEl) : null;
    const modalEditar = modalEditarEl ? new bootstrap.Modal(modalEditarEl) : null;

    inicializarTabla();
    cargarUsuarios();

    // Filtros por rango de fecha y rol
    document.getElementById('formFiltroUsuarios')?.addEventListener('submit', (e) => {
      e.preventDefault();
      cargarUsuarios();
    });

    document.getElementById('btnLimpiarFiltroUsuarios')?.addEventListener('click', () => {
      document.getElementById('usrFechaInicio').value = '';
      document.getElementById('usrFechaFin').value = '';
      document.getElementById('usrFiltroRol').value = '';
      cargarUsuarios();
    });

    // Crear nuevo usuario
    document.getElementById('formCrearUsuario')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      const p1 = document.getElementById('crearUsrPassword').value;
      const p2 = document.getElementById('crearUsrPasswordConfirmar').value;

      if (p1 !== p2) {
        SoniaApp.alertaError('Las contraseñas ingresadas no coinciden.');
        return;
      }

      const fd = new FormData(form);
      fd.set('estado', document.getElementById('crearUsrEstado').checked ? '1' : '0');
      fd.append('accion', 'crear');

      try {
        const resp = await fetch(ENDPOINT, { method: 'POST', body: fd });
        const json = await resp.json();

        if (!json.ok) {
          SoniaApp.alertaError(json.mensaje);
          return;
        }

        form.reset();
        document.getElementById('crearUsrEstado').checked = true;
        modalCrear?.hide();
        SoniaApp.toast('success', json.mensaje);
        cargarUsuarios();
      } catch {
        SoniaApp.alertaError('No fue posible registrar el usuario.');
      }
    });

    // Actualizar usuario existente
    document.getElementById('formEditarUsuario')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      const p1 = document.getElementById('editUsrPassword').value;
      const p2 = document.getElementById('editUsrPasswordConfirmar').value;

      if (p1 !== '' && p1 !== p2) {
        SoniaApp.alertaError('La confirmación de la nueva contraseña no coincide.');
        return;
      }

      const fd = new FormData(form);
      fd.set('estado', document.getElementById('editUsrEstado').checked ? '1' : '0');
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
        cargarUsuarios();
      } catch {
        SoniaApp.alertaError('Error al actualizar el usuario.');
      }
    });

    // Acciones en la tabla (Editar / Eliminar)
    document.querySelector('#tablaUsuarios tbody')?.addEventListener('click', async (e) => {
      const btnEditar = e.target.closest('.btn-editar-usuario');
      if (btnEditar) {
        await abrirModalEditar(btnEditar.dataset.id, modalEditar);
        return;
      }

      const btnEliminar = e.target.closest('.btn-eliminar-usuario');
      if (btnEliminar) {
        const id = btnEliminar.dataset.id;
        const nombre = btnEliminar.dataset.nombre || '';
        const ok = await SoniaApp.confirmar(
          'Eliminar usuario',
          `¿Seguro que deseas revocar y eliminar permanentemente a "${nombre}"?`,
          'Sí, eliminar'
        );
        if (!ok) return;
        await eliminarUsuario(id);
      }
    });
  });

  function inicializarTabla() {
    tabla = new DataTable('#tablaUsuarios', {
      language: SoniaApp.idiomaDataTables,
      order: [[0, 'asc']],
      pageLength: 10,
      columns: [
        { data: 'id' },
        {
          data: null,
          render: (row) => {
            const tuBadge = Number(row.id) === Number(usuarioSesionId)
              ? ' <span class="badge text-bg-info ms-1">Tú</span>'
              : '';
            return `<span class="fw-semibold">${SoniaApp.escapeHtml(row.nombre)}</span>${tuBadge}`;
          },
        },
        {
          data: 'usuario',
          render: (val) => `<code class="fw-semibold">@${SoniaApp.escapeHtml(val)}</code>`,
        },
        {
          data: 'rol',
          render: (val) => (val === 'admin'
            ? '<span class="badge text-bg-primary"><i class="bi bi-shield-lock me-1"></i>Administrador</span>'
            : '<span class="badge text-bg-secondary"><i class="bi bi-person me-1"></i>Vendedor</span>'),
        },
        {
          data: 'estado',
          className: 'text-center',
          render: (val) => (Number(val) === 1
            ? '<span class="badge text-bg-success">Activo</span>'
            : '<span class="badge text-bg-danger">Inactivo</span>'),
        },
        {
          data: 'ultimo_login',
          render: (val) => {
            if (!val) return '<span class="text-secondary small">Sin ingresos aún</span>';
            const hora = String(val).slice(11, 16);
            return `${SoniaApp.fechaLatina(val)} <small class="text-secondary">${SoniaApp.escapeHtml(hora)}</small>`;
          },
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
          render: (row) => {
            const esPropio = Number(row.id) === Number(usuarioSesionId);
            const btnDel = esPropio
              ? `<button type="button" class="btn btn-outline-secondary" disabled title="Tu sesión actual"><i class="bi bi-trash"></i></button>`
              : `<button type="button" class="btn btn-outline-danger btn-eliminar-usuario" data-id="${row.id}" data-nombre="${SoniaApp.escapeHtml(row.nombre)}" title="Eliminar usuario"><i class="bi bi-trash"></i></button>`;

            return `
              <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-outline-warning btn-editar-usuario" data-id="${row.id}" title="Editar usuario">
                  <i class="bi bi-pencil-square"></i>
                </button>
                ${btnDel}
              </div>`;
          },
        },
      ],
    });
  }

  async function cargarUsuarios() {
    const params = new URLSearchParams({
      accion: 'listar',
      fecha_inicio: document.getElementById('usrFechaInicio')?.value || '',
      fecha_fin: document.getElementById('usrFechaFin')?.value || '',
      rol: document.getElementById('usrFiltroRol')?.value || '',
    });

    try {
      const resp = await fetch(`${ENDPOINT}?${params.toString()}`);
      const json = await resp.json();

      if (json.ok && tabla) {
        usuarioSesionId = Number(json.usuario_actual_id || 0);
        tabla.clear();
        tabla.rows.add(json.data || []);
        tabla.draw();
      }
    } catch {
      SoniaApp.alertaError('No se pudo cargar el listado de usuarios.');
    }
  }

  async function abrirModalEditar(id, modalEditar) {
    try {
      const resp = await fetch(`${ENDPOINT}?accion=obtener&id=${encodeURIComponent(id)}`);
      const json = await resp.json();

      if (!json.ok || !json.data) {
        SoniaApp.alertaError(json.mensaje || 'Usuario no encontrado.');
        return;
      }

      const u = json.data;
      document.getElementById('editUsrId').value = u.id;
      document.getElementById('editUsrNombre').value = u.nombre || '';
      document.getElementById('editUsrUsuario').value = u.usuario || '';
      document.getElementById('editUsrRol').value = u.rol || 'admin';
      document.getElementById('editUsrEstado').checked = Number(u.estado) === 1;
      document.getElementById('editUsrPassword').value = '';
      document.getElementById('editUsrPasswordConfirmar').value = '';

      modalEditar?.show();
    } catch {
      SoniaApp.alertaError('Error al obtener los datos del usuario.');
    }
  }

  async function eliminarUsuario(id) {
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
      cargarUsuarios();
    } catch {
      SoniaApp.alertaError('Error al intentar eliminar el usuario.');
    }
  }
})();

