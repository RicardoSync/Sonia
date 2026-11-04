<?php
/**
 * Archivo: ProductoController.php
 * Tipo: Controller (Controlador HTTP / AJAX)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Controlador encargado del CRUD completo del módulo de Productos y Servicios.
 * Gestiona validaciones de códigos únicos, precios, sugerencia automática de SKU,
 * filtros por fecha de creación y clasificación (producto / servicio).
 */

require_once __DIR__ . '/../DAO/ProductoDAO.php';
require_once __DIR__ . '/../DTO/ProductoDTO.php';

class ProductoController
{
    /** @var ProductoDAO Acceso a datos del catálogo de productos */
    private ProductoDAO $productoDAO;

    /**
     * Constructor de ProductoController.
     *
     * @param mysqli $conexion Conexión activa proveniente de Includes/config.php
     */
    public function __construct(mysqli $conexion)
    {
        $this->productoDAO = new ProductoDAO($conexion);
    }

    /**
     * Lista los productos y servicios aplicando filtros de fecha, tipo y estado.
     *
     * @param array<string, mixed> $filtros Parámetros de filtrado
     * @return array<string, mixed>
     */
    public function listar(array $filtros = []): array
    {
        $fechaInicio = !empty($filtros['fecha_inicio']) ? trim((string) $filtros['fecha_inicio']) : null;
        $fechaFin = !empty($filtros['fecha_fin']) ? trim((string) $filtros['fecha_fin']) : null;
        $tipo = !empty($filtros['tipo']) ? trim((string) $filtros['tipo']) : null;
        $soloActivos = !empty($filtros['solo_activos']);

        $productos = $this->productoDAO->listar($fechaInicio, $fechaFin, $tipo, $soloActivos);
        $data = array_map(static fn(ProductoDTO $p) => $p->toArray(), $productos);

        return [
            'ok' => true,
            'data' => $data,
            'total' => count($data),
        ];
    }

    /**
     * Obtiene un producto o servicio por su ID.
     *
     * @param int $id ID del producto
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de producto inválido.'];
        }

        $producto = $this->productoDAO->obtenerPorId($id);
        if (!$producto) {
            return ['ok' => false, 'mensaje' => 'El producto o servicio solicitado no existe.'];
        }

        return [
            'ok' => true,
            'data' => $producto->toArray(),
        ];
    }

    /**
     * Genera un código SKU sugerido según el tipo ('servicio' -> SRV-XXX, 'producto' -> PRD-XXX).
     *
     * @param string $tipo Tipo de ítem
     * @return array<string, mixed>
     */
    public function sugerirCodigo(string $tipo = 'servicio'): array
    {
        return [
            'ok' => true,
            'codigo' => $this->productoDAO->sugerirCodigo($tipo),
        ];
    }

    /**
     * Valida y crea un nuevo producto o servicio en el catálogo.
     *
     * @param array<string, mixed> $input Datos del formulario
     * @return array<string, mixed>
     */
    public function crear(array $input): array
    {
        if (empty($input['codigo'])) {
            $input['codigo'] = $this->productoDAO->sugerirCodigo((string) ($input['tipo'] ?? 'servicio'));
        }

        $dto = ProductoDTO::fromArray($input);

        if ($dto->getCodigo() === '') {
            return ['ok' => false, 'mensaje' => 'El código del producto/servicio es obligatorio.'];
        }

        if ($dto->getNombre() === '') {
            return ['ok' => false, 'mensaje' => 'El nombre del producto o servicio es obligatorio.'];
        }

        if (!isset($input['precio']) || !is_numeric($input['precio']) || (float) $input['precio'] < 0) {
            return ['ok' => false, 'mensaje' => 'Ingresa un precio unitario válido mayor o igual a 0.'];
        }

        if ($this->productoDAO->existeCodigo($dto->getCodigo())) {
            return ['ok' => false, 'mensaje' => "El código '{$dto->getCodigo()}' ya está registrado en otro ítem."];
        }

        $nuevoId = $this->productoDAO->crear($dto);
        if ($nuevoId === false) {
            return ['ok' => false, 'mensaje' => 'Ocurrió un error al registrar el producto/servicio.'];
        }

        $creado = $this->productoDAO->obtenerPorId($nuevoId);
        return [
            'ok' => true,
            'mensaje' => 'Producto / servicio registrado correctamente.',
            'data' => $creado ? $creado->toArray() : $dto->toArray(),
        ];
    }

    /**
     * Valida y actualiza los datos de un producto o servicio existente.
     *
     * @param array<string, mixed> $input Datos del formulario con `id`
     * @return array<string, mixed>
     */
    public function actualizar(array $input): array
    {
        $dto = ProductoDTO::fromArray($input);

        if ($dto->getId() === null || $dto->getId() <= 0) {
            return ['ok' => false, 'mensaje' => 'ID de producto/servicio inválido.'];
        }

        if (!$this->productoDAO->obtenerPorId($dto->getId())) {
            return ['ok' => false, 'mensaje' => 'El registro que intentas editar no existe.'];
        }

        if ($dto->getCodigo() === '' || $dto->getNombre() === '') {
            return ['ok' => false, 'mensaje' => 'El código y el nombre son obligatorios.'];
        }

        if (!isset($input['precio']) || !is_numeric($input['precio']) || (float) $input['precio'] < 0) {
            return ['ok' => false, 'mensaje' => 'Ingresa un precio unitario válido.'];
        }

        if ($this->productoDAO->existeCodigo($dto->getCodigo(), $dto->getId())) {
            return ['ok' => false, 'mensaje' => "El código '{$dto->getCodigo()}' ya pertenece a otro registro."];
        }

        if ($this->productoDAO->actualizar($dto)) {
            return [
                'ok' => true,
                'mensaje' => 'Producto / servicio actualizado correctamente.',
                'data' => $dto->toArray(),
            ];
        }

        return ['ok' => false, 'mensaje' => 'No se pudieron guardar los cambios del producto/servicio.'];
    }

    /**
     * Elimina un producto o servicio del catálogo.
     *
     * @param int $id ID del registro
     * @return array<string, mixed>
     */
    public function eliminar(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'mensaje' => 'ID inválido para eliminar.'];
        }

        if ($this->productoDAO->eliminar($id)) {
            return [
                'ok' => true,
                'mensaje' => 'Producto / servicio eliminado correctamente.',
            ];
        }

        return ['ok' => false, 'mensaje' => 'No fue posible eliminar el registro o ya no existe.'];
    }
}

// Punto de entrada HTTP/AJAX para peticiones desde assets/js/modulos/productos/productos.js
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_once __DIR__ . '/../Includes/config.php';
    require_once __DIR__ . '/../Includes/auth.php';
    exigirSesionApi();
    header('Content-Type: application/json; charset=utf-8');

    $rawJson = file_get_contents('php://input');
    $jsonBody = !empty($rawJson) ? (json_decode($rawJson, true) ?: []) : [];
    $payload = array_merge($_GET, $_POST, $jsonBody);

    $controller = new ProductoController($conexion);
    $accion = $payload['accion'] ?? 'listar';

    $respuesta = match ($accion) {
        'listar' => $controller->listar($payload),
        'obtener' => $controller->obtener((int) ($payload['id'] ?? 0)),
        'sugerir_codigo' => $controller->sugerirCodigo((string) ($payload['tipo'] ?? 'servicio')),
        'crear' => $controller->crear($payload),
        'actualizar' => $controller->actualizar($payload),
        'eliminar' => $controller->eliminar((int) ($payload['id'] ?? 0)),
        default => ['ok' => false, 'mensaje' => 'Acción no reconocida en ProductoController.'],
    };

    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

