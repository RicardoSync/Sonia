/**
 * Archivo: assets/js/modulos/adminwisp/adminwisp.js
 * Módulo: Configuración de API AdminWisp (Registro único ID 1)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 */
(() => {
  'use strict';

  const ENDPOINT = SoniaApp.apiUrl('AdminwispApiController.php');
  let configurado = false;

  document.addEventListener('DOMContentLoaded', () => {
    cargarConfiguracion();

    document.getElementById('btnVerTokenAw')?.addEventListener('click', () => {
      const inp = document.getElementById('awToken');
      const ico = document.getElementById('icoVerTokenAw');
      if (!inp) return;
      const ver = inp.type === 'password';
      inp.type = ver ? 'text' : 'password';
      if (ico) ico.className = ver ? 'bi bi-eye-slash' : 'bi bi-eye';
    });

    document.getElementById('formAdminwispApi')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      const btn = document.getElementById('btnGuardarAdminwisp');

      const fd = new FormData(form);
      fd.append('accion', configurado ? 'actualizar' : 'crear');

      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando...';
      }

      try {
        const resp = await fetch(ENDPOINT, { method: 'POST', body: fd });
        const json = await resp.json();

        if (!json.ok) {
          SoniaApp.alertaError(json.mensaje || 'No se pudo guardar la configuración.');
          return;
        }

        SoniaApp.toast('success', json.mensaje);
        document.getElementById('awToken').value = '';
        await cargarConfiguracion();
      } catch {
        SoniaApp.alertaError('Error de conexión con el servidor.');
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = `<i class="bi bi-check-lg me-1"></i>${configurado ? 'Actualizar credenciales' : 'Guardar credenciales'}`;
        }
      }
    });

    document.getElementById('btnProbarAdminwisp')?.addEventListener('click', async () => {
      const btn = document.getElementById('btnProbarAdminwisp');
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Probando...';
      }

      try {
        const resp = await fetch(`${ENDPOINT}?accion=probar`);
        const json = await resp.json();
        if (json.ok) {
          SoniaApp.toast('success', json.mensaje);
        } else {
          SoniaApp.alertaError(json.mensaje || 'No se pudo establecer conexión con AdminWisp.');
        }
      } catch {
        SoniaApp.alertaError('Error de red al probar la conexión con AdminWisp.');
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i class="bi bi-plug me-1"></i>Probar conexión';
        }
      }
    });
  });

  async function cargarConfiguracion() {
    try {
      const resp = await fetch(`${ENDPOINT}?accion=obtener`);
      const json = await resp.json();
      if (!json.ok) return;

      configurado = Boolean(json.configurado && json.data);
      const d = json.data;

      const badge = document.getElementById('badgeEstadoApi');
      const titulo = document.getElementById('tituloFormAdminwisp');
      const btnGuardar = document.getElementById('btnGuardarAdminwisp');
      const btnProbar = document.getElementById('btnProbarAdminwisp');
      const reqAst = document.getElementById('reqTokenAst');
      const ayudaToken = document.getElementById('ayudaTokenEditar');
      const inpToken = document.getElementById('awToken');
      const vistaVacia = document.getElementById('vistaVaciaAdminwisp');
      const vistaResumen = document.getElementById('vistaResumenAdminwisp');

      if (configurado && d) {
        if (badge) {
          badge.className = 'badge text-bg-success';
          badge.textContent = 'Configurada';
        }
        if (titulo) titulo.textContent = 'Editar credenciales (ID 1)';
        if (btnGuardar) btnGuardar.innerHTML = '<i class="bi bi-check-lg me-1"></i>Actualizar credenciales';
        btnProbar?.classList.remove('d-none');
        reqAst?.classList.add('d-none');
        ayudaToken?.classList.remove('d-none');
        if (inpToken) inpToken.required = false;

        document.getElementById('awEndpoint').value = d.endpoint || '';
        document.getElementById('awSubdominio').value = d.subdominio || '';
        document.getElementById('awIdAdmin').value = d.id_usuario_admin || '';

        document.getElementById('verAwEndpoint').textContent = d.endpoint || '—';
        document.getElementById('verAwRutaClientes').textContent = `${d.endpoint}/api/api_admin_clientes_v2.php`;
        document.getElementById('verAwSubdominio').textContent = d.subdominio || '—';
        document.getElementById('verAwIdAdmin').textContent = String(d.id_usuario_admin || '—');
        document.getElementById('verAwTokenMask').textContent = d.token_enmascarado || '—';
        document.getElementById('verAwUpdated').textContent = d.updated_at ? SoniaApp.fechaLatina(d.updated_at) : '—';

        vistaVacia?.classList.add('d-none');
        vistaResumen?.classList.remove('d-none');
      } else {
        if (badge) {
          badge.className = 'badge text-bg-secondary';
          badge.textContent = 'Sin configurar';
        }
        if (titulo) titulo.textContent = 'Crear credenciales (ID 1)';
        if (btnGuardar) btnGuardar.innerHTML = '<i class="bi bi-check-lg me-1"></i>Guardar credenciales';
        btnProbar?.classList.add('d-none');
        reqAst?.classList.remove('d-none');
        ayudaToken?.classList.add('d-none');
        if (inpToken) inpToken.required = true;

        vistaVacia?.classList.remove('d-none');
        vistaResumen?.classList.add('d-none');
      }
    } catch {
      SoniaApp.alertaError('No se pudo consultar la configuración de API AdminWisp.');
    }
  }
})();

