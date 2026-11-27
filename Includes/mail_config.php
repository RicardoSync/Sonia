<?php
/**
 * Archivo: Includes/mail_config.php
 * Tipo: Configuración de Correo Electrónico (SMTP vía .env)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Lee los parámetros SMTP desde variables de entorno (`.env` o servidor Apache)
 * sin almacenar contraseñas ni correos sensibles en el código fuente.
 */

require_once __DIR__ . '/env.php';

$smtpEnabledRaw = strtolower(trim((string) (getenv('SONIA_SMTP_ENABLED') ?: '')));
$fallbackRaw = strtolower(trim((string) (getenv('SONIA_MAIL_FALLBACK_LOCAL') ?: 'false')));

return [
    'usar_smtp' => $smtpEnabledRaw !== ''
        ? in_array($smtpEnabledRaw, ['1', 'true', 'yes', 'on'], true)
        : (bool) (getenv('SONIA_SMTP_HOST') && getenv('SONIA_SMTP_USER') && getenv('SONIA_SMTP_PASS')),

    'smtp_host' => (string) (getenv('SONIA_SMTP_HOST') ?: 'smtp.gmail.com'),
    'smtp_port' => (int) (getenv('SONIA_SMTP_PORT') ?: 587),
    'smtp_secure' => (string) (getenv('SONIA_SMTP_SECURE') ?: 'tls'),

    'smtp_user' => (string) (getenv('SONIA_SMTP_USER') ?: ''),
    'smtp_pass' => (string) (getenv('SONIA_SMTP_PASS') ?: ''),

    'from_email' => (string) (getenv('SONIA_MAIL_FROM') ?: (getenv('SONIA_SMTP_USER') ?: 'no-reply@sonia.local')),
    'from_name' => (string) (getenv('SONIA_MAIL_FROM_NAME') ?: 'Sonia · Software Escobedo'),

    'permitir_fallback_local' => in_array($fallbackRaw, ['1', 'true', 'yes', 'on'], true),
];
