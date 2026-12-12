<?php
/**
 * Archivo: inicio.php
 * Tipo: View Pública (Página de inicio / landing de Sonia)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Primera pantalla del sistema (DirectoryIndex en .htaccess). Presenta Sonia,
 * sus funciones y el enlace al código en GitHub. El botón "Entrar o registrarse"
 * lleva a login.php, donde están el inicio de sesión y el registro.
 * Flujo: inicio.php -> login.php -> index.php (panel).
 */

require_once __DIR__ . '/Includes/auth.php';

$baseUrl = obtenerBaseUrlProyecto();
$autenticado = estaAutenticado();

$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$urlEntrar = $baseUrl . ($autenticado ? '/index.php' : '/login.php');
$textoEntrar = $autenticado ? 'Ir a mi panel' : 'Entrar o registrarse';
$urlGithub = 'https://github.com/RicardoSync/Sonia';
$urlApp = SONIA_URL_APP_ANDROID;
?>
<!doctype html>
<html lang="es">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="author" content="Software Escobedo" />
    <meta
      name="description"
      content="Sonia: clientes, presupuestos y abonos en orden. Presupuestos en PDF con tu logotipo, registro de abonos y estado de cuenta por cliente. Gratis, solo regístrate."
    />
    <title>Sonia | Clientes, presupuestos y abonos en orden</title>
<?php require __DIR__ . '/View/Layouts/brand_head.php'; ?>
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
      crossorigin="anonymous"
    />
    <link rel="stylesheet" href="<?= $e($baseUrl) ?>/assets/css/landing.css" />
  </head>
  <body>
    <a class="saltar" href="#contenido">Saltar al contenido</a>

    <header class="barra">
      <div class="envoltura barra__fila">
        <a href="<?= $e($baseUrl) ?>/inicio.php" class="barra__marca" aria-label="Sonia, página de inicio">
          <img src="<?= $e($baseUrl) ?>/assets/img/brand/sonia-logo.svg" alt="Sonia" width="112" height="32" />
        </a>
        <nav class="barra__nav" aria-label="Secciones">
          <a href="#funciones">Funciones</a>
          <a href="#como-funciona">Cómo funciona</a>
          <a href="#app-android">App Android</a>
          <a href="<?= $e($urlGithub) ?>" target="_blank" rel="noopener">GitHub</a>
        </nav>
        <a href="<?= $e($urlEntrar) ?>" class="boton boton--primario boton--chico"><?= $e($textoEntrar) ?></a>
      </div>
    </header>

    <main id="contenido">
      <!-- Portada: el anillo de pago se completa con cada abono -->
      <section class="portada">
        <div class="envoltura portada__rejilla">
          <div class="portada__texto">
            <h1>Clientes, presupuestos y abonos en orden.</h1>
            <p class="portada__intro">
              Sonia arma tus presupuestos en PDF con tu logotipo, registra cada abono de tus clientes
              y te dice en todo momento cuánto falta por cobrar.
            </p>
            <div class="portada__acciones">
              <a href="<?= $e($urlEntrar) ?>" class="boton boton--primario"><?= $e($textoEntrar) ?></a>
              <a href="<?= $e($urlGithub) ?>" class="boton boton--secundario" target="_blank" rel="noopener">
                <i class="bi bi-github" aria-hidden="true"></i>Ver en GitHub
              </a>
            </div>
            <p class="portada__nota">Es gratis. Solo necesitas registrarte con tu correo.</p>
          </div>

          <figure class="cuenta" aria-label="Ejemplo de un presupuesto con abonos">
            <div class="cuenta__cabeza">
              <div>
                <div class="cuenta__folio">PRES-2026-014</div>
                <div class="cuenta__cliente">Taller Hernández</div>
              </div>
              <span class="cuenta__estado">Aprobado</span>
            </div>

            <div class="cuenta__cuerpo">
              <svg class="anillo" viewBox="0 0 120 120" role="img" aria-labelledby="anilloTitulo">
                <title id="anilloTitulo">Porcentaje cobrado del presupuesto</title>
                <circle class="anillo__pista" cx="60" cy="60" r="46" />
                <circle class="anillo__avance" cx="60" cy="60" r="46" stroke-dasharray="289.03" stroke-dashoffset="67.63" data-anillo />
              </svg>
              <div class="cuenta__cifras">
                <div class="cuenta__dato">
                  <span>Total</span>
                  <strong class="num">$12,400.00</strong>
                </div>
                <div class="cuenta__dato cuenta__dato--saldo">
                  <span>Saldo</span>
                  <strong class="num" data-saldo>$2,900.00</strong>
                </div>
                <div class="cuenta__dato">
                  <span>Cobrado</span>
                  <strong class="num" data-porcentaje>77 %</strong>
                </div>
              </div>
            </div>

            <ol class="abonos" aria-label="Abonos registrados">
              <li class="abono" data-abono data-monto="4000">
                <span class="abono__fecha">15 nov</span>
                <span class="abono__recibo">REC-2026-021<small>Transferencia</small></span>
                <span class="abono__monto num">$4,000.00</span>
              </li>
              <li class="abono" data-abono data-monto="3500">
                <span class="abono__fecha">30 nov</span>
                <span class="abono__recibo">REC-2026-027<small>Efectivo</small></span>
                <span class="abono__monto num">$3,500.00</span>
              </li>
              <li class="abono" data-abono data-monto="2000">
                <span class="abono__fecha">15 dic</span>
                <span class="abono__recibo">REC-2026-033<small>Transferencia</small></span>
                <span class="abono__monto num">$2,000.00</span>
              </li>
            </ol>
            <figcaption class="cuenta__pie">Cada abono genera su recibo en PDF.</figcaption>
          </figure>
        </div>
      </section>

      <!-- Secuencia real de uso -->
      <section class="seccion" id="como-funciona" aria-labelledby="tituloComo">
        <div class="envoltura">
          <h2 id="tituloComo">Cómo funciona</h2>
          <ol class="pasos">
            <li>
              <h3>Crea tu cuenta</h3>
              <p>Te registras con tu correo y confirmas con el enlace que te llega. Tu información vive en una base de datos solo tuya.</p>
            </li>
            <li>
              <h3>Sube tu logotipo</h3>
              <p>Captura el nombre, RFC y datos de contacto de tu negocio. Aparecen en cada presupuesto y recibo.</p>
            </li>
            <li>
              <h3>Arma el presupuesto</h3>
              <p>Elige conceptos de tu catálogo o escríbelos libres. Sonia calcula descuento, IVA y total, y genera el PDF.</p>
            </li>
            <li>
              <h3>Cobra en abonos</h3>
              <p>Registra pagos semanales, quincenales o mensuales. El saldo se actualiza y el presupuesto se marca pagado al liquidarse.</p>
            </li>
          </ol>
        </div>
      </section>

      <!-- Funciones -->
      <section class="seccion seccion--niebla" id="funciones" aria-labelledby="tituloFunciones">
        <div class="envoltura funciones">
          <div class="funciones__intro">
            <h2 id="tituloFunciones">Lo que hace Sonia</h2>
            <p>Pensado para negocios de servicios que cotizan, cobran en partes y necesitan saber quién les debe.</p>
          </div>
          <dl class="lista">
            <div class="lista__fila">
              <dt><i class="bi bi-file-earmark-richtext" aria-hidden="true"></i>Presupuestos en PDF</dt>
              <dd>Folio automático, vigencia, estados de seguimiento y duplicado en un clic. IVA de 0, 8 o 16 % y descuento general en porcentaje o monto fijo.</dd>
            </div>
            <div class="lista__fila">
              <dt><i class="bi bi-cash-coin" aria-hidden="true"></i>Abonos y recibos</dt>
              <dd>Cada pago queda registrado con método, referencia y saldo restante, y genera su comprobante en PDF.</dd>
            </div>
            <div class="lista__fila">
              <dt><i class="bi bi-person-lines-fill" aria-hidden="true"></i>Estado de cuenta</dt>
              <dd>Un PDF por cliente con lo aprobado, lo abonado, el saldo pendiente y el historial completo de pagos.</dd>
            </div>
            <div class="lista__fila">
              <dt><i class="bi bi-box-seam" aria-hidden="true"></i>Catálogo</dt>
              <dd>Productos y servicios con código, unidad y precio para armar presupuestos sin volver a escribir.</dd>
            </div>
            <div class="lista__fila">
              <dt><i class="bi bi-grid-1x2" aria-hidden="true"></i>Tablero</dt>
              <dd>Lo cotizado, aprobado y cobrado de un vistazo, con la comparación de los últimos tres meses.</dd>
            </div>
            <div class="lista__fila">
              <dt><i class="bi bi-shield-lock" aria-hidden="true"></i>Cuenta protegida</dt>
              <dd>Verificación por correo, bloqueo ante intentos repetidos y una base de datos independiente por cuenta.</dd>
            </div>
            <div class="lista__fila">
              <dt><i class="bi bi-plug" aria-hidden="true"></i>AdminWisp</dt>
              <dd>Conexión opcional con la API de AdminWisp para proveedores de internet inalámbrico.</dd>
            </div>
          </dl>
        </div>
      </section>

      <!-- App cliente para Android -->
      <section class="seccion movil" id="app-android" aria-labelledby="tituloApp">
        <div class="envoltura">
          <div class="movil__cabeza">
            <div class="movil__texto">
              <span class="etiqueta"><i class="bi bi-android2" aria-hidden="true"></i>App para Android</span>
              <h2 id="tituloApp">Lleva el control desde tu celular.</h2>
              <p>
                Sonia también tiene app cliente para Android. Entras con la misma cuenta y ves tu tablero,
                armas presupuestos con tu catálogo y revisas cuánto te deben, estés donde estés.
              </p>
            </div>

            <div class="descarga">
              <img
                class="descarga__qr"
                src="<?= $e($baseUrl) ?>/assets/img/app/qr-descarga-android.svg"
                alt="Código QR para descargar la app de Sonia para Android"
                width="128"
                height="128"
              />
              <div class="descarga__texto">
                <strong>Escanea con tu celular</strong>
                <span>o descarga el instalador directamente.</span>
                <a href="<?= $e($urlApp) ?>" class="boton boton--primario boton--chico" target="_blank" rel="noopener">
                  <i class="bi bi-download" aria-hidden="true"></i>Descargar APK
                </a>
                <small>Android puede pedirte permitir apps de origen desconocido.</small>
              </div>
            </div>
          </div>

          <div class="escenario" aria-label="Capturas de la app">
            <figure class="telefono telefono--izq">
              <div class="telefono__marco">
                <picture>
                  <source srcset="<?= $e($baseUrl) ?>/assets/img/app/app-presupuestos.webp" type="image/webp" />
                  <img src="<?= $e($baseUrl) ?>/assets/img/app/app-presupuestos.jpg" alt="Lista de presupuestos con el porcentaje cobrado de cada uno" width="540" height="1101" loading="lazy" />
                </picture>
              </div>
              <figcaption><strong>Presupuestos</strong>Busca por folio o cliente y ve cuánto lleva cobrado cada uno.</figcaption>
            </figure>
            <figure class="telefono telefono--centro">
              <div class="telefono__marco">
                <picture>
                  <source srcset="<?= $e($baseUrl) ?>/assets/img/app/app-tablero.webp" type="image/webp" />
                  <img src="<?= $e($baseUrl) ?>/assets/img/app/app-tablero.jpg" alt="Tablero de la app con total cotizado, pendientes, clientes y gráfica de los últimos 3 meses" width="540" height="1101" loading="lazy" />
                </picture>
              </div>
              <figcaption><strong>Tablero</strong>Lo cotizado, pendiente y cobrado, con los últimos 3 meses.</figcaption>
            </figure>
            <figure class="telefono telefono--der">
              <div class="telefono__marco">
                <picture>
                  <source srcset="<?= $e($baseUrl) ?>/assets/img/app/app-catalogo.webp" type="image/webp" />
                  <img src="<?= $e($baseUrl) ?>/assets/img/app/app-catalogo.jpg" alt="Agregar concepto a un presupuesto desde el catálogo" width="540" height="1101" loading="lazy" />
                </picture>
              </div>
              <figcaption><strong>Nuevo presupuesto</strong>Agrega conceptos del catálogo o escríbelos a mano.</figcaption>
            </figure>
          </div>
        </div>
      </section>

      <!-- Llamado final -->
      <section class="cierre" aria-labelledby="tituloCierre">
        <div class="envoltura cierre__fila">
          <div>
            <h2 id="tituloCierre">Gratis. Solo regístrate.</h2>
            <p>
              Sin tarjeta y sin periodo de prueba. ¿Quieres verlo antes? En la pantalla de acceso
              puedes abrir el demo con datos de ejemplo.
            </p>
          </div>
          <div class="cierre__acciones">
            <a href="<?= $e($urlEntrar) ?>" class="boton boton--claro"><?= $e($textoEntrar) ?></a>
            <a href="<?= $e($urlGithub) ?>" class="cierre__github" target="_blank" rel="noopener">
              <i class="bi bi-github" aria-hidden="true"></i>El código está en GitHub
            </a>
          </div>
        </div>
      </section>
    </main>

    <footer class="pie">
      <div class="envoltura pie__fila">
        <img src="<?= $e($baseUrl) ?>/assets/img/brand/sonia-symbol.svg" alt="" width="28" height="28" />
        <p>Sonia, desarrollado por Software Escobedo.</p>
        <a href="<?= $e($urlGithub) ?>" target="_blank" rel="noopener">github.com/RicardoSync/Sonia</a>
      </div>
    </footer>

    <script src="<?= $e($baseUrl) ?>/assets/js/modulos/landing/landing.js" defer></script>
  </body>
</html>
