<?php
/**
 * Archivo: PresupuestoDetalleDTO.php
 * Tipo: Data Transfer Object (DTO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Objeto de transferencia de datos que representa una partida o concepto
 * individual dentro de un presupuesto (tabla `presupuesto_detalles`).
 * Calcula de forma consistente el importe subtotal (cantidad * precio_unitario).
 */

class PresupuestoDetalleDTO
{
    /** @var int|null Identificador único de la partida */
    private ?int $id;

    /** @var int|null ID del presupuesto padre al que pertenece */
    private ?int $presupuestoId;

    /** @var int|null ID del producto/servicio del catálogo (opcional si es concepto libre) */
    private ?int $productoId;

    /** @var int Cantidad de unidades solicitadas */
    private int $cantidad;

    /** @var string Descripción completa del producto, servicio o concepto cotizado */
    private string $descripcion;

    /** @var float Precio unitario de la partida */
    private float $precioUnitario;

    /** @var float Importe subtotal de la partida (cantidad * precioUnitario) */
    private float $subtotal;

    /** @var string|null Código del producto en catálogo (informativo en consultas JOIN) */
    private ?string $productoCodigo;

    /**
     * Constructor de PresupuestoDetalleDTO.
     *
     * @param int|null    $id             ID del detalle
     * @param int|null    $presupuestoId  ID del encabezado de presupuesto
     * @param int|null    $productoId     ID opcional en catálogo `productos`
     * @param int         $cantidad       Cantidad de unidades
     * @param string      $descripcion    Concepto o servicio detallado
     * @param float       $precioUnitario Precio por unidad
     * @param float|null  $subtotal       Importe de la línea (se autocalcula si es null)
     * @param string|null $productoCodigo Código opcional del catálogo
     */
    public function __construct(
        ?int $id = null,
        ?int $presupuestoId = null,
        ?int $productoId = null,
        int $cantidad = 1,
        string $descripcion = '',
        float $precioUnitario = 0.00,
        ?float $subtotal = null,
        ?string $productoCodigo = null
    ) {
        $this->id = $id;
        $this->presupuestoId = $presupuestoId;
        $this->productoId = $productoId !== null && $productoId > 0 ? $productoId : null;
        $this->cantidad = max(1, $cantidad);
        $this->descripcion = trim($descripcion);
        $this->precioUnitario = round(max(0, $precioUnitario), 2);
        $this->subtotal = $subtotal !== null
            ? round($subtotal, 2)
            : round($this->cantidad * $this->precioUnitario, 2);
        $this->productoCodigo = $productoCodigo;
    }

    /**
     * Crea una instancia de PresupuestoDetalleDTO desde un arreglo asociativo.
     *
     * @param array<string, mixed> $data Datos provenientes de BD o JSON
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $cantidad = isset($data['cantidad']) ? max(1, (int) $data['cantidad']) : 1;
        $precioUnitario = isset($data['precio_unitario']) ? (float) $data['precio_unitario'] : 0.00;
        $subtotal = round($cantidad * $precioUnitario, 2);

        return new self(
            isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null,
            isset($data['presupuesto_id']) && $data['presupuesto_id'] !== '' ? (int) $data['presupuesto_id'] : null,
            isset($data['producto_id']) && $data['producto_id'] !== '' && (int) $data['producto_id'] > 0 ? (int) $data['producto_id'] : null,
            $cantidad,
            (string) ($data['descripcion'] ?? ''),
            $precioUnitario,
            $subtotal,
            isset($data['producto_codigo']) ? (string) $data['producto_codigo'] : null
        );
    }

    /** @return int|null */
    public function getId(): ?int
    {
        return $this->id;
    }

    /** @return int|null */
    public function getPresupuestoId(): ?int
    {
        return $this->presupuestoId;
    }

    /** @param int|null $presupuestoId */
    public function setPresupuestoId(?int $presupuestoId): void
    {
        $this->presupuestoId = $presupuestoId;
    }

    /** @return int|null */
    public function getProductoId(): ?int
    {
        return $this->productoId;
    }

    /** @return int */
    public function getCantidad(): int
    {
        return $this->cantidad;
    }

    /** @return string */
    public function getDescripcion(): string
    {
        return $this->descripcion;
    }

    /** @return float */
    public function getPrecioUnitario(): float
    {
        return $this->precioUnitario;
    }

    /** @return float */
    public function getSubtotal(): float
    {
        return $this->subtotal;
    }

    /**
     * Convierte la partida a arreglo asociativo.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'presupuesto_id' => $this->presupuestoId,
            'producto_id' => $this->productoId,
            'producto_codigo' => $this->productoCodigo,
            'cantidad' => $this->cantidad,
            'descripcion' => $this->descripcion,
            'precio_unitario' => $this->precioUnitario,
            'subtotal' => $this->subtotal,
        ];
    }
}

