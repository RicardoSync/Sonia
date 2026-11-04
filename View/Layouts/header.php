<?php
/**
 * Archivo: header.php
 * Tipo: Layout Partial (Encabezado HTML y hojas de estilo AdminLTE 4)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Inicializa la conexión global desde `Includes/config.php`, calcula la ruta base
 * dinámica del proyecto (`$baseUrl`), obtiene los datos corporativos para el encabezado
 * y carga los recursos CSS de `/dist` (AdminLTE 4), Bootstrap Icons y DataTables.
 */

require_once __DIR__ . '/../../Includes/config.php';
require_once __DIR__ . '/../../Includes/auth.php';
require_once __DIR__ . '/../../DAO/EmpresaDAO.php';

// Protección forzosa: redirige a login.php si no existe sesión activa
exigirSesionVista();

$baseUrl = obtenerBaseUrlProyecto();

$empresaGlobalDAO = new EmpresaDAO($conexion);
$empresaGlobal = $empresaGlobalDAO->obtenerEmpresa();

$tituloVista = isset($paginaTitulo) && $paginaTitulo !== ''
    ? 'Sonia | ' . $paginaTitulo
    : 'Sonia';
$moduloActivo = $moduloActivo ?? 'dashboard';
?>
<!doctype html>
<html lang="es">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />
    <meta name="supported-color-schemes" content="light dark" />
    <meta name="author" content="Software Escobedo" />
    <meta name="description" content="Sonia - Gestión de Presupuestos desarrollado por Software Escobedo" />
    <title><?= htmlspecialchars($tituloVista, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Inicialización temprana de tema claro/oscuro sin parpadeo -->
    <script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/modulos/layout/theme-init.js"></script>

    <!-- Fuente Source Sans 3 -->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css"
      crossorigin="anonymous"
    />

    <!-- OverlayScrollbars -->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css"
      crossorigin="anonymous"
    />

    <!-- Bootstrap Icons -->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
      crossorigin="anonymous"
    />

    <!-- DataTables Bootstrap 5 -->
    <link
      rel="stylesheet"
      href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css"
      crossorigin="anonymous"
    />

    <!-- Plantilla Principal AdminLTE 4 desde /dist -->
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/dist/css/adminlte.min.css" />

    <style>
      .brand-image-sonia {
        max-height: 34px;
        width: auto;
      }
      .table td, .table th {
        vertical-align: middle;
      }
      .kpi-card-link {
        text-decoration: none;
      }
      .item-row-presupuesto input,
      .item-row-presupuesto textarea {
        font-size: 0.92rem;
      }
    </style>
  </head>
  <body
    class="layout-fixed sidebar-expand-lg bg-body-tertiary"
    data-base-url="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>"
  >
    <div class="app-wrapper">

