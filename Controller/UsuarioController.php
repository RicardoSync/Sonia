<?php
/**
 * Archivo: UsuarioController.php
 * Tipo: Controller (Controlador HTTP / AJAX Protegido - Cuenta Única por Tenant)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Controlador CRUD restringido a 1 solo usuario por cuenta/empresa:
 * - Solo permite crear 1 usuario único (si la tabla está vacía) identificado por correo electrónico.
 * - Solo permite editar la contraseña del usuario único (mínimo 8 caracteres), sin modificar
 *   el correo de acceso ni otros atributos.
 * - Impide la eliminación de la cuenta principal.
 */

require_once __DIR__ . '/../Includes/auth.php';
require_once __DIR__ . '/../Includes/TenantManager.php';
require_once __DIR__ . '/../Includes/Mailer.php';
require_once __DIR__ . '/../DAO/UsuarioDAO.php';
require_once __DIR__ . '/../DTO/UsuarioDTO.php';

class UsuarioController
{
    /** @var UsuarioDAO Acceso a datos de usuarios */
    private UsuarioDAO $usuarioDAO;

    /** @var int Longitud mínima de contraseña */
    private const MIN_PASSWORD_LEN = 8;

    /**
     * Constructor de UsuarioController.
     *
     * @param mysqli $conexion Conexión activa proveniente de Includes/config.php
     */
    public function __construct(mysqli $conexion)
    {
        $this->usuarioDAO = new UsuarioDAO($conexion);
    }

    /**
     * Lista el usuario único registrado aplicando filtros opcionales por rango de fechas.
     *
     * @param array<string, mixed> $filtros Parámetros GET/POST
     * @return array<string, mixed>
     */
    public function listar(array $filtros = []): array
    {
        $fechaInicio = !empty($filtros['fecha_inicio']) ? trim((string) $filtros['fecha_inicio']) : null;
        $fechaFin = !empty($filtros['fecha_fin']) ? trim((string) $filtros['fecha_fin']) : null;

        $usuarios = $this->usuarioDAO->listar($fechaInicio, $fechaFin, null);
        $data = array_map(static fn(UsuarioDTO $u) => $u->toArray(), $usuarios);
        $totalEnBd = $this->usuarioDAO->contarTotal();

        return [
            'ok' => true,
            'data' => $data,
            'usuario_actual_id' => (int) ($_SESSION['id_usuario'] ?? 0),
            'puede_crear' => $totalEnBd < 1,
            'total' => count($data),
        ];
    }

    /**
     * Obtiene los datos públicos del usuario único por su ID.
     *
     * @param int $id ID del usuario
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        $idActual = (int) ($_SESSION['id_usuario'] ?? 0);
        if ($id <= 0 || ($idActual > 0 && $id !== $idActual)) {
            return ['ok' => false, 'mensaje' => 'Solo puedes consultar tu propia cuenta de usuario.'];
        }

        $usuario = $this->usuarioDAO->obtenerPorId($id);
        if (!$usuario) {
            return ['ok' => false, 'mensaje' => 'El usuario solicitado no existe.'];
        }

        return [
            'ok' => true,
            'data' => $usuario->toArray(),
        ];
    }

    /**
     * Permite crear únicamente 1 usuario (con correo electrónico y contraseña >= 8 caracteres)
     * en caso de que la base de datos aún no tenga ningún usuario registrado.
     *
     * @param array<string, mixed> $input Datos del formulario
     * @return array<string, mixed>
     */
    public function crear(array $input): array
    {
        if ($this->usuarioDAO->contarTotal() >= 1) {
            return [
                'ok' => false,
                'mensaje' => 'Solo se permite 1 usuario en esta cuenta. No es posible crear usuarios adicionales.',
            ];
        }

        $correo = strtolower(trim((string) ($input['usuario'] ?? $input['correo'] ?? '')));
        $passRaw = (string) ($input['password'] ?? '');
        $passConfirm = (string) ($input['password_confirmar'] ?? $passRaw);

        if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo, 'UTF-8') > 150) {
            return ['ok' => false, 'mensaje' => 'Debes ingresar un correo electrónico válido.'];
        }

        if (mb_strlen($passRaw, 'UTF-8') < self::MIN_PASSWORD_LEN) {
            return [
                'ok' => false,
                'mensaje' => 'La contraseña debe tener al menos ' . self::MIN_PASSWORD_LEN . ' caracteres.',
            ];
        }

        if ($passRaw !== $passConfirm) {
            return ['ok' => false, 'mensaje' => 'Las contraseñas ingresadas no coinciden.'];
        }

        $parteLocal = explode('@', $correo)[0] ?? 'Administrador';
        $nombre = ucwords(str_replace(['.', '_', '-'], ' ', $parteLocal));

        $dto = new UsuarioDTO(null, $nombre, $correo, $passRaw, 'admin', 1);
        $nuevoId = $this->usuarioDAO->crear($dto);

        if ($nuevoId === false) {
            return ['ok' => false, 'mensaje' => 'No se pudo registrar el usuario en la base de datos.'];
        }

        $creado = $this->usuarioDAO->obtenerPorId($nuevoId);
        return [
            'ok' => true,
            'mensaje' => 'Usuario creado exitosamente.',
            'data' => $creado ? $creado->toArray() : $dto->toArray(),
        ];
    }

    /**
     * Actualiza EXCLUSIVAMENTE la contraseña del único usuario de la cuenta.
     * No permite cambiar el correo electrónico, nombre, rol ni estado.
     *
     * @param array<string, mixed> $input Datos del formulario incluyendo `id`, `password` y `password_confirmar`
     * @return array<string, mixed>
     */
    public function actualizar(array $input): array
    {
        $id = isset($input['id']) ? (int) $input['id'] : 0;
        $idActual = (int) ($_SESSION['id_usuario'] ?? 0);

        if ($id <= 0 || ($idActual > 0 && $id !== $idActual)) {
            return ['ok' => false, 'mensaje' => 'Solo puedes modificar la contraseña de tu cuenta activa.'];
        }

        $existente = $this->usuarioDAO->obtenerPorId($id);
        if (!$existente) {
            return ['ok' => false, 'mensaje' => 'El usuario que intentas editar no existe.'];
        }

        $passRaw = (string) ($input['password'] ?? '');
        $passConfirm = (string) ($input['password_confirmar'] ?? '');

        if ($passRaw === '') {
            return ['ok' => false, 'mensaje' => 'Debes ingresar la nueva contraseña.'];
        }

        if (mb_strlen($passRaw, 'UTF-8') < self::MIN_PASSWORD_LEN) {
            return [
                'ok' => false,
                'mensaje' => 'La nueva contraseña debe tener mínimo ' . self::MIN_PASSWORD_LEN . ' caracteres.',
            ];
        }

        if ($passRaw !== $passConfirm) {
            return ['ok' => false, 'mensaje' => 'La confirmación de la nueva contraseña no coincide.'];
        }

        if ($this->usuarioDAO->actualizarPassword($id, $passRaw)) {
            return [
                'ok' => true,
                'mensaje' => 'Contraseña actualizada correctamente.',
                'data' => $existente->toArray(),
            ];
        }

        return ['ok' => false, 'mensaje' => 'No se pudo actualizar la contraseña.'];
    }

    /**
     * Impide eliminar el usuario único directamente sin confirmación por correo.
     *
     * @param int $id ID del usuario
     * @return array<string, mixed>
     */
    public function eliminar(int $id): array
    {
        return [
            'ok' => false,
            'mensaje' => 'Para eliminar tu cuenta debes confirmarla mediante tu contraseña y el correo de verificación.',
        ];
    }

    /**
     * Solicita la eliminación permanente de la cuenta y su base de datos:
     * 1) Valida la contraseña actual de inicio de sesión.
     * 2) Genera un enlace de confirmación con vigencia máxima de 5 minutos.
     * 3) Envía el correo de confirmación al correo registrado de la cuenta.
     *
     * @param array<string, mixed> $input Datos recibidos (`password`)
     * @return array<string, mixed>
     */
    public function solicitarEliminacion(array $input): array
    {
        $idActual = (int) ($_SESSION['id_usuario'] ?? 0);
        $correoSesion = TenantManager::normalizarClave((string) ($_SESSION['tenant_email'] ?? $_SESSION['usuario_login'] ?? ''));
        $dbSesion = trim((string) ($_SESSION['tenant_db'] ?? ''));
        $passwordActual = (string) ($input['password'] ?? '');

        if ($idActual <= 0 || $correoSesion === '' || $dbSesion === '') {
            return ['ok' => false, 'mensaje' => 'Sesión no válida para solicitar la eliminación de la cuenta.'];
        }

        if ($passwordActual === '') {
            return ['ok' => false, 'mensaje' => 'Ingresa tu contraseña actual para continuar.'];
        }

        $usuario = $this->usuarioDAO->obtenerPorId($idActual);
        if (!$usuario || $usuario->getPassword() === null) {
            return ['ok' => false, 'mensaje' => 'No se pudo localizar tu cuenta de usuario.'];
        }

        if (!password_verify($passwordActual, $usuario->getPassword())) {
            usleep(350000);
            return ['ok' => false, 'mensaje' => 'La contraseña actual ingresada es incorrecta.'];
        }

        $correoDestino = TenantManager::normalizarClave($usuario->getUsuario());
        if (!filter_var($correoDestino, FILTER_VALIDATE_EMAIL)) {
            return [
                'ok' => false,
                'mensaje' => 'Tu cuenta no tiene un correo electrónico válido vinculado en tenants.json para confirmar la eliminación.',
            ];
        }

        $tm = new TenantManager();
        $dbMapeada = $tm->obtenerDbPorCorreo($correoDestino);
        if ($dbMapeada === null || $dbMapeada !== $dbSesion) {
            return [
                'ok' => false,
                'mensaje' => 'Esta cuenta no está vinculada individualmente en Includes/tenants.json y no puede eliminarse desde aquí.',
            ];
        }

        $solicitud = $tm->crearSolicitudEliminacion($correoDestino, $dbMapeada);
        if (empty($solicitud['ok']) || empty($solicitud['token'])) {
            return [
                'ok' => false,
                'mensaje' => (string) ($solicitud['mensaje'] ?? 'No se pudo generar el enlace de confirmación.'),
            ];
        }

        $urlConfirmacion = obtenerUrlAbsolutaBase() . '/eliminar_cuenta.php?token=' . urlencode((string) $solicitud['token']);
        $mailer = new SoniaMailer();
        $envio = $mailer->enviarCorreoEliminacion($correoDestino, $urlConfirmacion, 5);

        if (empty($envio['ok'])) {
            return [
                'ok' => false,
                'mensaje' => (string) ($envio['mensaje'] ?? 'No se pudo enviar el correo de confirmación.'),
            ];
        }

        $resp = [
            'ok' => true,
            'mensaje' => $envio['mensaje'],
            'expira_minutos' => 5,
        ];
        if (!empty($envio['enlace_local'])) {
            $resp['enlace_local'] = $envio['enlace_local'];
        }
        return $resp;
    }
}

// Punto de entrada HTTP / AJAX protegido con sesión obligatoria
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_once __DIR__ . '/../Includes/config.php';
    exigirSesionApi();
    header('Content-Type: application/json; charset=utf-8');

    $rawJson = file_get_contents('php://input');
    $jsonBody = !empty($rawJson) ? (json_decode($rawJson, true) ?: []) : [];
    $payload = array_merge($_GET, $_POST, $jsonBody);

    $controller = new UsuarioController($conexion);
    $accion = $payload['accion'] ?? 'listar';

    // Modo demo: la cuenta es compartida, solo se permite consultarla
    if (esModoDemo() && !in_array($accion, ['listar', 'obtener'], true)) {
        echo json_encode(respuestaBloqueoDemo('Modificar o eliminar la cuenta'), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $respuesta = match ($accion) {
        'listar' => $controller->listar($payload),
        'obtener' => $controller->obtener((int) ($payload['id'] ?? 0)),
        'crear' => $controller->crear($payload),
        'actualizar' => $controller->actualizar($payload),
        'eliminar' => $controller->eliminar((int) ($payload['id'] ?? 0)),
        'solicitar_eliminacion' => $controller->solicitarEliminacion($payload),
        default => ['ok' => false, 'mensaje' => 'Acción no reconocida en UsuarioController.'],
    };

    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}
