<?php
/**
 * Archivo: PagoPresupuestoDTO.php
 * Tipo: Data Transfer Object (DTO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Objeto de transferencia de datos para los pagos/abonos aplicados a presupuestos
 * aprobados (tabla `presupuesto_pagos`). Soporta periodicidad semanal, quincenal
 * y mensual, control de saldo anterior/restante y datos informativos del recibo.
 */

class PagoPresupuestoDTO
{
    /** @var array<int, string> Periodicidades válidas de pago */
    public const PERIODICIDADES_VALIDAS = ['semanal', 'quincenal', 'mensual'];

    /** @var array<string, string> Etiquetas legibles por periodicidad */
    public const PERIODICIDADES_LABELS = [
        'semanal' => 'Semanal',
        'quincenal' => 'Quincenal',
        'mensual' => 'Mensual',
    ];

    private ?int $id;
    private string $folioRecibo;
    private int $presupuestoId;
    private ?int $usuarioId;
    private string $fechaPago;
    private float $monto;
    private string $periodicidad;
    private string $metodoPago;
    private ?string $referencia;
    private ?string $notas;
    private float $saldoAnterior;
    private float $saldoRestante;
    private ?string $createdAt;

    /** @var array<string, mixed> Datos extra provenientes de JOINs (presupuesto, cliente, usuario) */
    private array $meta;

    public function __construct(
        ?int $id = null,
        string $folioRecibo = '',
        int $presupuestoId = 0,
        ?int $usuarioId = null,
        string $fechaPago = '',
        float $monto = 0.00,
        string $periodicidad = 'mensual',
        string $metodoPago = 'Efectivo',
        ?string $referencia = null,
        ?string $notas = null,
        float $saldoAnterior = 0.00,
        float $saldoRestante = 0.00,
        ?string $createdAt = null,
        array $meta = []
    ) {
        $this->id = $id;
        $this->folioRecibo = strtoupper(trim($folioRecibo));
        $this->presupuestoId = $presupuestoId;
        $this->usuarioId = $usuarioId;
        $this->fechaPago = trim($fechaPago) !== '' ? trim($fechaPago) : date('Y-m-d');
        $this->monto = round(max(0, $monto), 2);
        $per = strtolower(trim($periodicidad));
        $this->periodicidad = in_array($per, self::PERIODICIDADES_VALIDAS, true) ? $per : 'mensual';
        $this->metodoPago = trim($metodoPago) !== '' ? trim($metodoPago) : 'Efectivo';
        $this->referencia = $referencia !== null && trim($referencia) !== '' ? trim($referencia) : null;
        $this->notas = $notas !== null && trim($notas) !== '' ? trim($notas) : null;
        $this->saldoAnterior = round(max(0, $saldoAnterior), 2);
        $this->saldoRestante = round(max(0, $saldoRestante), 2);
        $this->createdAt = $createdAt;
        $this->meta = $meta;
    }

    /**
     * Construye un PagoPresupuestoDTO a partir de un arreglo asociativo.
     *
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $meta = [];
        $camposMeta = [
            'presupuesto_folio',
            'presupuesto_fecha',
            'presupuesto_total',
            'presupuesto_subtotal',
            'presupuesto_impuesto',
            'presupuesto_estado',
            'cliente_id',
            'cliente_nombre',
            'cliente_telefono',
            'cliente_correo',
            'cliente_direccion',
            'usuario_nombre',
        ];
        foreach ($camposMeta as $campo) {
            if (array_key_exists($campo, $data)) {
                $meta[$campo] = $data[$campo];
            }
        }

        return new self(
            isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null,
            (string) ($data['folio_recibo'] ?? ''),
            isset($data['presupuesto_id']) ? (int) $data['presupuesto_id'] : 0,
            isset($data['usuario_id']) && $data['usuario_id'] !== '' ? (int) $data['usuario_id'] : null,
            (string) ($data['fecha_pago'] ?? date('Y-m-d')),
            isset($data['monto']) ? (float) $data['monto'] : 0.00,
            (string) ($data['periodicidad'] ?? 'mensual'),
            (string) ($data['metodo_pago'] ?? 'Efectivo'),
            isset($data['referencia']) ? (string) $data['referencia'] : null,
            isset($data['notas']) ? (string) $data['notas'] : null,
            isset($data['saldo_anterior']) ? (float) $data['saldo_anterior'] : 0.00,
            isset($data['saldo_restante']) ? (float) $data['saldo_restante'] : 0.00,
            isset($data['created_at']) ? (string) $data['created_at'] : null,
            $meta
        );
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getFolioRecibo(): string { return $this->folioRecibo; }
    public function setFolioRecibo(string $folio): void { $this->folioRecibo = strtoupper(trim($folio)); }
    public function getPresupuestoId(): int { return $this->presupuestoId; }
    public function getUsuarioId(): ?int { return $this->usuarioId; }
    public function getFechaPago(): string { return $this->fechaPago; }
    public function getMonto(): float { return $this->monto; }
    public function getPeriodicidad(): string { return $this->periodicidad; }
    public function getPeriodicidadLabel(): string
    {
        return self::PERIODICIDADES_LABELS[$this->periodicidad] ?? ucfirst($this->periodicidad);
    }
    public function getMetodoPago(): string { return $this->metodoPago; }
    public function getReferencia(): ?string { return $this->referencia; }
    public function getNotas(): ?string { return $this->notas; }
    public function getSaldoAnterior(): float { return $this->saldoAnterior; }
    public function getSaldoRestante(): float { return $this->saldoRestante; }
    public function getCreatedAt(): ?string { return $this->createdAt; }

    /** @return array<string, mixed> */
    public function getMeta(): array { return $this->meta; }

    /**
     * Calcula la fecha sugerida del próximo abono según la periodicidad elegida,
     * o retorna null si el presupuesto ya fue liquidado.
     */
    public function getFechaProximoPago(): ?string
    {
        if ($this->saldoRestante <= 0.0) {
            return null;
        }
        $ts = strtotime($this->fechaPago);
        if ($ts === false) {
            return null;
        }
        return match ($this->periodicidad) {
            'semanal' => date('Y-m-d', strtotime('+7 days', $ts)),
            'quincenal' => date('Y-m-d', strtotime('+15 days', $ts)),
            default => date('Y-m-d', strtotime('+1 month', $ts)),
        };
    }

    /**
     * Serializa el pago a un arreglo asociativo para respuestas JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_merge($this->meta, [
            'id' => $this->id,
            'folio_recibo' => $this->folioRecibo,
            'presupuesto_id' => $this->presupuestoId,
            'usuario_id' => $this->usuarioId,
            'fecha_pago' => $this->fechaPago,
            'monto' => $this->monto,
            'periodicidad' => $this->periodicidad,
            'periodicidad_label' => $this->getPeriodicidadLabel(),
            'metodo_pago' => $this->metodoPago,
            'referencia' => $this->referencia,
            'notas' => $this->notas,
            'saldo_anterior' => $this->saldoAnterior,
            'saldo_restante' => $this->saldoRestante,
            'fecha_proximo_pago' => $this->getFechaProximoPago(),
            'liquidado' => $this->saldoRestante <= 0.0,
            'created_at' => $this->createdAt,
        ]);
    }
}

