/**
 * Archivo: assets/js/modulos/auth/login.js
 * Módulo: Autenticación y Registro Multi-Tenant
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Gestiona el inicio de sesión por correo/contraseña y el registro de nuevas cuentas
 * con validación por correo electrónico (expiración máxima de 5 minutos),
 * alternancia de paneles, visibilidad de contraseñas y cuenta regresiva anti-fuerza bruta.
 */
(() => {
  'use strict';

  const baseUrl = document.body?.dataset?.baseUrl || '';
  const ENDPOINT = `${baseUrl}/Controller/AuthController.php`;
  let intervaloBloqueo = null;

  document.addEventListener('DOMContentLoaded', () => {
    const panelLogin = document.getElementById('panelLogin');
    const panelRegistro = document.getElementById('panelRegistro');
    const tituloAuth = document.getElementById('tituloAuth');
    const subtituloAuth = document.getElementById('subtituloAuth');

    const formLogin = document.getElementById('formLoginSonia');
    const inputPass = document.getElementById('loginPassword');
    const btnToggle = document.getElementById('btnTogglePassword');
    const iconoToggle = document.getElementById('iconoTogglePassword');
    const btnSubmitLogin = document.getElementById('btnIngresarLogin');
    const alertaLogin = document.getElementById('alertaLogin');

    const formRegistro = document.getElementById('formRegistroSonia');
    const inputRegCorreo = document.getElementById('regCorreo');
    const inputRegPass = document.getElementById('regPassword');
    const inputRegPassConf = document.getElementById('regPasswordConfirmar');
    const btnToggleReg = document.getElementById('btnToggleRegPassword');
    const iconoToggleReg = document.getElementById('iconoToggleRegPassword');
    const btnCrearCuenta = document.getElementById('btnCrearCuenta');
    const alertaRegistro = document.getElementById('alertaRegistro');

    const btnMostrarRegistro = document.getElementById('btnMostrarRegistro');
    const btnVolverLogin = document.getElementById('btnVolverLogin');

    // Entrar al modo demo (sin cuenta ni registro)
    const btnEntrarDemo = document.getElementById('btnEntrarDemo');
    btnEntrarDemo?.addEventListener('click', async () => {
      const textoOriginal = btnEntrarDemo.innerHTML;
      btnEntrarDemo.disabled = true;
      btnEntrarDemo.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Abriendo...';

      const fd = new FormData();
      fd.append('accion', 'demo');
      fd.append('csrf_token', btnEntrarDemo.dataset.csrf || '');

      try {
        const resp = await fetch(ENDPOINT, { method: 'POST', body: fd });
        const json = await resp.json();
        if (json.ok) {
          window.location.href = json.redirect || `${baseUrl}/index.php`;
          return;
        }
        if (json.recargar_token) {
          setTimeout(() => window.location.reload(), 1200);
        }
        mostrarAlerta(alertaLogin, json.mensaje || 'No se pudo abrir el demo.');
      } catch {
        mostrarAlerta(alertaLogin, 'Error de conexión con el servidor. Intenta de nuevo.');
      }
      btnEntrarDemo.disabled = false;
      btnEntrarDemo.innerHTML = textoOriginal;
    });

    // Alternar entre Iniciar Sesión y Crear Cuenta
    btnMostrarRegistro?.addEventListener('click', () => {
      panelLogin?.classList.add('d-none');
      panelRegistro?.classList.remove('d-none');
      if (tituloAuth) tituloAuth.textContent = 'Crear cuenta nueva';
      if (subtituloAuth) subtituloAuth.textContent = 'Registra tu correo para abrir tu espacio privado.';
      ocultarAlerta(alertaRegistro);
      inputRegCorreo?.focus();
    });

    btnVolverLogin?.addEventListener('click', () => {
      panelRegistro?.classList.add('d-none');
      panelLogin?.classList.remove('d-none');
      if (tituloAuth) tituloAuth.textContent = 'Iniciar sesión';
      if (subtituloAuth) subtituloAuth.textContent = 'Accede con tu correo electrónico y contraseña.';
      document.getElementById('loginUsuario')?.focus();
    });

    // Mostrar/ocultar contraseña en Login
    btnToggle?.addEventListener('click', () => {
      if (!inputPass) return;
      const mostrar = inputPass.type === 'password';
      inputPass.type = mostrar ? 'text' : 'password';
      if (iconoToggle) {
        iconoToggle.className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
      }
    });

    // Mostrar/ocultar contraseña en Registro
    btnToggleReg?.addEventListener('click', () => {
      if (!inputRegPass) return;
      const mostrar = inputRegPass.type === 'password';
      inputRegPass.type = mostrar ? 'text' : 'password';
      if (iconoToggleReg) {
        iconoToggleReg.className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
      }
    });

    // Envío de Inicio de Sesión
    formLogin?.addEventListener('submit', async (e) => {
      e.preventDefault();
      ocultarAlerta(alertaLogin);

      const usuario = (document.getElementById('loginUsuario')?.value || '').trim();
      const password = inputPass?.value || '';

      if (!usuario || !password) {
        mostrarAlerta(alertaLogin, 'Ingresa tu correo electrónico y contraseña para continuar.');
        return;
      }

      establecerCargandoLogin(btnSubmitLogin, true);

      const fd = new FormData(formLogin);
      fd.append('accion', 'login');

      try {
        const resp = await fetch(ENDPOINT, {
          method: 'POST',
          body: fd,
        });
        const json = await resp.json();

        if (json.ok) {
          alertaLogin.className = 'alert alert-success py-2 px-3 small';
          alertaLogin.textContent = json.mensaje || 'Acceso concedido. Redirigiendo...';
          alertaLogin.classList.remove('d-none');
          window.location.href = json.redirect || `${baseUrl}/index.php`;
          return;
        }

        if (json.recargar_token) {
          setTimeout(() => window.location.reload(), 1200);
        }

        if (json.bloqueado && Number(json.segundos_restantes) > 0) {
          iniciarCuentaRegresivaBloqueo(alertaLogin, btnSubmitLogin, Number(json.segundos_restantes));
          return;
        }

        mostrarAlerta(alertaLogin, json.mensaje || 'Correo o contraseña incorrectos.');
        if (inputPass) {
          inputPass.value = '';
          inputPass.focus();
        }
      } catch {
        mostrarAlerta(alertaLogin, 'Error de conexión con el servidor. Intenta de nuevo.');
      } finally {
        if (!intervaloBloqueo) {
          establecerCargandoLogin(btnSubmitLogin, false);
        }
      }
    });

    // Envío de Crear Cuenta
    formRegistro?.addEventListener('submit', async (e) => {
      e.preventDefault();
      ocultarAlerta(alertaRegistro);

      const correo = (inputRegCorreo?.value || '').trim();
      const pass = inputRegPass?.value || '';
      const passConf = inputRegPassConf?.value || '';

      if (!correo || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) {
        mostrarAlerta(alertaRegistro, 'Ingresa un correo electrónico válido.');
        inputRegCorreo?.focus();
        return;
      }

      if (pass.length < 8) {
        mostrarAlerta(alertaRegistro, 'La contraseña debe tener al menos 8 caracteres.');
        inputRegPass?.focus();
        return;
      }

      if (pass !== passConf) {
        mostrarAlerta(alertaRegistro, 'Las contraseñas ingresadas no coinciden.');
        inputRegPassConf?.focus();
        return;
      }

      establecerCargandoRegistro(btnCrearCuenta, true);

      const fd = new FormData(formRegistro);
      fd.append('accion', 'registrar');

      try {
        const resp = await fetch(ENDPOINT, {
          method: 'POST',
          body: fd,
        });
        const json = await resp.json();

        if (!json.ok) {
          if (json.recargar_token) {
            setTimeout(() => window.location.reload(), 1200);
          }
          mostrarAlerta(alertaRegistro, json.mensaje || 'No se pudo completar el registro.');
          return;
        }

        alertaRegistro.className = 'alert alert-success py-2 px-3 small';
        alertaRegistro.textContent = json.mensaje || 'Revisa tu correo para validar tu cuenta (válido 5 minutos).';

        // En entorno localhost sin SMTP configurado, mostrar enlace directo de validación para pruebas
        if (json.enlace_local) {
          const br = document.createElement('br');
          const link = document.createElement('a');
          link.href = json.enlace_local;
          link.className = 'fw-semibold d-inline-block mt-2 text-decoration-underline';
          link.textContent = 'Abrir enlace de validación (modo local)';
          alertaRegistro.appendChild(br);
          alertaRegistro.appendChild(link);
        }

        alertaRegistro.classList.remove('d-none');
        formRegistro.reset();
      } catch {
        mostrarAlerta(alertaRegistro, 'Error de conexión con el servidor. Intenta de nuevo.');
      } finally {
        establecerCargandoRegistro(btnCrearCuenta, false);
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

  function establecerCargandoLogin(btn, activo) {
    if (!btn) return;
    btn.disabled = activo;
    btn.innerHTML = activo
      ? '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Verificando...'
      : '<i class="bi bi-box-arrow-in-right me-1"></i>Iniciar Sesión';
  }

  function establecerCargandoRegistro(btn, activo) {
    if (!btn) return;
    btn.disabled = activo;
    btn.innerHTML = activo
      ? '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Enviando correo...'
      : '<i class="bi bi-envelope-check me-1"></i>Crear cuenta';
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
        establecerCargandoLogin(btnSubmit, false);
        return;
      }
      pintar();
    }, 1000);
  }
})();
