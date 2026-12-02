<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="recursos/sonia-logo-reverse.svg" />
    <img src="recursos/sonia-logo.svg" alt="Sonia" width="260" />
  </picture>
</p>

<p align="center"><strong>Clientes, presupuestos y abonos en orden.</strong></p>

<p align="center">
  <img alt="PHP 8.1+" src="https://img.shields.io/badge/PHP-8.1%2B-0F2D52" />
  <img alt="MySQL / MariaDB" src="https://img.shields.io/badge/MySQL%20%2F%20MariaDB-0F2D52" />
  <img alt="AdminLTE 4" src="https://img.shields.io/badge/AdminLTE-4-1E9E6E" />
  <img alt="Gratis" src="https://img.shields.io/badge/uso-gratis-1E9E6E" />
</p>

Sonia es un sistema web para negocios de servicios que cotizan y cobran en partes. Sirve para registrar clientes, armar presupuestos en PDF con el logotipo de tu empresa, registrar cada abono con su recibo y saber en todo momento cuánto te deben.

Usarlo es gratis: solo te registras con tu correo. Cada cuenta tiene su propia base de datos.

<p align="center">
  <img src="recursos/capturas/inicio.png" alt="Página de inicio de Sonia: a la izquierda el título y el botón para entrar; a la derecha, un presupuesto de ejemplo con su anillo de cobro y tres abonos" width="900" />
</p>

---

## Contenido

- [Funciones](#funciones)
- [Cómo se usa](#cómo-se-usa)
- [Modo demo](#modo-demo)
- [Instalación](#instalación)
- [Configuración](#configuración)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Cómo funciona por dentro](#cómo-funciona-por-dentro)
- [Seguridad](#seguridad)
- [Identidad visual](#identidad-visual)
- [Autor](#autor)

---

## Funciones

### Presupuestos
- Folio consecutivo automático por año (`PRES-2026-001`) y vigencia en días.
- Estados de seguimiento: pendiente, aprobado, rechazado y pagado.
- Conceptos tomados del catálogo o escritos a mano, con cantidad y precio unitario.
- **Descuento general** en porcentaje o en monto fijo. Se aplica antes del IVA.
- IVA de 0, 8 o 16 %, o un monto de impuesto manual.
- Duplicar un presupuesto con un clic: conserva conceptos y descuento, y le asigna folio nuevo.
- Filtros por rango de fechas, estado y cliente.
- **PDF** con tu logotipo, datos fiscales, tabla de conceptos, desglose, importe con letra y espacio para firmas.

### Abonos y recibos
- Pagos semanales, quincenales o mensuales, con método de pago, referencia y notas.
- Cada abono guarda el saldo anterior y el restante, y genera un **recibo en PDF** (`REC-2026-001`).
- Cuando el saldo llega a cero, el presupuesto pasa solo a **pagado**.

### Clientes
- Ficha con teléfono, correo y dirección.
- Perfil con todos sus presupuestos, sus abonos y un resumen de lo cotizado, lo aprobado, lo pagado y el saldo.
- **Estado de cuenta en PDF**: presupuestos aprobados con lo abonado y el saldo de cada uno, cotizaciones por aprobar (solo como información), historial de abonos y saldo pendiente con letra.

### Catálogo de productos y servicios
- Código, nombre, descripción, tipo (producto o servicio), unidad y precio.
- Se usa para insertar conceptos en los presupuestos sin volver a escribirlos.

### Tablero
- Indicadores del periodo: total cotizado, pendientes, aprobados, pagados y rechazados.
- Gráfica de los últimos tres meses: cotizado, aprobado o pagado, y cobrado en abonos.

### Empresa
- Nombre, RFC, dirección, teléfono, correo y logotipo (PNG, JPG o WEBP). Aparecen en todos los PDF.

### Integración con AdminWisp
- Configuración opcional de la API de AdminWisp (endpoint, token, subdominio y usuario administrador), con prueba de conexión. Pensada para proveedores de internet inalámbrico.

### Cuenta y acceso
- Registro con verificación por correo (el enlace vale 5 minutos).
- Cambio de contraseña y eliminación de la cuenta con confirmación por correo. Al eliminarla se borra también su base de datos.
- Tema claro, oscuro o automático.

---

## Cómo se usa

```
Página de inicio (inicio.php)  →  Entrar o registrarse (login.php)  →  Panel (index.php)
```

1. **Crea tu cuenta.** En la pantalla de acceso eliges "Crear cuenta", escribes tu correo y una contraseña de al menos 8 caracteres, y confirmas con el enlace que te llega.
2. **Configura tu empresa.** En *Empresa y logotipo* capturas tus datos y subes tu logo.
3. **Da de alta clientes y tu catálogo.**
4. **Arma un presupuesto**, aplica descuento e IVA si hace falta, y descarga o comparte el PDF.
5. **Registra los abonos** conforme te paguen. Cada uno genera su recibo.
6. **Entrega el estado de cuenta** desde el perfil del cliente.

Si alguien entra a la raíz del sitio sin sesión, ve la página de inicio. Con sesión iniciada, la raíz abre el panel.

---

## Modo demo

En la pantalla de acceso, el botón **Demo** abre Sonia con datos de ejemplo, sin registrarse.

- Usa una base de datos compartida (`sonia_demo`) que se crea desde `Includes/database.sql` y **se reinicia cada hora**.
- No se pueden modificar ni eliminar la cuenta, subir logotipos ni conectar AdminWisp.
- El resto (clientes, presupuestos, abonos y PDF) se puede probar con libertad.

---

## Instalación

### Requisitos

| Componente | Versión / detalle |
|---|---|
| PHP | 8.1 o superior, con `mysqli`, `mbstring`, `dom` y `gd`. `intl` es opcional: sin él, el importe con letra se muestra en cifras. |
| Base de datos | MySQL 5.7+ o MariaDB 10.3+ |
| Servidor web | Apache con `AllowOverride All` (para que se apliquen los `.htaccess`), o un equivalente en Nginx |
| Composer | Instala Dompdf (PDF) y PHPMailer (correo) |
| Correo | Una cuenta SMTP para enviar los enlaces de verificación |

### Pasos

```bash
# 1. Clonar el repositorio dentro de la carpeta pública del servidor
git clone https://github.com/RicardoSync/Sonia.git
cd Sonia

# 2. Instalar dependencias
composer install

# 3. Crear el archivo de entorno y completarlo (ver Configuración)
cp .env.example .env

# 4. Permitir que el servidor web escriba los archivos de cuentas
chmod 666 Includes/tenants.json
touch Includes/pending_registrations.json Includes/pending_deletions.json
chmod 666 Includes/pending_registrations.json Includes/pending_deletions.json
```

5. **Usuario de base de datos.** Sonia crea una base de datos por cada cuenta registrada y otra para el demo, así que el usuario configurado en `.env` necesita permisos `CREATE`, `DROP`, `ALTER`, `SELECT`, `INSERT`, `UPDATE` y `DELETE`.
6. **Base de datos inicial (opcional).** `Includes/database.sql` crea la base `sonia` con datos de ejemplo. `Includes/tenants.json` la asocia con `localhost` por compatibilidad. Las cuentas nuevas no la necesitan.
7. Abre `http://tu-servidor/Sonia/` en el navegador.

> Las bases de datos que ya existían se actualizan solas: al abrir un módulo, Sonia agrega las columnas o tablas nuevas que falten (por ejemplo, las del descuento general).

---

## Configuración

Todo se configura en `.env`, en la raíz del proyecto (`.env.example` trae la plantilla):

| Variable | Para qué sirve |
|---|---|
| `SONIA_DB_HOST` | Servidor MySQL (por defecto `localhost`) |
| `SONIA_DB_USER` / `SONIA_DB_PASS` | Usuario y contraseña de MySQL |
| `SONIA_SMTP_ENABLED` | `true` para enviar correos por SMTP |
| `SONIA_SMTP_HOST` / `SONIA_SMTP_PORT` / `SONIA_SMTP_SECURE` | Servidor SMTP, puerto y cifrado (`tls` o `ssl`) |
| `SONIA_SMTP_USER` / `SONIA_SMTP_PASS` | Credenciales SMTP |
| `SONIA_MAIL_FROM` / `SONIA_MAIL_FROM_NAME` | Remitente de los correos |
| `SONIA_MAIL_FALLBACK_LOCAL` | `true` para guardar los enlaces en `Includes/mail_debug.log` cuando falla el envío (útil en desarrollo) |

`.env` está excluido de Git y bloqueado por `.htaccess`. Nunca lo subas al repositorio.

---

## Estructura del proyecto

Sonia sigue el patrón **DTO → DAO → Controller → View**:

```
Sonia/
├── inicio.php              Página de inicio pública
├── login.php               Acceso, registro y demo
├── index.php               Tablero (panel principal)
├── verificar_cuenta.php    Confirmación del registro por correo
├── eliminar_cuenta.php     Confirmación de la baja por correo
├── Controller/             Entrada HTTP/AJAX y generación de PDF
├── DAO/                    Consultas a MySQL (con transacciones)
├── DTO/                    Objetos de datos y validación
├── View/                   Pantallas y modales por módulo
│   └── Layouts/            Encabezado, menú lateral, barra superior y pie
├── Includes/               Configuración, sesión, cuentas, demo, correo y PDF
├── assets/
│   ├── css/                sonia-theme.css (panel) y landing.css (inicio)
│   ├── js/modulos/         Un archivo JavaScript por módulo
│   └── img/brand/          Logotipos, favicons y manifiesto web
├── dist/                   Plantilla AdminLTE 4
└── recursos/               Identidad de marca: logos, guía de uso y capturas
```

**Tecnologías:** PHP 8, MySQL/MariaDB, Bootstrap 5 con AdminLTE 4, DataTables, Chart.js, Bootstrap Icons, Dompdf y PHPMailer.

---

## Cómo funciona por dentro

- **Una base de datos por cuenta.** Al confirmar el registro, `TenantManager` crea una base nueva con el esquema de `Includes/database.sql` y anota en `Includes/tenants.json` qué base corresponde a qué correo. Al iniciar sesión, `config.php` se conecta a la base de esa cuenta.
- **Cálculo de totales.** `subtotal − descuento = base`, `base × tasa de IVA = impuesto`, `base + impuesto = total`. Los abonos y saldos se calculan sobre ese total.
- **Saldo de un cliente.** Solo cuentan los presupuestos aprobados. Los pendientes aparecen como informativos y los rechazados no se incluyen.
- **PDF.** Se generan en el servidor con Dompdf, en tamaño carta y con numeración de páginas.

---

## Seguridad

- Token CSRF en los formularios de acceso.
- Campos trampa (honeypot) y tiempo mínimo de llenado para frenar bots.
- Bloqueo temporal tras 5 intentos fallidos en 15 minutos, por IP y por cuenta.
- Verificación de contraseñas en tiempo constante para no revelar qué correos existen.
- Contraseñas guardadas con bcrypt y nuevo ID de sesión al iniciar sesión.
- Cierre de sesión tras 2 horas de inactividad.
- Cabeceras de seguridad (CSP, `X-Frame-Options`, `nosniff`) y `.htaccess` que bloquea `.env`, `composer.*` y la carpeta `Includes/`.

---

## Identidad visual

La carpeta [`recursos/`](recursos/) tiene la identidad de marca completa. Las reglas de uso están en [`recursos/GUIA-DE-USO.md`](recursos/GUIA-DE-USO.md).

<p>
  <img src="recursos/sonia-symbol.svg" alt="Anillo de Sonia" width="56" />
  &nbsp;
  <img src="recursos/sonia-app-icon.svg" alt="Ícono de app de Sonia" width="56" />
</p>

La **o** de Sonia es un anillo de pago: el tramo verde es el saldo que se completa con cada abono.

| Color | HEX | Uso |
|---|---|---|
| Azul Sonia | `#0F2D52` | Texto, botones principales, menú lateral |
| Verde Abono | `#1E9E6E` | Pagos, estado "pagado", botones de cobro |
| Verde Abono claro | `#3CC28C` | Solo sobre fondos oscuros |

Tipografía: **Manrope** (licencia SIL OFL).

---

## Autor

Desarrollado por **Software Escobedo**.

¿Encontraste un error o tienes una idea? Abre un *issue* en [github.com/RicardoSync/Sonia](https://github.com/RicardoSync/Sonia/issues).

> Este repositorio aún no incluye un archivo de licencia. Si quieres reutilizar el código, consulta primero con el autor.
