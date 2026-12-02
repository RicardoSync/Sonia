<?php
/**
 * Archivo: PresupuestoDTO.php
 * Tipo: Data Transfer Object (DTO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Objeto de transferencia de datos principal para el encabezado y partidas
 * de un Presupuesto (tabla `presupuestos` y su relación 1:N con `presupuesto_detalles`).
 * Gestiona estados válidos, totales financieros, vigencia y datos del cliente asociado.
 */

require_once __DIR__ . '/PresupuestoDetalleDTO.php';

class PresupuestoDTO
{
    /** @var array<int, string> Lista oficial de estados permitidos para un presupuesto */
    public const ESTADOS_VALIDOS = ['pendiente', 'aprobado', 'rechazado', 'pagado'];

    /** @var array<int, string> Tipos de descuento general permitidos */
    public const TIPOS_DESCUENTO = ['porcentaje', 'monto'];

    /** @var int|null Identificador único del presupuesto */
    private ?int $id;

    /** @var string Folio único del documento (ej. PRES-2026-001) */
    private string $folio;

    /** @var int ID del cliente asociado */
    private int $clienteId;

    /** @var string Fecha de emisión en formato YYYY-MM-DD */
    private string $fecha;

    /** @var int Días naturales de vigencia de la cotización */
    private int $validezDias;

    /** @var string Estado actual: pendiente, aprobado, rechazado o pagado */
    private string $estado;

    /** @var float Suma de subtotales de las partidas antes de impuestos */
    private float $subtotal;

    /** @var string Tipo de descuento general: 'porcentaje' o 'monto' */
    private string $descuentoTipo;

    /** @var float Valor capturado del descuento (% o $ según el tipo) */
    private float $descuentoValor;

    /** @var float Monto monetario descontado del subtotal antes de impuestos */
    private float $descuento;

    /** @var float Monto monetario de impuestos aplicados (ej. IVA) */
    private float $impuesto;

    /** @var float Monto total neto del presupuesto (subtotal - descuento + impuesto) */
    private float $total;

    /** @var string|null Notas, condiciones comerciales u observaciones adicionales */
    private ?string $observaciones;

    /** @var string|null Fecha y hora de creación del registro */
    private ?string $createdAt;

    /** @var PresupuestoDetalleDTO[] Lista de partidas que integran el presupuesto */
    private array $detalles;

    /** @var array<string, mixed> Datos informativos del cliente (provenientes de JOIN) */
    private array $clienteInfo;

    /** @var float Suma de pagos aplicados al presupuesto */
    private float $totalPagado;

    /** @var int Cantidad de recibos/pagos registrados */
    private int $cantidadPagos;

    /**
     * Constructor de PresupuestoDTO.
     *
     * @param int|null                $id            ID del presupuesto
     * @param string                  $folio         Folio único
     * @param int                     $clienteId     ID del cliente
     * @param string                  $fecha         Fecha YYYY-MM-DD
     * @param int                     $validezDias   Días de validez
     * @param string                  $estado        Estado del presupuesto
     * @param float                   $subtotal      Subtotal antes de impuestos
     * @param float                   $impuesto      Impuesto monetario
     * @param float                   $total         Total final
     * @param string|null             $observaciones Observaciones o términos
     * @param string|null             $createdAt     Timestamp de alta
     * @param PresupuestoDetalleDTO[] $detalles      Arreglo de objetos detalle
     * @param array<string, mixed>    $clienteInfo   Información de lectura del cliente
     * @param float                   $totalPagado   Total pagado acumulado
     * @param int                     $cantidadPagos Cantidad de pagos registrados
     * @param string                  $descuentoTipo  'porcentaje' o 'monto'
     * @param float                   $descuentoValor Valor capturado del descuento
     * @param float                   $descuento      Monto descontado antes de impuestos
     */
    public function __construct(
        ?int $id = null,
        string $folio = '',
        int $clienteId = 0,
        string $fecha = '',
        int $validezDias = 15,
        string $estado = 'pendiente',
        float $subtotal = 0.00,
        float $impuesto = 0.00,
        float $total = 0.00,
        ?string $observaciones = null,
        ?string $createdAt = null,
        array $detalles = [],
        array $clienteInfo = [],
        float $totalPagado = 0.00,
        int $cantidadPagos = 0,
        string $descuentoTipo = 'porcentaje',
        float $descuentoValor = 0.00,
        float $descuento = 0.00
    ) {
        $this->id = $id;
        $this->folio = strtoupper(trim($folio));
        $this->clienteId = $clienteId;
        $this->fecha = trim($fecha) !== '' ? trim($fecha) : date('Y-m-d');
        $this->validezDias = max(1, $validezDias);
        $estadoNorm = strtolower(trim($estado));
        $this->estado = in_array($estadoNorm, self::ESTADOS_VALIDOS, true) ? $estadoNorm : 'pendiente';
        $this->subtotal = round(max(0, $subtotal), 2);
        $this->impuesto = round(max(0, $impuesto), 2);
        $this->total = round(max(0, $total), 2);
        $this->observaciones = $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null;
        $this->createdAt = $createdAt;
        $this->detalles = $detalles;
        $this->clienteInfo = $clienteInfo;
        $this->totalPagado = round(max(0, $totalPagado), 2);
        $this->cantidadPagos = max(0, $cantidadPagos);
        $this->descuentoTipo = in_array($descuentoTipo, self::TIPOS_DESCUENTO, true) ? $descuentoTipo : 'porcentaje';
        $this->descuentoValor = round(max(0, $descuentoValor), 2);
        $this->descuento = round(min(max(0, $descuento), $this->subtotal), 2);
    }

    /**
     * Calcula el monto del descuento general sobre un subtotal.
     * El porcentaje se limita a 100 % y el monto fijo nunca supera el subtotal.
     *
     * @param float  $subtotal Suma de partidas
     * @param string $tipo     'porcentaje' o 'monto'
     * @param float  $valor    Valor capturado
     * @return float Monto a descontar, redondeado a centavos
     */
    public static function calcularDescuento(float $subtotal, string $tipo, float $valor): float
    {
        $subtotal = max(0, $subtotal);
        $valor = max(0, $valor);
        $monto = $tipo === 'monto'
            ? min($valor, $subtotal)
            : $subtotal * (min($valor, 100) / 100);
        return round($monto, 2);
    }

    /**
     * Construye un PresupuestoDTO completo (incluyendo detalles) desde un arreglo.
     * Recalcula subtotal y total automáticamente si se proporcionan partidas.
     *
     * @param array<string, mixed> $data Arreglo con datos de encabezado y opcionalmente 'detalles'
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $detallesObj = [];
        $sumaSubtotal = 0.00;

        if (!empty($data['detalles']) && is_array($data['detalles'])) {
            foreach ($data['detalles'] as $item) {
                $det = $item instanceof PresupuestoDetalleDTO
                    ? $item
                    : PresupuestoDetalleDTO::fromArray((array) $item);
                if ($det->getDescripcion() !== '') {
                    $detallesObj[] = $det;
                    $sumaSubtotal += $det->getSubtotal();
                }
            }
        }

        $subtotal = !empty($detallesObj)
            ? round($sumaSubtotal, 2)
            : round((float) ($data['subtotal'] ?? 0.00), 2);

        // Descuento general (se aplica al subtotal antes de impuestos)
        $descTipo = in_array(($data['descuento_tipo'] ?? ''), self::TIPOS_DESCUENTO, true)
            ? (string) $data['descuento_tipo']
            : 'porcentaje';
        $descValor = round(max(0, (float) ($data['descuento_valor'] ?? 0)), 2);
        if ($descTipo === 'porcentaje') {
            $descValor = min($descValor, 100.00);
        }
        $descuento = (empty($detallesObj) && isset($data['descuento']))
            ? round(max(0, (float) $data['descuento']), 2) // Lectura desde BD: respetar monto guardado
            : self::calcularDescuento($subtotal, $descTipo, $descValor);
        $baseImponible = round(max(0, $subtotal - $descuento), 2);

        // Si viene porcentaje_iva en la petición, calcular impuesto exacto sobre la base con descuento;
        // si no, tomar monto impuesto
        if (isset($data['porcentaje_iva']) && $data['porcentaje_iva'] !== '' && (float) $data['porcentaje_iva'] >= 0) {
            $porcentaje = (float) $data['porcentaje_iva'];
            $impuesto = round($baseImponible * ($porcentaje / 100), 2);
        } else {
            $impuesto = round(max(0, (float) ($data['impuesto'] ?? 0.00)), 2);
        }

        $total = round($baseImponible + $impuesto, 2);

        $clienteInfo = [];
        if (isset($data['cliente_nombre'])) {
            $clienteInfo = [
                'nombre' => $data['cliente_nombre'],
                'telefono' => $data['cliente_telefono'] ?? '',
                'correo' => $data['cliente_correo'] ?? '',
                'direccion' => $data['cliente_direccion'] ?? '',
            ];
        }

        return new self(
            isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null,
            (string) ($data['folio'] ?? ''),
            isset($data['cliente_id']) ? (int) $data['cliente_id'] : 0,
            (string) ($data['fecha'] ?? date('Y-m-d')),
            isset($data['validez_dias']) && (int) $data['validez_dias'] > 0 ? (int) $data['validez_dias'] : 15,
            (string) ($data['estado'] ?? 'pendiente'),
            $subtotal,
            $impuesto,
            $total,
            isset($data['observaciones']) ? (string) $data['observaciones'] : null,
            isset($data['created_at']) ? (string) $data['created_at'] : null,
            $detallesObj,
            $clienteInfo,
            isset($data['total_pagado']) ? (float) $data['total_pagado'] : 0.00,
            isset($data['cantidad_pagos']) ? (int) $data['cantidad_pagos'] : 0,
            $descTipo,
            $descValor,
            $descuento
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
    public function getFolio(): string
    {
        return $this->folio;
    }

    /** @param string $folio */
    public function setFolio(string $folio): void
    {
        $this->folio = strtoupper(trim($folio));
    }

    /** @return int */
    public function getClienteId(): int
    {
        return $this->clienteId;
    }

    /** @return string */
    public function getFecha(): string
    {
        return $this->fecha;
    }

    /** @return int */
    public function getValidezDias(): int
    {
        return $this->validezDias;
    }

    /**
     * Calcula la fecha límite de vigencia del presupuesto en formato YYYY-MM-DD.
     *
     * @return string
     */
    public function getFechaVencimiento(): string
    {
        $ts = strtotime($this->fecha);
        if ($ts === false) {
            return $this->fecha;
        }
        return date('Y-m-d', strtotime("+{$this->validezDias} days", $ts));
    }

    /** @return string */
    public function getEstado(): string
    {
        return $this->estado;
    }

    /** @return float */
    public function getSubtotal(): float
    {
        return $this->subtotal;
    }

    /** @return string 'porcentaje' o 'monto' */
    public function getDescuentoTipo(): string
    {
        return $this->descuentoTipo;
    }

    /** @return float Valor capturado (% o $) */
    public function getDescuentoValor(): float
    {
        return $this->descuentoValor;
    }

    /** @return float Monto descontado antes de impuestos */
    public function getDescuento(): float
    {
        return $this->descuento;
    }

    /** @return float Subtotal menos descuento (base para calcular el IVA) */
    public function getBaseImponible(): float
    {
        return round(max(0, $this->subtotal - $this->descuento), 2);
    }

    /** @return float */
    public function getImpuesto(): float
    {
        return $this->impuesto;
    }

    /** @return float */
    public function getTotal(): float
    {
        return $this->total;
    }

    /** @return string|null */
    public function getObservaciones(): ?string
    {
        return $this->observaciones;
    }

    /** @return string|null */
    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    /** @return PresupuestoDetalleDTO[] */
    public function getDetalles(): array
    {
        return $this->detalles;
    }

    /** @param PresupuestoDetalleDTO[] $detalles */
    public function setDetalles(array $detalles): void
    {
        $this->detalles = $detalles;
    }

    /** @return array<string, mixed> */
    public function getClienteInfo(): array
    {
        return $this->clienteInfo;
    }

    /** @return float */
    public function getTotalPagado(): float
    {
        return $this->totalPagado;
    }

    /** @return float */
    public function getSaldoRestante(): float
    {
        return round(max(0.00, $this->total - $this->totalPagado), 2);
    }

    /** @return int */
    public function getCantidadPagos(): int
    {
        return $this->cantidadPagos;
    }

    /**
     * Convierte el PresupuestoDTO completo y sus partidas a un arreglo asociativo.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'folio' => $this->folio,
            'cliente_id' => $this->clienteId,
            'cliente_nombre' => $this->clienteInfo['nombre'] ?? '',
            'cliente_telefono' => $this->clienteInfo['telefono'] ?? '',
            'cliente_correo' => $this->clienteInfo['correo'] ?? '',
            'cliente_direccion' => $this->clienteInfo['direccion'] ?? '',
            'fecha' => $this->fecha,
            'validez_dias' => $this->validezDias,
            'fecha_vencimiento' => $this->getFechaVencimiento(),
            'estado' => $this->estado,
            'subtotal' => $this->subtotal,
            'descuento_tipo' => $this->descuentoTipo,
            'descuento_valor' => $this->descuentoValor,
            'descuento' => $this->descuento,
            'base_imponible' => $this->getBaseImponible(),
            'impuesto' => $this->impuesto,
            'total' => $this->total,
            'total_pagado' => $this->totalPagado,
            'saldo_restante' => $this->getSaldoRestante(),
            'cantidad_pagos' => $this->cantidadPagos,
            'observaciones' => $this->observaciones,
            'created_at' => $this->createdAt,
            'detalles' => array_map(static fn(PresupuestoDetalleDTO $d) => $d->toArray(), $this->detalles),
        ];
    }
}

