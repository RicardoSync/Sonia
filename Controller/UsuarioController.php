<?php
/**
 * Archivo: UsuarioController.php
 * Tipo: Controller (Controlador HTTP / AJAX Protegido)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Controlador CRUD completo para la administración de Usuarios del sistema.
 * Valida unicidad de `usuario`, fortaleza mínima de contraseñas, filtros por fecha
 * de registro y reglas de protección (impedir eliminar el usuario en sesión actual
 * o dejar a Sonia sin ningún administrador activo).
 */

require_once __DIR__ . '/../Includes/auth.php';
require_once __DIR__ . '/../DAO/UsuarioDAO.php';
require_once __DIR__ . '/../DTO/UsuarioDTO.php';

class UsuarioController
{
    /** @var UsuarioDAO Acceso a datos de usuarios */
    private UsuarioDAO $usuarioDAO;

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
     * Lista usuarios aplicando filtros opcionales de rango de fechas y rol.
     *
     * @param array<string, mixed> $filtros Parámetros GET/POST
     * @return array<string, mixed>
     */
    public function listar(array $filtros = []): array
    {
        $fechaInicio = !empty($filtros['fecha_inicio']) ? trim((string) $filtros['fecha_inicio']) : null;
        $fechaFin = !empty($filtros['fecha_fin']) ? trim((string) $filtros['fecha_fin']) : null;
        $rol = !empty($filtros['rol']) ? trim((string) $filtros['rol']) : null;

        $usuarios = $this->usuarioDAO->listar($fechaInicio, $fechaFin, $rol);
        $data = array_map(static fn(UsuarioDTO $u) => $u->toArray(), $usuarios);

        return [
            'ok' => true,
            'data' => $data,
            'usuario_actual_id' => (int) ($_SESSION['id_usuario'] ?? 0),
            'total' => count($data),
        ];
    }

    /**
     * Obtiene los datos públicos de un usuario por su ID.
     *
     * @param int $id ID del usuario
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de usuario inválido.'];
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
     * Valida y registra un nuevo usuario cifrando su contraseña con bcrypt.
     *
     * @param array<string, mixed> $input Datos del formulario
     * @return array<string, mixed>
     */
    public function crear(array $input): array
    {
        $dto = UsuarioDTO::fromArray($input);
        $passRaw = (string) ($input['password'] ?? '');
        $passConfirm = (string) ($input['password_confirmar'] ?? $passRaw);

        if ($dto->getNombre() === '') {
            return ['ok' => false, 'mensaje' => 'El nombre completo es obligatorio.'];
        }

        if ($dto->getUsuario() === '' || !preg_match('/^[a-z0-9._-]{3,60}$/', $dto->getUsuario())) {
            return [
                'ok' => false,
                'mensaje' => 'El nombre de usuario debe tener entre 3 y 60 caracteres (letras, números, punto, guion o guion bajo).',
            ];
        }

        if (mb_strlen($passRaw, 'UTF-8') < 6) {
            return ['ok' => false, 'mensaje' => 'La contraseña debe tener al menos 6 caracteres.'];
        }

        if ($passRaw !== $passConfirm) {
            return ['ok' => false, 'mensaje' => 'Las contraseñas ingresadas no coinciden.'];
        }

        if ($this->usuarioDAO->existeUsuario($dto->getUsuario())) {
            return ['ok' => false, 'mensaje' => "El usuario '{$dto->getUsuario()}' ya está en uso."];
        }

        $dto->setPassword($passRaw);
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
     * Valida y actualiza un usuario existente (contraseña opcional si no desea cambiarse).
     *
     * @param array<string, mixed> $input Datos del formulario incluyendo `id`
     * @return array<string, mixed>
     */
    public function actualizar(array $input): array
    {
        $dto = UsuarioDTO::fromArray($input);
        $id = $dto->getId();

        if ($id === null || $id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de usuario inválido.'];
        }

        $existente = $this->usuarioDAO->obtenerPorId($id);
        if (!$existente) {
            return ['ok' => false, 'mensaje' => 'El usuario que intentas editar no existe.'];
        }

        if ($dto->getNombre() === '') {
            return ['ok' => false, 'mensaje' => 'El nombre completo es obligatorio.'];
        }

        if ($dto->getUsuario() === '' || !preg_match('/^[a-z0-9._-]{3,60}$/', $dto->getUsuario())) {
            return [
                'ok' => false,
                'mensaje' => 'El usuario debe tener entre 3 y 60 caracteres alfanuméricos válidos.',
            ];
        }

        if ($this->usuarioDAO->existeUsuario($dto->getUsuario(), $id)) {
            return ['ok' => false, 'mensaje' => "El usuario '{$dto->getUsuario()}' ya pertenece a otra cuenta."];
        }

        // Impedir que el usuario actual se desactive a sí mismo
        $idActual = (int) ($_SESSION['id_usuario'] ?? 0);
        if ($id === $idActual && $dto->getEstado() !== 1) {
            return ['ok' => false, 'mensaje' => 'No puedes desactivar tu propia cuenta en sesión activa.'];
        }

        // Impedir dejar al sistema sin administradores activos
        if (($dto->getRol() !== 'admin' || $dto->getEstado() !== 1) && $this->usuarioDAO->contarAdminsActivos($id) === 0) {
            return ['ok' => false, 'mensaje' => 'Debe permanecer al menos un administrador activo en Sonia.'];
        }

        $passRaw = (string) ($input['password'] ?? '');
        $passConfirm = (string) ($input['password_confirmar'] ?? $passRaw);

        if ($passRaw !== '') {
            if (mb_strlen($passRaw, 'UTF-8') < 6) {
                return ['ok' => false, 'mensaje' => 'La nueva contraseña debe tener mínimo 6 caracteres.'];
            }
            if ($passRaw !== $passConfirm) {
                return ['ok' => false, 'mensaje' => 'La confirmación de la nueva contraseña no coincide.'];
            }
            $dto->setPassword($passRaw);
        } else {
            $dto->setPassword(null);
        }

        if ($this->usuarioDAO->actualizar($dto)) {
            // Si el usuario editó sus propios datos en sesión, refrescar variables de sesión
            if ($id === $idActual) {
                $_SESSION['nombre_usuario'] = $dto->getNombre();
                $_SESSION['usuario_login'] = $dto->getUsuario();
                $_SESSION['rol'] = $dto->getRol();
            }

            return [
                'ok' => true,
                'mensaje' => 'Usuario actualizado correctamente.',
                'data' => $dto->toArray(),
            ];
        }

        return ['ok' => false, 'mensaje' => 'No se pudieron actualizar los datos del usuario.'];
    }

    /**
     * Elimina un usuario verificando que no sea la sesión activa ni el último administrador.
     *
     * @param int $id ID del usuario a eliminar
     * @return array<string, mixed>
     */
    public function eliminar(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID inválido para eliminar.'];
        }

        $idActual = (int) ($_SESSION['id_usuario'] ?? 0);
        if ($id === $idActual) {
            return ['ok' => false, 'mensaje' => 'Por seguridad no puedes eliminar el usuario con el que tienes sesión iniciada.'];
        }

        if ($this->usuarioDAO->contarAdminsActivos($id) === 0) {
            return ['ok' => false, 'mensaje' => 'No es posible eliminar al único administrador activo de Sonia.'];
        }

        if ($this->usuarioDAO->eliminar($id)) {
            return [
                'ok' => true,
                'mensaje' => 'Usuario eliminado correctamente.',
            ];
        }

        return ['ok' => false, 'mensaje' => 'No se pudo eliminar el usuario o ya no existe.'];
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

    $respuesta = match ($accion) {
        'listar' => $controller->listar($payload),
        'obtener' => $controller->obtener((int) ($payload['id'] ?? 0)),
        'crear' => $controller->crear($payload),
        'actualizar' => $controller->actualizar($payload),
        'eliminar' => $controller->eliminar((int) ($payload['id'] ?? 0)),
        default => ['ok' => false, 'mensaje' => 'Acción no reconocida en UsuarioController.'],
    };

    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

