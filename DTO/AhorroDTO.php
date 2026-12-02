<?php
/**
 * Archivo: AhorroDTO.php
 * Tipo: Data Transfer Object (DTO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Objeto de transferencia de datos para los movimientos de Ahorro.
 * Es un registro de control personal (no ligado a ingresos ni presupuestos)
 * que permite anotar depósitos y retiros para saber cuánto se debería tener ahorrado.
 */

class AhorroDTO
{
    /** Tipos de movimiento permitidos */
    public const TIPOS = ['deposito', 'retiro'];

    /** @var int|null Identificador único del movimiento */
    private ?int $id;

    /** @var string Fecha del movimiento (YYYY-MM-DD) */
    private string $fecha;

    /** @var string Tipo de movimiento: 'deposito' o 'retiro' */
    private string $tipo;

    /** @var float Monto del movimiento (siempre positivo) */
    private float $monto;

    /** @var string|null Concepto corto (ej. Quincena, Aguinaldo, Emergencia) */
    private ?string $concepto;

    /** @var string|null Notas adicionales */
    private ?string $notas;

    /** @var string|null Fecha y hora de registro */
    private ?string $createdAt;

    /**
     * Constructor de AhorroDTO.
     *
     * @param int|null    $id        ID del movimiento
     * @param string      $fecha     Fecha del movimiento YYYY-MM-DD
     * @param string      $tipo      'deposito' o 'retiro'
     * @param float       $monto     Monto positivo
     * @param string|null $concepto  Concepto corto
     * @param string|null $notas     Notas adicionales
     * @param string|null $createdAt Fecha de registro
     */
    public function __construct(
        ?int $id = null,
        string $fecha = '',
        string $tipo = 'deposito',
        float $monto = 0.00,
        ?string $concepto = null,
        ?string $notas = null,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->fecha = trim($fecha);
        $this->setTipo($tipo);
        $this->setMonto($monto);
        $this->setConcepto($concepto);
        $this->setNotas($notas);
        $this->createdAt = $createdAt;
    }

    /**
     * Instancia un AhorroDTO a partir de un arreglo asociativo.
     *
     * @param array<string, mixed> $data Datos de BD o formulario
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null,
            (string) ($data['fecha'] ?? ''),
            (string) ($data['tipo'] ?? 'deposito'),
            isset($data['monto']) && is_numeric($data['monto']) ? (float) $data['monto'] : 0.00,
            isset($data['concepto']) ? (string) $data['concepto'] : null,
            isset($data['notas']) ? (string) $data['notas'] : null,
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
    public function getFecha(): string
    {
        return $this->fecha;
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
        $this->tipo = in_array($tipoNorm, self::TIPOS, true) ? $tipoNorm : 'deposito';
    }

    /** @return float */
    public function getMonto(): float
    {
        return $this->monto;
    }

    /** @param float $monto */
    public function setMonto(float $monto): void
    {
        $this->monto = round(max(0, $monto), 2);
    }

    /** @return string|null */
    public function getConcepto(): ?string
    {
        return $this->concepto;
    }

    /** @param string|null $concepto */
    public function setConcepto(?string $concepto): void
    {
        $this->concepto = $concepto !== null && trim($concepto) !== '' ? trim($concepto) : null;
    }

    /** @return string|null */
    public function getNotas(): ?string
    {
        return $this->notas;
    }

    /** @param string|null $notas */
    public function setNotas(?string $notas): void
    {
        $this->notas = $notas !== null && trim($notas) !== '' ? trim($notas) : null;
    }

    /** @return string|null */
    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    /**
     * Monto con signo: positivo si es depósito, negativo si es retiro.
     *
     * @return float
     */
    public function getMontoConSigno(): float
    {
        return $this->tipo === 'retiro' ? -$this->monto : $this->monto;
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
            'fecha' => $this->fecha,
            'tipo' => $this->tipo,
            'monto' => $this->monto,
            'concepto' => $this->concepto,
            'notas' => $this->notas,
            'created_at' => $this->createdAt,
        ];
    }
}
