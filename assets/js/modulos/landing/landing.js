/**
 * Archivo: assets/js/modulos/landing/landing.js
 * Sistema: Sonia — Software Escobedo
 *
 * Animación única de la portada (inicio.php): los abonos aparecen uno a uno, el anillo
 * de pago se completa y el saldo baja. Sin JavaScript o con "reducir movimiento"
 * se muestra directamente el estado final que ya trae el HTML.
 */
(() => {
  const tarjeta = document.querySelector('.cuenta');
  if (!tarjeta) return;

  const TOTAL = 12400;
  const anillo = tarjeta.querySelector('[data-anillo]');
  const lblSaldo = tarjeta.querySelector('[data-saldo]');
  const lblPorcentaje = tarjeta.querySelector('[data-porcentaje]');
  const abonos = [...tarjeta.querySelectorAll('[data-abono]')];

  const circunferencia = 2 * Math.PI * Number(anillo.getAttribute('r'));
  const moneda = (n) =>
    n.toLocaleString('es-MX', { style: 'currency', currency: 'MXN', minimumFractionDigits: 2 });

  const pintar = (cobrado) => {
    const proporcion = Math.min(1, cobrado / TOTAL);
    anillo.style.strokeDasharray = `${circunferencia}`;
    anillo.style.strokeDashoffset = `${circunferencia * (1 - proporcion)}`;
    lblSaldo.textContent = moneda(TOTAL - cobrado);
    lblPorcentaje.textContent = `${Math.round(proporcion * 100)} %`;
  };

  const totalAbonado = abonos.reduce((s, li) => s + Number(li.dataset.monto || 0), 0);
  const sinMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (sinMovimiento) {
    pintar(totalAbonado);
    return;
  }

  // Estado inicial: nada cobrado
  tarjeta.classList.add('animando');
  pintar(0);

  let cobrado = 0;
  abonos.forEach((li, i) => {
    setTimeout(() => {
      li.classList.add('visible');
      cobrado += Number(li.dataset.monto || 0);
      pintar(cobrado);
    }, 700 + i * 900);
  });
})();
