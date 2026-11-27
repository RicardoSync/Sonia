<?php
/**
 * Archivo: Includes/mail_config.php
 * Tipo: Configuración de Correo Electrónico (SMTP)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Parámetros de envío SMTP utilizados por `Includes/Mailer.php` (PHPMailer)
 * para despachar correos de verificación de cuentas nuevas.
 * Puedes definir las credenciales mediante variables de entorno o directamente aquí.
 */

return [
    // Habilita el envío vía SMTP con PHPMailer (requiere smtp_host, smtp_user y smtp_pass)
    'usar_smtp' => true,

    // Servidor SMTP de Gmail
    'smtp_host' => getenv('SONIA_SMTP_HOST') ?: 'smtp.gmail.com',

    // Puerto SMTP (587 para STARTTLS, 465 para SMTPS/SSL)
    'smtp_port' => (int) (getenv('SONIA_SMTP_PORT') ?: 587),

    // Cifrado: 'tls' (STARTTLS) o 'ssl' (SMTPS)
    'smtp_secure' => getenv('SONIA_SMTP_SECURE') ?: 'tls',

    // Usuario y App Password de Gmail
    'smtp_user' => getenv('SONIA_SMTP_USER') ?: 'richardobedoesc@gmail.com',
    'smtp_pass' => getenv('SONIA_SMTP_PASS') ?: 'ktkcknfnrhnrxgyr',

    // Remitente visible en los correos de verificación
    'from_email' => getenv('SONIA_MAIL_FROM') ?: 'richardobedoesc@gmail.com',
    'from_name' => getenv('SONIA_MAIL_FROM_NAME') ?: 'Sonia · Software Escobedo',

    // En entorno local sin SMTP configurado, guarda el enlace en Includes/mail_debug.log
    'permitir_fallback_local' => false,
];
