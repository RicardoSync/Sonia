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

        $anioActual = date('Y');
        $cuerpoHtml = <<<HTML
<!doctype html>
<html lang="es">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Confirma tu cuenta en Sonia</title>
  </head>
  <body style="margin:0;padding:0;background-color:#eef2f7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;-webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#eef2f7;padding:36px 16px;">
      <tr>
        <td align="center">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #dbe3ee;box-shadow:0 12px 32px rgba(15,23,42,0.08);">
            <!-- Encabezado con degradado ejecutivo -->
            <tr>
              <td style="background:linear-gradient(135deg,#0f172a 0%,#1e3a8a 60%,#2563eb 100%);background-color:#1e3a8a;padding:34px 36px 30px;text-align:left;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td>
                      <span style="display:inline-block;background-color:rgba(255,255,255,0.14);border:1px solid rgba(255,255,255,0.22);color:#e0ecff;font-size:11px;font-weight:700;letter-spacing:1.1px;text-transform:uppercase;padding:5px 12px;border-radius:999px;">
                        Sonia &middot; Gestión de Presupuestos
                      </span>
                    </td>
                  </tr>
                  <tr>
                    <td style="padding-top:16px;">
                      <h1 style="margin:0;font-size:26px;line-height:1.25;font-weight:700;color:#ffffff;">
                        Activa tu espacio de trabajo
                      </h1>
                      <p style="margin:8px 0 0;font-size:14px;line-height:1.5;color:#cbd5e1;">
                        Un último paso para crear tu base de datos privada y comenzar a cotizar.
                      </p>
                    </td>
                  </tr>
                </table>
              </td>
            </tr>

            <!-- Cuerpo principal -->
            <tr>
              <td style="padding:32px 36px 24px;">
                <p style="margin:0 0 18px;font-size:15px;line-height:1.65;color:#334155;">
                  Hola, recibimos tu solicitud para abrir una cuenta nueva en <strong style="color:#0f172a;">Sonia</strong>. Confirma tu dirección de correo haciendo clic en el botón de abajo:
                </p>

                <!-- Tarjeta resumen de cuenta y expiración -->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin:0 0 26px;">
                  <tr>
                    <td style="padding:16px 20px;">
                      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                          <td style="font-size:12px;color:#64748b;text-transform:uppercase;letter-spacing:0.6px;font-weight:600;padding-bottom:4px;">
                            Correo registrado
                          </td>
                          <td align="right" style="padding-bottom:4px;">
                            <span style="display:inline-block;background-color:#fef3c7;color:#92400e;border:1px solid #fde68a;font-size:11px;font-weight:700;padding:3px 10px;border-radius:999px;">
                              Expira en {$minutosVigencia} min
                            </span>
                          </td>
                        </tr>
                        <tr>
                          <td colspan="2" style="font-size:15px;font-weight:700;color:#0f172a;word-break:break-all;">
                            {$correoEsc}
                          </td>
                        </tr>
                      </table>
                    </td>
                  </tr>
                </table>

                <!-- Botón CTA -->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 28px;">
                  <tr>
                    <td align="center">
                      <a href="{$urlEsc}" style="display:inline-block;background-color:#2563eb;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:14px 34px;border-radius:10px;letter-spacing:0.2px;box-shadow:0 6px 16px rgba(37,99,235,0.28);">
                        Confirmar correo y activar cuenta &rarr;
                      </a>
                    </td>
                  </tr>
                </table>

                <!-- Beneficios breves -->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #e2e8f0;padding-top:20px;margin-bottom:22px;">
                  <tr>
                    <td style="font-size:12px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:0.6px;padding-bottom:10px;">
                      Al validar tu cuenta obtendrás:
                    </td>
                  </tr>
                  <tr>
                    <td style="font-size:13px;line-height:1.7;color:#475569;">
                      &#10003;&nbsp; Base de datos privada y exclusiva para tu empresa<br />
                      &#10003;&nbsp; Emisión de presupuestos profesionales en PDF con tu logotipo<br />
                      &#10003;&nbsp; Control de clientes, catálogo de servicios y registro de abonos
                    </td>
                  </tr>
                </table>

                <!-- Enlace alternativo -->
                <div style="background-color:#f8fafc;border:1px dashed #cbd5e1;border-radius:10px;padding:12px 14px;">
                  <p style="margin:0 0 6px;font-size:12px;color:#64748b;">
                    Si el botón no funciona, copia y pega este enlace en tu navegador:
                  </p>
                  <p style="margin:0;font-size:12px;line-height:1.5;word-break:break-all;">
                    <a href="{$urlEsc}" style="color:#2563eb;text-decoration:underline;">{$urlEsc}</a>
                  </p>
                </div>
              </td>
            </tr>

            <!-- Pie de correo -->
            <tr>
              <td style="background-color:#f8fafc;border-top:1px solid #e2e8f0;padding:18px 36px;text-align:center;">
                <p style="margin:0 0 4px;font-size:12px;color:#64748b;">
                  Si no solicitaste esta cuenta, ignora este correo. El enlace caduca automáticamente en {$minutosVigencia} minutos.
                </p>
                <p style="margin:0;font-size:12px;font-weight:600;color:#94a3b8;">
                  &copy; {$anioActual} Sonia &middot; Software Escobedo
                </p>
              </td>
            </tr>
          </table>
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
     * Envía el correo de confirmación para eliminar permanentemente la cuenta y su BD
     * (vigencia máxima de 5 minutos).
     *
     * @param string $destinatario    Correo del propietario de la cuenta
     * @param string $urlConfirmacion URL absoluta hacia eliminar_cuenta.php?token=...
     * @param int    $minutosVigencia Minutos de vigencia del enlace (por defecto 5)
     * @return array{ok: bool, enviado_real: bool, mensaje: string, enlace_local?: string}
     */
    public function enviarCorreoEliminacion(string $destinatario, string $urlConfirmacion, int $minutosVigencia = 5): array
    {
        $asunto = 'Confirmación de eliminación de cuenta en Sonia (válido ' . $minutosVigencia . ' min)';
        $urlEsc = htmlspecialchars($urlConfirmacion, ENT_QUOTES, 'UTF-8');
        $correoEsc = htmlspecialchars($destinatario, ENT_QUOTES, 'UTF-8');
        $anioActual = date('Y');

        $cuerpoHtml = <<<HTML
<!doctype html>
<html lang="es">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Confirmar eliminación de cuenta en Sonia</title>
  </head>
  <body style="margin:0;padding:0;background-color:#f3f4f6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#12211e;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f3f4f6;padding:36px 16px;">
      <tr>
        <td align="center">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e5e7eb;box-shadow:0 12px 30px rgba(18,33,30,0.08);">
            <tr>
              <td style="background:linear-gradient(135deg,#450a0a 0%,#991b1b 65%,#b91c1c 100%);background-color:#991b1b;padding:32px 36px 28px;">
                <span style="display:inline-block;background-color:rgba(255,255,255,0.14);border:1px solid rgba(255,255,255,0.25);color:#fee2e2;font-size:11px;font-weight:700;letter-spacing:0.8px;padding:5px 12px;border-radius:999px;">
                  Sonia &middot; Acción permanente
                </span>
                <h1 style="margin:14px 0 0;font-size:24px;line-height:1.25;font-weight:700;color:#ffffff;">
                  Confirma la eliminación de tu cuenta
                </h1>
                <p style="margin:8px 0 0;font-size:14px;line-height:1.5;color:#fecaca;">
                  Esta operación borrará tu base de datos y no se puede deshacer.
                </p>
              </td>
            </tr>
            <tr>
              <td style="padding:30px 36px 24px;">
                <p style="margin:0 0 18px;font-size:15px;line-height:1.65;color:#374151;">
                  Recibimos una solicitud para eliminar permanentemente la cuenta de <strong style="color:#111827;">Sonia</strong> asociada al siguiente correo:
                </p>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#fef2f2;border:1px solid #fecaca;border-radius:12px;margin:0 0 24px;">
                  <tr>
                    <td style="padding:16px 20px;">
                      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                          <td style="font-size:12px;color:#991b1b;font-weight:600;padding-bottom:4px;">
                            Cuenta a eliminar
                          </td>
                          <td align="right" style="padding-bottom:4px;">
                            <span style="display:inline-block;background-color:#fee2e2;color:#991b1b;border:1px solid #fca5a5;font-size:11px;font-weight:700;padding:3px 10px;border-radius:999px;">
                              Válido {$minutosVigencia} min
                            </span>
                          </td>
                        </tr>
                        <tr>
                          <td colspan="2" style="font-size:15px;font-weight:700;color:#7f1d1d;word-break:break-all;">
                            {$correoEsc}
                          </td>
                        </tr>
                      </table>
                    </td>
                  </tr>
                </table>

                <p style="margin:0 0 24px;font-size:13.5px;line-height:1.6;color:#4b5563;">
                  Al hacer clic en el botón se eliminarán de forma definitiva tu base de datos, clientes, presupuestos, pagos, catálogo de productos y el acceso vinculado a tu correo.
                </p>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 26px;">
                  <tr>
                    <td align="center">
                      <a href="{$urlEsc}" style="display:inline-block;background-color:#b91c1c;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:14px 32px;border-radius:10px;">
                        Eliminar cuenta y base de datos
                      </a>
                    </td>
                  </tr>
                </table>

                <div style="background-color:#f9fafb;border:1px dashed #d1d5db;border-radius:10px;padding:12px 14px;">
                  <p style="margin:0 0 6px;font-size:12px;color:#6b7280;">
                    Si el botón no funciona, copia y pega este enlace en tu navegador:
                  </p>
                  <p style="margin:0;font-size:12px;line-height:1.5;word-break:break-all;">
                    <a href="{$urlEsc}" style="color:#b91c1c;text-decoration:underline;">{$urlEsc}</a>
                  </p>
                </div>
              </td>
            </tr>
            <tr>
              <td style="background-color:#f9fafb;border-top:1px solid #e5e7eb;padding:18px 36px;text-align:center;">
                <p style="margin:0 0 4px;font-size:12px;color:#6b7280;">
                  Si no solicitaste eliminar tu cuenta, ignora este correo y cambia tu contraseña de inmediato.
                </p>
                <p style="margin:0;font-size:12px;font-weight:600;color:#9ca3af;">
                  &copy; {$anioActual} Sonia &middot; Software Escobedo
                </p>
              </td>
            </tr>
          </table>
        </td>
      </tr>
    </table>
  </body>
</html>
HTML;

        $cuerpoTexto = "Sonia - Software Escobedo\n\n"
            . "Solicitud de eliminación permanente de cuenta para: {$destinatario}\n\n"
            . "Si deseas eliminar tu cuenta y base de datos definitivamente, abre este enlace (válido por {$minutosVigencia} minutos):\n"
            . "{$urlConfirmacion}\n\n"
            . "Si no solicitaste esta acción, ignora este mensaje.\n";

        return $this->despacharCorreo(
            $destinatario,
            $asunto,
            $cuerpoHtml,
            $cuerpoTexto,
            $urlConfirmacion,
            'Te enviamos un correo de confirmación para eliminar tu cuenta. El enlace expira en ' . $minutosVigencia . ' minutos.'
        );
    }

    /**
     * Despacha un correo HTML/texto usando SMTP (PHPMailer), sendmail o fallback local.
     *
     * @param string $destinatario  Correo destino
     * @param string $asunto        Asunto del mensaje
     * @param string $cuerpoHtml    HTML del mensaje
     * @param string $cuerpoTexto   Alternativa texto plano
     * @param string $urlRegistro   Enlace para log local si aplica
     * @param string $mensajeExito  Mensaje a devolver en caso de éxito real
     * @return array{ok: bool, enviado_real: bool, mensaje: string, enlace_local?: string}
     */
    private function despacharCorreo(
        string $destinatario,
        string $asunto,
        string $cuerpoHtml,
        string $cuerpoTexto,
        string $urlRegistro,
        string $mensajeExito
    ): array {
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
                    'mensaje' => $mensajeExito,
                ];
            }

            $sendmailPath = trim(explode(' ', (string) ini_get('sendmail_path'))[0]);
            if ($sendmailPath !== '' && is_executable($sendmailPath)) {
                $mail->isMail();
                $mail->send();
                return [
                    'ok' => true,
                    'enviado_real' => true,
                    'mensaje' => $mensajeExito,
                ];
            }

            if (!empty($this->config['permitir_fallback_local'])) {
                $this->registrarEnLogLocal($destinatario, $urlRegistro);
                $hostActual = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
                $esLocal = in_array($hostActual, ['localhost', '127.0.0.1', '::1'], true);

                $resp = [
                    'ok' => true,
                    'enviado_real' => false,
                    'mensaje' => 'Correo registrado en modo local. El enlace expira en 5 minutos.',
                ];
                if ($esLocal) {
                    $resp['enlace_local'] = $urlRegistro;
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
                'mensaje' => 'No se pudo enviar el correo de confirmación. Verifica la configuración SMTP.',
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

