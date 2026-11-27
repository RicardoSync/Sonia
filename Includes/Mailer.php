<?php
/**
 * Archivo: Includes/Mailer.php
 * Tipo: Helper de Envío de Correos (PHPMailer / SMTP)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Envía correos transaccionales HTML y texto plano (principalmente el enlace
 * de validación de cuenta con expiración máxima de 5 minutos) usando PHPMailer
 * y la configuración de `Includes/mail_config.php`.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

class SoniaMailer
{
    /** @var array<string, mixed> Configuración de correo */
    private array $config;

    /**
     * Constructor de SoniaMailer.
     */
    public function __construct()
    {
        $cfgPath = __DIR__ . '/mail_config.php';
        $this->config = file_exists($cfgPath) ? (array) require $cfgPath : [];
    }

    /**
     * Envía el correo con el enlace de validación de cuenta (vigencia máxima de 5 minutos).
     *
     * @param string $destinatario    Correo electrónico del usuario a validar
     * @param string $urlValidacion   URL absoluta hacia verificar_cuenta.php?token=...
     * @param int    $minutosVigencia Minutos de vigencia del enlace (por defecto 5)
     * @return array{ok: bool, enviado_real: bool, mensaje: string, enlace_local?: string}
     */
    public function enviarCorreoValidacion(string $destinatario, string $urlValidacion, int $minutosVigencia = 5): array
    {
        $asunto = 'Confirma tu cuenta en Sonia (enlace válido por ' . $minutosVigencia . ' minutos)';
        $urlEsc = htmlspecialchars($urlValidacion, ENT_QUOTES, 'UTF-8');
        $correoEsc = htmlspecialchars($destinatario, ENT_QUOTES, 'UTF-8');

        $cuerpoHtml = <<<HTML
<!doctype html>
<html lang="es">
  <body style="margin:0;padding:24px;background-color:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;border:1px solid #e2e8f0;overflow:hidden;">
      <tr>
        <td style="background:#0d6efd;padding:22px 28px;color:#ffffff;">
          <h1 style="margin:0;font-size:22px;font-weight:700;">Sonia</h1>
          <p style="margin:4px 0 0;font-size:13px;opacity:0.9;">Software Escobedo &middot; Validación de Cuenta</p>
        </td>
      </tr>
      <tr>
        <td style="padding:28px;">
          <h2 style="margin:0 0 12px;font-size:18px;color:#0f172a;">Confirma tu correo electrónico</h2>
          <p style="margin:0 0 14px;font-size:14px;line-height:1.6;">
            Recibimos una solicitud para crear una nueva cuenta en <strong>Sonia</strong> asociada al correo
            <strong>{$correoEsc}</strong>.
          </p>
          <p style="margin:0 0 22px;font-size:14px;line-height:1.6;">
            Haz clic en el siguiente botón para validar tu cuenta y aprovisionar tu espacio de trabajo.
            Por seguridad, este enlace caduca en <strong>{$minutosVigencia} minutos</strong>.
          </p>
          <p style="margin:0 0 24px;text-align:center;">
            <a href="{$urlEsc}" style="display:inline-block;background:#0d6efd;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 26px;border-radius:8px;font-size:15px;">
              Validar mi cuenta
            </a>
          </p>
          <p style="margin:0 0 8px;font-size:12px;color:#64748b;">
            Si el botón no funciona, copia y pega este enlace en tu navegador:
          </p>
          <p style="margin:0 0 18px;font-size:12px;word-break:break-all;color:#0d6efd;">
            <a href="{$urlEsc}" style="color:#0d6efd;">{$urlEsc}</a>
          </p>
          <hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;" />
          <p style="margin:0;font-size:12px;color:#94a3b8;">
            Si no solicitaste esta cuenta, puedes ignorar este mensaje. El enlace expirará automáticamente en {$minutosVigencia} minutos.
          </p>
        </td>
      </tr>
    </table>
  </body>
</html>
HTML;

        $cuerpoTexto = "Sonia - Software Escobedo\n\n"
            . "Confirma tu cuenta asociada a: {$destinatario}\n\n"
            . "Abre el siguiente enlace para validar tu cuenta (expira en {$minutosVigencia} minutos):\n"
            . "{$urlValidacion}\n\n"
            . "Si no solicitaste esta cuenta, ignora este correo.\n";

        $smtpConfigurado = !empty($this->config['usar_smtp'])
            && !empty($this->config['smtp_host'])
            && !empty($this->config['smtp_user'])
            && !empty($this->config['smtp_pass']);

        $mail = new PHPMailer(true);

        try {
            $mail->CharSet = 'UTF-8';
            $mail->setFrom(
                (string) ($this->config['from_email'] ?? 'no-reply@sonia.local'),
                (string) ($this->config['from_name'] ?? 'Sonia · Software Escobedo')
            );
            $mail->addAddress($destinatario);
            $mail->isHTML(true);
            $mail->Subject = $asunto;
            $mail->Body = $cuerpoHtml;
            $mail->AltBody = $cuerpoTexto;

            if ($smtpConfigurado) {
                $mail->isSMTP();
                $mail->Host = (string) $this->config['smtp_host'];
                $mail->SMTPAuth = true;
                $mail->Username = (string) $this->config['smtp_user'];
                $mail->Password = (string) $this->config['smtp_pass'];
                $secure = strtolower((string) ($this->config['smtp_secure'] ?? 'tls'));
                $mail->SMTPSecure = $secure === 'ssl'
                    ? PHPMailer::ENCRYPTION_SMTPS
                    : PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = (int) ($this->config['smtp_port'] ?? 587);
                $mail->Timeout = 15;

                $mail->send();
                return [
                    'ok' => true,
                    'enviado_real' => true,
                    'mensaje' => 'Te enviamos un correo de validación. Revisa tu bandeja de entrada (válido por 5 minutos).',
                ];
            }

            // Si no hay SMTP configurado, intentar sendmail/mail() del sistema solo si existe el binario
            $sendmailPath = trim(explode(' ', (string) ini_get('sendmail_path'))[0]);
            if ($sendmailPath !== '' && is_executable($sendmailPath)) {
                $mail->isMail();
                $mail->send();
                return [
                    'ok' => true,
                    'enviado_real' => true,
                    'mensaje' => 'Te enviamos un correo de validación. Revisa tu bandeja de entrada (válido por 5 minutos).',
                ];
            }

            // Fallback controlado para entorno local/desarrollo sin SMTP ni sendmail
            if (!empty($this->config['permitir_fallback_local'])) {
                $this->registrarEnLogLocal($destinatario, $urlValidacion);
                $hostActual = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
                $esLocal = in_array($hostActual, ['localhost', '127.0.0.1', '::1'], true);

                $resp = [
                    'ok' => true,
                    'enviado_real' => false,
                    'mensaje' => 'Correo registrado en modo local (configura SMTP en Includes/mail_config.php para envío real). El enlace expira en 5 minutos.',
                ];
                if ($esLocal) {
                    $resp['enlace_local'] = $urlValidacion;
                }
                return $resp;
            }

            return [
                'ok' => false,
                'enviado_real' => false,
                'mensaje' => 'El servidor de correo SMTP no está configurado. Contacta al administrador.',
            ];
        } catch (PHPMailerException $e) {
            error_log('SoniaMailer error: ' . $e->getMessage());
            return [
                'ok' => false,
                'enviado_real' => false,
                'mensaje' => 'No se pudo enviar el correo de verificación. Verifica la configuración SMTP.',
            ];
        }
    }

    /**
     * Guarda el enlace de validación en `Includes/mail_debug.log` para pruebas en entorno local.
     *
     * @param string $destinatario  Correo destino
     * @param string $urlValidacion Enlace de verificación
     * @return void
     */
    private function registrarEnLogLocal(string $destinatario, string $urlValidacion): void
    {
        $logPath = __DIR__ . '/mail_debug.log';
        $linea = sprintf(
            "[%s] PARA: %s | ENLACE (5 min): %s\n",
            date('Y-m-d H:i:s'),
            $destinatario,
            $urlValidacion
        );
        @file_put_contents($logPath, $linea, FILE_APPEND | LOCK_EX);
    }
}

