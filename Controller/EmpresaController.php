<?php
/**
 * Archivo: EmpresaController.php
 * Tipo: Controller (Controlador HTTP / AJAX)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Controlador encargado de gestionar las peticiones de configuración de la empresa
 * emisora (datos fiscales, contacto y carga del logotipo en `assets/img/`).
 * Conecta la vista de Empresa con EmpresaDAO y EmpresaDTO.
 */

require_once __DIR__ . '/../DAO/EmpresaDAO.php';
require_once __DIR__ . '/../DTO/EmpresaDTO.php';

class EmpresaController
{
    /** @var EmpresaDAO Acceso a datos de la tabla empresa */
    private EmpresaDAO $empresaDAO;

    /**
     * Constructor de EmpresaController.
     *
     * @param mysqli $conexion Conexión activa proveniente de Includes/config.php
     */
    public function __construct(mysqli $conexion)
    {
        $this->empresaDAO = new EmpresaDAO($conexion);
    }

    /**
     * Obtiene los datos actuales de configuración de la empresa.
     *
     * @return array<string, mixed> Respuesta estructurada con estado y datos
     */
    public function obtener(): array
    {
        $empresa = $this->empresaDAO->obtenerEmpresa();
        return [
            'ok' => true,
            'data' => $empresa->toArray(),
        ];
    }

    /**
     * Procesa la actualización de datos fiscales de la empresa y, si se adjuntó,
     * almacena el nuevo archivo de logotipo dentro de `assets/img/`.
     *
     * @param array<string, mixed> $post  Datos del formulario ($_POST)
     * @param array<string, mixed> $files Archivos subidos ($_FILES)
     * @return array<string, mixed> Respuesta JSON con estado y mensaje
     */
    public function guardar(array $post, array $files = []): array
    {
        $nombre = trim((string) ($post['nombre'] ?? ''));
        $rfc = strtoupper(trim((string) ($post['rfc'] ?? '')));
        $direccion = trim((string) ($post['direccion'] ?? ''));
        $telefono = trim((string) ($post['telefono'] ?? ''));
        $correo = trim((string) ($post['correo'] ?? ''));

        if ($nombre === '' || $rfc === '' || $direccion === '' || $telefono === '' || $correo === '') {
            return [
                'ok' => false,
                'mensaje' => 'Todos los campos fiscales y de contacto son obligatorios.',
            ];
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return [
                'ok' => false,
                'mensaje' => 'El formato del correo electrónico no es válido.',
            ];
        }

        $actual = $this->empresaDAO->obtenerEmpresa();
        $rutaLogo = $actual->getRutaLogotipo() ?: 'assets/img/logo.png';

        // Procesar carga de logotipo en assets/img/ si el usuario seleccionó imagen
        if (isset($files['logotipo']) && is_array($files['logotipo']) && ($files['logotipo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($files['logotipo']['error'] !== UPLOAD_ERR_OK) {
                return [
                    'ok' => false,
                    'mensaje' => 'Ocurrió un error al subir el archivo del logotipo.',
                ];
            }

            $maxBytes = 3 * 1024 * 1024; // 3 MB
            if (($files['logotipo']['size'] ?? 0) > $maxBytes) {
                return [
                    'ok' => false,
                    'mensaje' => 'El logotipo no debe superar los 3 MB.',
                ];
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($files['logotipo']['tmp_name']);
            $permitidos = [
                'image/png' => 'png',
                'image/jpeg' => 'jpg',
                'image/webp' => 'webp',
            ];

            if (!isset($permitidos[$mime])) {
                return [
                    'ok' => false,
                    'mensaje' => 'Formato de imagen no permitido. Usa PNG, JPG o WEBP.',
                ];
            }

            $ext = $permitidos[$mime];
            $dirDestino = realpath(__DIR__ . '/../assets/img') ?: (__DIR__ . '/../assets/img');
            if (!is_dir($dirDestino)) {
                mkdir($dirDestino, 0775, true);
            }

            $nombreArchivo = 'logo_empresa_' . time() . '.' . $ext;
            $rutaAbsoluta = rtrim($dirDestino, '/') . '/' . $nombreArchivo;

            if (!move_uploaded_file($files['logotipo']['tmp_name'], $rutaAbsoluta)) {
                return [
                    'ok' => false,
                    'mensaje' => 'No se pudo guardar el logotipo en assets/img/.',
                ];
            }

            // Eliminar logotipo personalizado previo (conservando logo.png y sonia-emblem.png base)
            $logoAnterior = $actual->getRutaLogotipo();
            if ($logoAnterior && !in_array(basename($logoAnterior), ['logo.png', 'sonia-emblem.png'], true)) {
                $absAnterior = __DIR__ . '/../' . ltrim($logoAnterior, '/');
                if (is_file($absAnterior)) {
                    @unlink($absAnterior);
                }
            }

            $rutaLogo = 'assets/img/' . $nombreArchivo;
        }

        $dto = new EmpresaDTO(
            $actual->getId(),
            $nombre,
            $rfc,
            $direccion,
            $telefono,
            $correo,
            $rutaLogo
        );

        if ($this->empresaDAO->guardar($dto)) {
            return [
                'ok' => true,
                'mensaje' => 'Datos de la empresa actualizados correctamente.',
                'data' => $this->empresaDAO->obtenerEmpresa()->toArray(),
            ];
        }

        return [
            'ok' => false,
            'mensaje' => 'No fue posible guardar los cambios en la base de datos.',
        ];
    }
}

// Despachador directo cuando el archivo es invocado vía petición HTTP/AJAX
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_once __DIR__ . '/../Includes/config.php';
    require_once __DIR__ . '/../Includes/auth.php';
    exigirSesionApi();
    header('Content-Type: application/json; charset=utf-8');

    $controller = new EmpresaController($conexion);
    $accion = $_REQUEST['accion'] ?? 'obtener';

    // Modo demo: se pueden editar los datos, pero no subir archivos al servidor
    if (esModoDemo() && !empty($_FILES['logotipo']['name'] ?? '')) {
        echo json_encode(respuestaBloqueoDemo('Subir un logotipo'), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $respuesta = match ($accion) {
        'obtener' => $controller->obtener(),
        'guardar' => $controller->guardar($_POST, $_FILES),
        default => ['ok' => false, 'mensaje' => 'Acción no reconocida en EmpresaController.'],
    };

    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

