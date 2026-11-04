/**
 * Archivo: assets/js/modulos/auth/login.js
 * Módulo: Autenticación (Login)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Gestiona el envío asíncrono del formulario de inicio de sesión hacia `AuthController.php`,
 * alternancia de visibilidad de contraseña y cuenta regresiva automática en caso de
 * bloqueo temporal por detección de ataques de fuerza bruta.
 */
(() => {
  'use strict';

  const baseUrl = document.body?.dataset?.baseUrl || '';
  const ENDPOINT = `${baseUrl}/Controller/AuthController.php`;
  let intervaloBloqueo = null;

  document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formLoginSonia');
    const inputPass = document.getElementById('loginPassword');
    const btnToggle = document.getElementById('btnTogglePassword');
    const iconoToggle = document.getElementById('iconoTogglePassword');
    const btnSubmit = document.getElementById('btnIngresarLogin');
    const alerta = document.getElementById('alertaLogin');

    btnToggle?.addEventListener('click', () => {
      if (!inputPass) return;
      const mostrar = inputPass.type === 'password';
      inputPass.type = mostrar ? 'text' : 'password';
      if (iconoToggle) {
        iconoToggle.className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
      }
    });

    form?.addEventListener('submit', async (e) => {
      e.preventDefault();
      ocultarAlerta(alerta);

      const usuario = (document.getElementById('loginUsuario')?.value || '').trim();
      const password = inputPass?.value || '';

      if (!usuario || !password) {
        mostrarAlerta(alerta, 'Ingresa tu usuario y contraseña para continuar.');
        return;
      }

      establecerCargando(btnSubmit, true);

      const fd = new FormData(form);
      fd.append('accion', 'login');

      try {
        const resp = await fetch(ENDPOINT, {
          method: 'POST',
          body: fd,
        });
        const json = await resp.json();

        if (json.ok) {
          alerta.className = 'alert alert-success py-2 px-3 small';
          alerta.textContent = json.mensaje || 'Acceso concedido. Redirigiendo...';
          alerta.classList.remove('d-none');
          window.location.href = json.redirect || `${baseUrl}/index.php`;
          return;
        }

        if (json.recargar_token) {
          setTimeout(() => window.location.reload(), 1200);
        }

        if (json.bloqueado && Number(json.segundos_restantes) > 0) {
          iniciarCuentaRegresivaBloqueo(alerta, btnSubmit, Number(json.segundos_restantes));
          return;
        }

        mostrarAlerta(alerta, json.mensaje || 'Usuario o contraseña incorrectos.');
        if (inputPass) {
          inputPass.value = '';
          inputPass.focus();
        }
      } catch {
        mostrarAlerta(alerta, 'Error de conexión con el servidor. Intenta de nuevo.');
      } finally {
        if (!intervaloBloqueo) {
          establecerCargando(btnSubmit, false);
        }
      }
    });
  });

  function mostrarAlerta(el, mensaje) {
    if (!el) return;
    el.className = 'alert alert-danger py-2 px-3 small';
    el.textContent = mensaje;
    el.classList.remove('d-none');
  }

  function ocultarAlerta(el) {
    if (!el) return;
    el.classList.add('d-none');
    el.textContent = '';
  }

  function establecerCargando(btn, activo) {
    if (!btn) return;
    btn.disabled = activo;
    btn.innerHTML = activo
      ? '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Verificando...'
      : '<i class="bi bi-box-arrow-in-right me-1"></i>Iniciar Sesión';
  }

  function iniciarCuentaRegresivaBloqueo(alerta, btnSubmit, segundosIniciales) {
    if (intervaloBloqueo) {
      clearInterval(intervaloBloqueo);
    }

    let restantes = Math.max(1, Math.floor(segundosIniciales));
    if (btnSubmit) {
      btnSubmit.disabled = true;
    }

    const pintar = () => {
      const min = String(Math.floor(restantes / 60)).padStart(2, '0');
      const seg = String(restantes % 60).padStart(2, '0');
      mostrarAlerta(
        alerta,
        `Protección anti-fuerza bruta activada. Podrás volver a intentar en ${min}:${seg}.`
      );
      if (btnSubmit) {
        btnSubmit.innerHTML = `<i class="bi bi-lock-fill me-1"></i>Bloqueado (${min}:${seg})`;
      }
    };

    pintar();
    intervaloBloqueo = setInterval(() => {
      restantes -= 1;
      if (restantes <= 0) {
        clearInterval(intervaloBloqueo);
        intervaloBloqueo = null;
        ocultarAlerta(alerta);
        establecerCargando(btnSubmit, false);
        return;
      }
      pintar();
    }, 1000);
  }
})();

