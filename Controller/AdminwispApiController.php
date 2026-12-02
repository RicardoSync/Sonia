<?php
/**
 * Archivo: Controller/AdminwispApiController.php
 * Tipo: Controller (Controlador HTTP / AJAX Protegido y Proxy Seguro a AdminWisp)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Gestiona el CRUD restringido a 1 solo registro (`id = 1`) para las credenciales
 * de la API de AdminWisp (crear, editar, ver), permite probar la conexión en vivo
 * y actúa como proxy autenticado para buscar clientes en `{endpoint}/api/api_admin_clientes_v2.php`
 * sin exponer nunca el token de seguridad al navegador.
 */

require_once __DIR__ . '/../DAO/AdminwispApiDAO.php';
require_once __DIR__ . '/../DTO/AdminwispApiDTO.php';

class AdminwispApiController
{
    /** @var AdminwispApiDAO Acceso a datos de configuración AdminWisp */
    private AdminwispApiDAO $dao;

    public function __construct(mysqli $conexion)
    {
        $this->dao = new AdminwispApiDAO($conexion);
    }

    /**
     * Devuelve la configuración actual (`id = 1`) para visualización o edición.
     *
     * @return array<string, mixed>
     */
    public function obtener(): array
    {
        $config = $this->dao->obtener();
        return [
            'ok' => true,
            'configurado' => $config !== null,
            'data' => $config ? $config->toArray(false) : null,
        ];
    }

    /**
     * Crea la configuración única (`id = 1`). Bloquea duplicados si ya existe.
     *
     * @param array<string, mixed> $input Datos del formulario
     * @return array<string, mixed>
     */
    public function crear(array $input): array
    {
        if ($this->dao->obtener() !== null) {
            return [
                'ok' => false,
                'mensaje' => 'Ya existe una configuración de API AdminWisp (ID 1). Usa la opción de editar.',
            ];
        }

        $validacion = $this->validarEntrada($input, true);
        if (!$validacion['ok']) {
            return $validacion;
        }

        /** @var AdminwispApiDTO $dto */
        $dto = $validacion['dto'];
        if (!$this->dao->crear($dto)) {
            return ['ok' => false, 'mensaje' => 'No se pudo guardar la configuración de API AdminWisp.'];
        }

        $guardado = $this->dao->obtener();
        return [
            'ok' => true,
            'mensaje' => 'Configuración de API AdminWisp creada correctamente.',
            'data' => $guardado ? $guardado->toArray(false) : $dto->toArray(false),
        ];
    }

    /**
     * Edita la configuración única (`id = 1`). Si el campo `token` viene vacío,
     * conserva el token previamente almacenado.
     *
     * @param array<string, mixed> $input Datos del formulario
     * @return array<string, mixed>
     */
    public function actualizar(array $input): array
    {
        $existente = $this->dao->obtener();
        if ($existente === null) {
            return [
                'ok' => false,
                'mensaje' => 'Aún no existe una configuración registrada. Créala primero.',
            ];
        }

        $validacion = $this->validarEntrada($input, false);
        if (!$validacion['ok']) {
            return $validacion;
        }

        /** @var AdminwispApiDTO $dto */
        $dto = $validacion['dto'];
        if ($dto->getToken() === '') {
            $dto->setToken($existente->getToken());
        }

        if (!$this->dao->actualizar($dto)) {
            return ['ok' => false, 'mensaje' => 'No se pudo actualizar la configuración de API AdminWisp.'];
        }

        $actualizado = $this->dao->obtener();
        return [
            'ok' => true,
            'mensaje' => 'Configuración de API AdminWisp actualizada correctamente.',
            'data' => $actualizado ? $actualizado->toArray(false) : $dto->toArray(false),
        ];
    }

    /**
     * Prueba la conexión contra `{endpoint}/api/api_admin_clientes_v2.php` con las credenciales guardadas.
     *
     * @return array<string, mixed>
     */
    public function probarConexion(): array
    {
        $config = $this->dao->obtener();
        if ($config === null) {
            return ['ok' => false, 'mensaje' => 'Primero guarda la configuración de API AdminWisp.'];
        }

        $resp = $this->consultarClientesRemoto($config, '', 1);
        if (!$resp['ok']) {
            return $resp;
        }

        $totalRemoto = (int) ($resp['total_registros'] ?? count($resp['data'] ?? []));
        return [
            'ok' => true,
            'mensaje' => "Conexión exitosa con AdminWisp (subdominio: {$config->getSubdominio()} · {$totalRemoto} cliente(s) disponibles).",
        ];
    }

    /**
     * Busca clientes en AdminWisp por nombre, teléfono, ID o DNI y devuelve
     * nombre, teléfono, dirección y metadatos para autocompletar en Sonia.
     *
     * @param string $query Texto de búsqueda escrito por el usuario
     * @return array<string, mixed>
     */
    public function buscarClientes(string $query): array
    {
        $config = $this->dao->obtener();
        if ($config === null) {
            return [
                'ok' => false,
                'configurado' => false,
                'mensaje' => 'Configura primero tu API de AdminWisp en el menú Configuración → API AdminWisp.',
                'data' => [],
            ];
        }

        $q = trim($query);
        if (mb_strlen($q, 'UTF-8') < 2) {
            return [
                'ok' => true,
                'configurado' => true,
                'data' => [],
            ];
        }

        return $this->consultarClientesRemoto($config, $q, 10);
    }

    /**
     * Valida los campos del formulario de configuración AdminWisp.
     *
     * @param array<string, mixed> $input
     * @param bool                 $tokenObligatorio
     * @return array<string, mixed>
     */
    private function validarEntrada(array $input, bool $tokenObligatorio): array
    {
        $endpoint = rtrim(trim((string) ($input['endpoint'] ?? '')), '/');
        $token = trim((string) ($input['token'] ?? ''));
        $subdominio = strtolower(trim((string) ($input['subdominio'] ?? '')));
        $idAdmin = (int) ($input['id_usuario_admin'] ?? 0);

        if ($endpoint === '' || !filter_var($endpoint, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $endpoint)) {
            return ['ok' => false, 'mensaje' => 'El Endpoint debe ser una URL válida (ej. https://miwispro.net).'];
        }

        // Si el usuario pegó "/api" al final del endpoint, normalizar a la URL base
        $endpoint = preg_replace('#/api$#i', '', $endpoint) ?? $endpoint;

        if ($tokenObligatorio && $token === '') {
            return ['ok' => false, 'mensaje' => 'El token de seguridad es obligatorio.'];
        }

        if ($subdominio === '' || !preg_match('/^[a-z0-9._-]{2,100}$/', $subdominio)) {
            return ['ok' => false, 'mensaje' => 'Ingresa un subdominio válido (letras, números o guiones).'];
        }

        if ($idAdmin <= 0) {
            return ['ok' => false, 'mensaje' => 'El ID de usuario administrador debe ser un número mayor a 0.'];
        }

        return [
            'ok' => true,
            'dto' => new AdminwispApiDTO(1, $endpoint, $token, $subdominio, $idAdmin),
        ];
    }

    /**
     * Ejecuta la petición HTTP cURL hacia `{endpoint}/api/api_admin_clientes_v2.php`.
     *
     * @param AdminwispApiDTO $config
     * @param string          $query
     * @param int             $limit
     * @return array<string, mixed>
     */
    private function consultarClientesRemoto(AdminwispApiDTO $config, string $query, int $limit = 10): array
    {
        $url = $config->getEndpoint() . '/api/api_admin_clientes_v2.php';
        $payload = json_encode([
            'token' => $config->getToken(),
            'subdominio' => $config->getSubdominio(),
            'id_usuario' => $config->getIdUsuarioAdmin(),
            'query' => $query,
            'limit' => max(1, min(25, $limit)),
            'page' => 1,
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'X-Token: ' . $config->getToken(),
                'X-Subdomain: ' . $config->getSubdominio(),
            ],
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $raw = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $curlErr !== '') {
            return [
                'ok' => false,
                'configurado' => true,
                'mensaje' => 'No se pudo conectar con AdminWisp: ' . $curlErr,
                'data' => [],
            ];
        }

        $json = json_decode((string) $raw, true);
        if (!is_array($json)) {
            return [
                'ok' => false,
                'configurado' => true,
                'mensaje' => "AdminWisp devolvió una respuesta no válida (HTTP {$httpCode}). Verifica el Endpoint.",
                'data' => [],
            ];
        }

        if (empty($json['success'])) {
            return [
                'ok' => false,
                'configurado' => true,
                'mensaje' => (string) ($json['error'] ?? "AdminWisp rechazó la solicitud (HTTP {$httpCode})."),
                'data' => [],
            ];
        }

        $lista = [];
        foreach ((array) ($json['data'] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $direccion = trim((string) ($item['direccion'] ?? ''));
            $comunidad = trim((string) ($item['nombre_comunidad'] ?? ''));
            if ($direccion === '' && $comunidad !== '' && strtolower($comunidad) !== 'sin comunidad') {
                $direccion = $comunidad;
            } elseif ($direccion !== '' && $comunidad !== '' && strtolower($comunidad) !== 'sin comunidad' && !str_contains(strtolower($direccion), strtolower($comunidad))) {
                $direccion .= ', ' . $comunidad;
            }

            $lista[] = [
                'id' => (int) ($item['id'] ?? 0),
                'numero_cliente' => (string) ($item['numero_cliente'] ?? ''),
                'nombre' => trim((string) ($item['nombre_completo'] ?? '')),
                'telefono' => trim((string) ($item['telefono'] ?? '')),
                'direccion' => $direccion,
                'estado' => (string) ($item['estado_texto'] ?? ''),
                'plan' => (string) ($item['nombre_plan'] ?? ''),
            ];
        }

        return [
            'ok' => true,
            'configurado' => true,
            'total_registros' => (int) ($json['paginacion']['total_registros'] ?? count($lista)),
            'data' => $lista,
        ];
    }
}

// Punto de entrada HTTP / AJAX protegido con sesión obligatoria
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_once __DIR__ . '/../Includes/config.php';
    require_once __DIR__ . '/../Includes/auth.php';
    exigirSesionApi();
    header('Content-Type: application/json; charset=utf-8');

    $rawJson = file_get_contents('php://input');
    $jsonBody = !empty($rawJson) ? (json_decode($rawJson, true) ?: []) : [];
    $payload = array_merge($_GET, $_POST, $jsonBody);

    $controller = new AdminwispApiController($conexion);
    $accion = (string) ($payload['accion'] ?? 'obtener');

    // Modo demo: no se guardan credenciales ni se hacen peticiones a servidores externos
    if (esModoDemo() && $accion !== 'obtener') {
        echo json_encode(respuestaBloqueoDemo('La conexión con AdminWisp'), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $respuesta = match ($accion) {
        'obtener' => $controller->obtener(),
        'crear' => $controller->crear($payload),
        'actualizar' => $controller->actualizar($payload),
        'probar' => $controller->probarConexion(),
        'buscar_clientes' => $controller->buscarClientes((string) ($payload['query'] ?? '')),
        default => ['ok' => false, 'mensaje' => 'Acción no reconocida en AdminwispApiController.'],
    };

    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

