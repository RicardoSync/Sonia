<?php
/**
 * Archivo: brand_head.php
 * Tipo: Layout Partial (Favicons, manifiesto PWA y fuente oficial de Sonia)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Etiquetas <head> de identidad tomadas de `recursos/web/head-snippet.html`,
 * adaptadas a la ruta base del proyecto. Requiere `$baseUrl` definido.
 * Carga Manrope (tipografía oficial de la app según la guía de marca).
 */
$brandWeb = htmlspecialchars(($baseUrl ?? '') . '/assets/img/brand/web', ENT_QUOTES, 'UTF-8');
?>
    <link rel="icon" href="<?= $brandWeb ?>/favicon.ico" sizes="48x48" />
    <link rel="icon" href="<?= $brandWeb ?>/favicon.svg" type="image/svg+xml" />
    <link rel="apple-touch-icon" href="<?= $brandWeb ?>/apple-touch-icon.png" />
    <link rel="manifest" href="<?= $brandWeb ?>/site.webmanifest" />
    <meta name="theme-color" content="#0F2D52" />

    <!-- Tipografía oficial: Manrope (SIL OFL) -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      rel="stylesheet"
      href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap"
    />
