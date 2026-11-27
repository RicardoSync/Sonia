/**
 * Archivo: assets/js/modulos/usuarios/usuarios.js
 * Módulo: Usuarios (Cuenta Única)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Lógica frontend para el módulo de Cuenta de Usuario única.
 * Muestra el único usuario vinculado al correo electrónico de acceso y permite
 * exclusivamente cambiar su contraseña (mínimo 8 caracteres).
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

    // Filtros por rango de fecha
    document.getElementById('formFiltroUsuarios')?.addEventListener('submit', (e) => {
      e.preventDefault();
      cargarUsuarios();
    });

    document.getElementById('btnLimpiarFiltroUsuarios')?.addEventListener('click', () => {
      document.getElementById('usrFechaInicio').value = '';
      document.getElementById('usrFechaFin').value = '';
      cargarUsuarios();
    });

    // Crear usuario único (solo permitido si no existe ninguno)
    document.getElementById('formCrearUsuario')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      const p1 = document.getElementById('crearUsrPassword').value;
      const p2 = document.getElementById('crearUsrPasswordConfirmar').value;

      if (p1.length < 8) {
        SoniaApp.alertaError('La contraseña debe tener al menos 8 caracteres.');
        return;
      }

      if (p1 !== p2) {
        SoniaApp.alertaError('Las contraseñas ingresadas no coinciden.');
        return;
      }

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
        cargarUsuarios();
      } catch {
        SoniaApp.alertaError('No fue posible registrar el usuario.');
      }
    });

    // Actualizar únicamente contraseña
    document.getElementById('formEditarUsuario')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      const p1 = document.getElementById('editUsrPassword').value;
      const p2 = document.getElementById('editUsrPasswordConfirmar').value;

      if (p1.length < 8) {
        SoniaApp.alertaError('La nueva contraseña debe tener mínimo 8 caracteres.');
        return;
      }

      if (p1 !== p2) {
        SoniaApp.alertaError('La confirmación de la nueva contraseña no coincide.');
        return;
      }

      const fd = new FormData(form);
      fd.append('accion', 'actualizar');

      try {
        const resp = await fetch(ENDPOINT, { method: 'POST', body: fd });
        const json = await resp.json();

        if (!json.ok) {
          SoniaApp.alertaError(json.mensaje);
          return;
        }

        form.reset();
        modalEditar?.hide();
        SoniaApp.toast('success', json.mensaje);
        cargarUsuarios();
      } catch {
        SoniaApp.alertaError('Error al actualizar la contraseña.');
      }
    });

    // Botón Cambiar Contraseña en la tabla
    document.querySelector('#tablaUsuarios tbody')?.addEventListener('click', async (e) => {
      const btnEditar = e.target.closest('.btn-editar-usuario');
      if (btnEditar) {
        await abrirModalEditar(btnEditar.dataset.id, modalEditar);
      }
    });
  });

  function inicializarTabla() {
    tabla = new DataTable('#tablaUsuarios', {
      language: SoniaApp.idiomaDataTables,
      order: [[0, 'asc']],
      paging: false,
      searching: false,
      info: false,
      columns: [
        { data: 'id' },
        {
          data: null,
          render: (row) => {
            const tuBadge = Number(row.id) === Number(usuarioSesionId)
              ? ' <span class="badge text-bg-info ms-1">Sesión activa</span>'
              : '';
            return `<span class="fw-semibold">${SoniaApp.escapeHtml(row.usuario)}</span>${tuBadge}`;
          },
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
          render: (row) => `
            <button type="button" class="btn btn-outline-warning btn-sm btn-editar-usuario" data-id="${row.id}" title="Cambiar contraseña">
              <i class="bi bi-key-fill me-1"></i>Cambiar Contraseña
            </button>`,
        },
      ],
    });
  }

  async function cargarUsuarios() {
    const params = new URLSearchParams({
      accion: 'listar',
      fecha_inicio: document.getElementById('usrFechaInicio')?.value || '',
      fecha_fin: document.getElementById('usrFechaFin')?.value || '',
    });

    try {
      const resp = await fetch(`${ENDPOINT}?${params.toString()}`);
      const json = await resp.json();

      if (json.ok && tabla) {
        usuarioSesionId = Number(json.usuario_actual_id || 0);
        const btnNuevo = document.getElementById('btnNuevoUsuario');
        if (btnNuevo) {
          btnNuevo.classList.toggle('d-none', !json.puede_crear);
        }
        tabla.clear();
        tabla.rows.add(json.data || []);
        tabla.draw();
      }
    } catch {
      SoniaApp.alertaError('No se pudo cargar la información de tu cuenta.');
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
      document.getElementById('editUsrUsuario').value = u.usuario || '';
      document.getElementById('editUsrPassword').value = '';
      document.getElementById('editUsrPasswordConfirmar').value = '';

      modalEditar?.show();
    } catch {
      SoniaApp.alertaError('Error al obtener los datos del usuario.');
    }
  }
})();
