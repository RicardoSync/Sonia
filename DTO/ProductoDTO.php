<?php
/**
 * Archivo: ProductoDTO.php
 * Tipo: Data Transfer Object (DTO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Objeto de transferencia de datos para el catálogo de Productos y Servicios.
 * Permite estructurar artículos, conceptos, precios base, unidades de medida
 * y estado activo/inactivo para agilizar la captura de presupuestos.
 */

class ProductoDTO
{
    /** @var int|null Identificador único del producto o servicio */
    private ?int $id;

    /** @var string Código interno o SKU único (ej. SRV-001, PRD-001) */
    private string $codigo;

    /** @var string Nombre corto del producto o servicio */
    private string $nombre;

    /** @var string|null Descripción detallada que puede insertarse en el presupuesto */
    private ?string $descripcion;

    /** @var string Clasificación del ítem: 'producto' o 'servicio' */
    private string $tipo;

    /** @var string Unidad de medida (ej. Pieza, Servicio, Metro, Hora, Lote) */
    private string $unidad;

    /** @var float Precio unitario base sugerido antes de impuestos */
    private float $precio;

    /** @var int Estado del registro (1 = Activo, 0 = Inactivo) */
    private int $estado;

    /** @var string|null Fecha y hora de creación */
    private ?string $createdAt;

    /**
     * Constructor de ProductoDTO.
     *
     * @param int|null    $id          ID del producto/servicio
     * @param string      $codigo      Código SKU único
     * @param string      $nombre      Nombre comercial del concepto
     * @param string|null $descripcion Detalle técnico o alcance
     * @param string      $tipo        'producto' o 'servicio'
     * @param string      $unidad      Unidad de medida
     * @param float       $precio      Precio unitario base
     * @param int         $estado      1 activo, 0 inactivo
     * @param string|null $createdAt   Fecha de registro
     */
    public function __construct(
        ?int $id = null,
        string $codigo = '',
        string $nombre = '',
        ?string $descripcion = null,
        string $tipo = 'servicio',
        string $unidad = 'Servicio',
        float $precio = 0.00,
        int $estado = 1,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->codigo = strtoupper(trim($codigo));
        $this->nombre = trim($nombre);
        $this->descripcion = $descripcion !== null && trim($descripcion) !== '' ? trim($descripcion) : null;
        $tipoNorm = strtolower(trim($tipo));
        $this->tipo = in_array($tipoNorm, ['producto', 'servicio'], true) ? $tipoNorm : 'servicio';
        $this->unidad = trim($unidad) !== '' ? trim($unidad) : 'Servicio';
        $this->precio = round(max(0, $precio), 2);
        $this->estado = $estado ? 1 : 0;
        $this->createdAt = $createdAt;
    }

    /**
     * Instancia un ProductoDTO a partir de un arreglo asociativo.
     *
     * @param array<string, mixed> $data Datos de BD o formulario
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null,
            (string) ($data['codigo'] ?? ''),
            (string) ($data['nombre'] ?? ''),
            isset($data['descripcion']) ? (string) $data['descripcion'] : null,
            (string) ($data['tipo'] ?? 'servicio'),
            (string) ($data['unidad'] ?? 'Servicio'),
            isset($data['precio']) ? (float) $data['precio'] : 0.00,
            isset($data['estado']) ? (int) $data['estado'] : 1,
            isset($data['created_at']) ? (string) $data['created_at'] : null
        );
    }

    /** @return int|null */
    public function getId(): ?int
    {
        return $this->id;
    }

    /** @param int|null $id */
    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    /** @return string */
    public function getCodigo(): string
    {
        return $this->codigo;
    }

    /** @param string $codigo */
    public function setCodigo(string $codigo): void
    {
        $this->codigo = strtoupper(trim($codigo));
    }

    /** @return string */
    public function getNombre(): string
    {
        return $this->nombre;
    }

    /** @param string $nombre */
    public function setNombre(string $nombre): void
    {
        $this->nombre = trim($nombre);
    }

    /** @return string|null */
    public function getDescripcion(): ?string
    {
        return $this->descripcion;
    }

    /** @param string|null $descripcion */
    public function setDescripcion(?string $descripcion): void
    {
        $this->descripcion = $descripcion !== null && trim($descripcion) !== '' ? trim($descripcion) : null;
    }

    /** @return string */
    public function getTipo(): string
    {
        return $this->tipo;
    }

    /** @param string $tipo */
    public function setTipo(string $tipo): void
    {
        $tipoNorm = strtolower(trim($tipo));
        $this->tipo = in_array($tipoNorm, ['producto', 'servicio'], true) ? $tipoNorm : 'servicio';
    }

    /** @return string */
    public function getUnidad(): string
    {
        return $this->unidad;
    }

    /** @param string $unidad */
    public function setUnidad(string $unidad): void
    {
        $this->unidad = trim($unidad) !== '' ? trim($unidad) : 'Servicio';
    }

    /** @return float */
    public function getPrecio(): float
    {
        return $this->precio;
    }

    /** @param float $precio */
    public function setPrecio(float $precio): void
    {
        $this->precio = round(max(0, $precio), 2);
    }

    /** @return int */
    public function getEstado(): int
    {
        return $this->estado;
    }

    /** @param int $estado */
    public function setEstado(int $estado): void
    {
        $this->estado = $estado ? 1 : 0;
    }

    /** @return string|null */
    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    /**
     * Convierte el DTO en un arreglo asociativo para respuestas JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'tipo' => $this->tipo,
            'unidad' => $this->unidad,
            'precio' => $this->precio,
            'estado' => $this->estado,
            'created_at' => $this->createdAt,
        ];
    }
}

