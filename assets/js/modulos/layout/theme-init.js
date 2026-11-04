/**
 * Archivo: assets/js/modulos/layout/theme-init.js
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Inicializa el modo claro/oscuro de AdminLTE 4 antes del primer renderizado
 * para evitar destellos visuales al cargar cada vista.
 */
(() => {
  'use strict';
  const root = document.documentElement;
  if (root.getAttribute('data-lte-color-mode') === 'off') {
    return;
  }

  const STORAGE_KEY = 'lte-theme';
  let stored = null;
  try {
    stored = localStorage.getItem(STORAGE_KEY);
  } catch {
    // localStorage no disponible
  }

  const authored = root.getAttribute('data-bs-theme');
  let resolved = 'light';
  if (stored === 'dark' || stored === 'light') {
    resolved = stored;
  } else if (authored === 'dark' || authored === 'light') {
    resolved = authored;
  } else if (globalThis.matchMedia && globalThis.matchMedia('(prefers-color-scheme: dark)').matches) {
    resolved = 'dark';
  }

  root.setAttribute('data-bs-theme', resolved);
  root.style.colorScheme = resolved;
  if (resolved !== authored) {
    root.setAttribute('data-lte-theme-resolved', '');
  }
})();

