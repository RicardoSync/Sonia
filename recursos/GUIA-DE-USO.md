# Sonia: guía de uso del logotipo

## La idea
La **o** de Sonia es un anillo de pago. El tramo verde es el saldo que se completa con cada abono.
El logotipo cuenta lo que hace el software (clientes, presupuestos y abonos) sin usar clichés de dinero.

## Versiones

| Archivo | Uso |
|---|---|
| `sonia-logo.svg` | **Principal.** Fondos blancos o claros |
| `sonia-logo-reverse.svg` | Fondos azul marino u oscuros (blanco con verde claro) |
| `sonia-logo-navy.svg` | Una sola tinta (sellos, impresión económica) |
| `sonia-logo-black.svg` / `sonia-logo-white.svg` | Negro o blanco puro (fax, grabado, fotocopias, sobre fotografía) |
| `sonia-lockup-horizontal.svg` | Ícono + nombre en encabezados de la app y del sitio web |
| `sonia-lockup-stacked.svg` | Ícono sobre el nombre en pantallas de inicio y formatos cuadrados |
| `sonia-symbol.svg` | El anillo solo: avatares, sellos de agua en PDF |
| `sonia-symbol-small.svg` | Anillo más grueso para 16–32 px (favicon) |
| `sonia-app-icon.svg` | Ícono de app (anillo sobre azul marino) |
| `web/` | favicon.ico, favicon.svg, apple-touch-icon, íconos PWA, `site.webmanifest`, `head-snippet.html` |
| `png/` | PNG transparentes en alta resolución |

## Colores

| | HEX | RGB | CMYK (aprox.) | Pantone (aprox.) |
|---|---|---|---|---|
| **Azul Sonia** | `#0F2D52` | 15 45 82 | 82 45 0 68 | 2767 C |
| **Verde Abono** | `#1E9E6E` | 30 158 110 | 81 0 30 38 | 340 C |
| Verde Abono claro (solo sobre fondo oscuro) | `#3CC28C` | 60 194 140 | 69 0 28 24 | 7480 C |

Las equivalencias CMYK y Pantone son aproximadas. Confírmalas con una guía Pantone física o con tu imprenta antes de imprimir.
El texto siempre va en azul; el verde se reserva para el tramo del anillo y para acentos (estado "pagado", botones de cobro).

## Tipografía
- **Logotipo:** Manrope Bold, ya convertida en trazos. No hace falta tener la fuente instalada para usar el logo.
- **Para la app y los PDF:** Manrope (títulos y texto). Licencia SIL OFL, libre para uso comercial: https://fonts.google.com/specimen/Manrope

## Espacio de protección
Deja alrededor del logotipo un espacio libre igual a la **altura de la "o"** por todos los lados.
En el ícono de app, el anillo ocupa alrededor del 62 % del cuadro.

## Tamaño mínimo
- Logotipo: **90 px** de ancho en pantalla y **22 mm** impreso.
- Por debajo de 32 px usa solo el anillo (`sonia-symbol-small.svg`).

## Fondos permitidos
- Blanco o gris muy claro: versión principal.
- Azul Sonia o fondos oscuros: versión reverse.
- Fotografía: blanco puro, solo sobre zonas oscuras y tranquilas de la imagen.

## No hacer
- No cambiar los colores ni poner el tramo verde en otra posición.
- No rellenar la o, cerrar los cortes del anillo ni girarlo.
- No deformar, estirar, inclinar ni añadir sombras, contornos o degradados.
- No reescribir "Sonia" con otra fuente ni cambiar la separación entre letras.
- No colocarlo sobre fondos que compitan con él (verde medio, fotos con mucho detalle).

## Notas de entrega
- Archivos maestros en SVG (vectoriales, sin texto vivo, 2 colores).
- El script `../build_sonia.py` regenera todos los archivos a partir de la fuente Manrope.
- **Pendiente:** búsqueda profesional de marca (IMPI en México o la oficina de tu país) antes de registrarla.
