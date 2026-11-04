/**
 * Archivo: assets/js/modulos/empresa/empresa.js
 * Módulo: Configuración de Empresa
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Carga y actualiza los datos fiscales, de contacto y la previsualización
 * del logotipo corporativo almacenado en `assets/img/`.
 */
(() => {
  'use strict';

  const ENDPOINT = SoniaApp.apiUrl('EmpresaController.php');

  document.addEventListener('DOMContentLoaded', () => {
    cargarDatosEmpresa();

    // Previsualización inmediata al elegir un nuevo logotipo
    document.getElementById('empLogotipo')?.addEventListener('change', (e) => {
      const archivo = e.target.files?.[0];
      if (!archivo) return;
      const lector = new FileReader();
      lector.onload = (ev) => {
        const img = document.getElementById('previewLogoEmpresa');
        if (img && ev.target?.result) {
          img.src = ev.target.result;
        }
      };
      lector.readAsDataURL(archivo);
    });

    // Envío del formulario con soporte multipart/form-data
    document.getElementById('formEmpresa')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget;
      const fd = new FormData(form);
      fd.append('accion', 'guardar');

      try {
        const resp = await fetch(ENDPOINT, { method: 'POST', body: fd });
        const json = await resp.json();

        if (!json.ok) {
          SoniaApp.alertaError(json.mensaje);
          return;
        }

        SoniaApp.toast('success', json.mensaje);
        if (json.data?.ruta_logotipo) {
          const lbl = document.getElementById('lblRutaLogo');
          const img = document.getElementById('previewLogoEmpresa');
          if (lbl) lbl.textContent = json.data.ruta_logotipo;
          if (img) img.src = `${SoniaApp.baseUrl}/${json.data.ruta_logotipo}?t=${Date.now()}`;
        }
        document.getElementById('empLogotipo').value = '';
      } catch {
        SoniaApp.alertaError('No fue posible guardar la configuración de la empresa.');
      }
    });
  });

  async function cargarDatosEmpresa() {
    try {
      const resp = await fetch(`${ENDPOINT}?accion=obtener`);
      const json = await resp.json();
      if (!json.ok || !json.data) return;

      const emp = json.data;
      document.getElementById('empNombre').value = emp.nombre || '';
      document.getElementById('empRfc').value = emp.rfc || '';
      document.getElementById('empTelefono').value = emp.telefono || '';
      document.getElementById('empCorreo').value = emp.correo || '';
      document.getElementById('empDireccion').value = emp.direccion || '';

      if (emp.ruta_logotipo) {
        document.getElementById('lblRutaLogo').textContent = emp.ruta_logotipo;
        document.getElementById('previewLogoEmpresa').src = `${SoniaApp.baseUrl}/${emp.ruta_logotipo}`;
      }
    } catch {
      SoniaApp.alertaError('Error al consultar los datos de la empresa.');
    }
  }
})();

