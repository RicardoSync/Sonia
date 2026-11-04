/**
 * Archivo: assets/js/modulos/layout/layout.js
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Configura OverlayScrollbars del panel lateral de AdminLTE 4 y expone el objeto
 * utilitario global `window.SoniaApp` con funciones de formato, notificaciones,
 * escape seguro HTML y diccionario en español para DataTables.
 */
(() => {
  'use strict';

  document.addEventListener('DOMContentLoaded', () => {
    const sidebarWrapper = document.querySelector('.sidebar-wrapper');
    const isMobile = window.innerWidth <= 992;

    if (
      sidebarWrapper &&
      globalThis.OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined &&
      !isMobile
    ) {
      globalThis.OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
        scrollbars: {
          theme: 'os-theme-light',
          autoHide: 'leave',
          clickScroll: true,
        },
      });
    }
  });

  const baseUrl = document.body?.dataset?.baseUrl || '';

  // Interceptar respuestas HTTP 401 (sesión expirada) en peticiones internas para redirigir al login
  const fetchOriginal = globalThis.fetch?.bind(globalThis);
  if (fetchOriginal) {
    globalThis.fetch = async (...args) => {
      const resp = await fetchOriginal(...args);
      if (resp.status === 401 && !window.location.pathname.endsWith('/login.php')) {
        window.location.href = `${baseUrl}/login.php`;
      }
      return resp;
    };
  }

  const formateadorMXN = new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });

  window.SoniaApp = {
    baseUrl,

    apiUrl(controlador) {
      return `${baseUrl}/Controller/${controlador}`;
    },

    moneda(valor) {
      const num = Number.parseFloat(valor);
      return formateadorMXN.format(Number.isFinite(num) ? num : 0);
    },

    fechaLatina(valor) {
      if (!valor) return '—';
      const limpio = String(valor).trim().slice(0, 10);
      const partes = limpio.split('-');
      if (partes.length === 3) {
        return `${partes[2]}/${partes[1]}/${partes[0]}`;
      }
      return String(valor);
    },

    hoyISO() {
      const d = new Date();
      const y = d.getFullYear();
      const m = String(d.getMonth() + 1).padStart(2, '0');
      const day = String(d.getDate()).padStart(2, '0');
      return `${y}-${m}-${day}`;
    },

    rangoMesActual() {
      const d = new Date();
      const y = d.getFullYear();
      const m = String(d.getMonth() + 1).padStart(2, '0');
      const ultimoDia = new Date(y, d.getMonth() + 1, 0).getDate();
      return {
        inicio: `${y}-${m}-01`,
        fin: `${y}-${m}-${String(ultimoDia).padStart(2, '0')}`,
      };
    },

    escapeHtml(texto) {
      if (texto === null || texto === undefined) return '';
      return String(texto)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    },

    badgeEstado(estado) {
      const mapa = {
        pendiente: { clase: 'text-bg-warning', icono: 'bi-hourglass-split', texto: 'Pendiente' },
        aprobado: { clase: 'text-bg-success', icono: 'bi-check-circle-fill', texto: 'Aprobado' },
        pagado: { clase: 'text-bg-primary', icono: 'bi-cash-coin', texto: 'Pagado' },
        rechazado: { clase: 'text-bg-danger', icono: 'bi-x-circle-fill', texto: 'Rechazado' },
      };
      const conf = mapa[String(estado || '').toLowerCase()] || mapa.pendiente;
      return `<span class="badge ${conf.clase}"><i class="bi ${conf.icono} me-1"></i>${conf.texto}</span>`;
    },

    toast(icono, titulo) {
      if (globalThis.Swal) {
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: icono,
          title: titulo,
          showConfirmButton: false,
          timer: 2800,
          timerProgressBar: true,
        });
      } else {
        alert(titulo);
      }
    },

    alertaError(mensaje) {
      if (globalThis.Swal) {
        Swal.fire({
          icon: 'error',
          title: 'Atención',
          text: mensaje || 'Ocurrió un error inesperado.',
          confirmButtonText: 'Entendido',
        });
      } else {
        alert(mensaje);
      }
    },

    async confirmar(titulo, texto, textoConfirmar = 'Sí, continuar') {
      if (globalThis.Swal) {
        const res = await Swal.fire({
          icon: 'warning',
          title: titulo,
          text: texto,
          showCancelButton: true,
          confirmButtonColor: '#dc3545',
          cancelButtonColor: '#6c757d',
          confirmButtonText: textoConfirmar,
          cancelButtonText: 'Cancelar',
        });
        return Boolean(res.isConfirmed);
      }
      return confirm(`${titulo}\n${texto}`);
    },

    idiomaDataTables: {
      processing: 'Procesando...',
      search: 'Buscar:',
      lengthMenu: 'Mostrar _MENU_ registros',
      info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
      infoEmpty: 'Mostrando 0 a 0 de 0 registros',
      infoFiltered: '(filtrado de _MAX_ registros totales)',
      loadingRecords: 'Cargando...',
      zeroRecords: 'No se encontraron registros coincidentes',
      emptyTable: 'No hay registros disponibles',
      paginate: {
        first: 'Primero',
        previous: 'Anterior',
        next: 'Siguiente',
        last: 'Último',
      },
    },
  };
})();

