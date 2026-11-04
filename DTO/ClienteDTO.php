<?php
/**
 * Archivo: ClienteDTO.php
 * Tipo: Data Transfer Object (DTO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Objeto de transferencia de datos para la entidad Cliente.
 * Encapsula la información personal, comercial y de contacto de los clientes
 * a quienes se emiten los presupuestos en Sonia.
 */

class ClienteDTO
{
    /** @var int|null Identificador único del cliente */
    private ?int $id;

    /** @var string Nombre completo o razón social del cliente */
    private string $nombre;

    /** @var string Número telefónico del cliente */
    private string $telefono;

    /** @var string|null Correo electrónico del cliente */
    private ?string $correo;

    /** @var string|null Dirección o domicilio del cliente */
    private ?string $direccion;

    /** @var string|null Fecha y hora de alta en el sistema */
    private ?string $createdAt;

    /** @var int Cantidad total de presupuestos asociados (campo calculado opcional) */
    private int $totalPresupuestos;

    /**
     * Constructor de ClienteDTO.
     *
     * @param int|null    $id                ID del cliente
     * @param string      $nombre            Nombre o empresa del cliente
     * @param string      $telefono          Teléfono de contacto
     * @param string|null $correo            Correo electrónico opcional
     * @param string|null $direccion         Dirección opcional
     * @param string|null $createdAt         Fecha de creación
     * @param int         $totalPresupuestos Conteo de presupuestos asociados
     */
    public function __construct(
        ?int $id = null,
        string $nombre = '',
        string $telefono = '',
        ?string $correo = null,
        ?string $direccion = null,
        ?string $createdAt = null,
        int $totalPresupuestos = 0
    ) {
        $this->id = $id;
        $this->nombre = trim($nombre);
        $this->telefono = trim($telefono);
        $this->correo = $correo !== null && trim($correo) !== '' ? trim($correo) : null;
        $this->direccion = $direccion !== null && trim($direccion) !== '' ? trim($direccion) : null;
        $this->createdAt = $createdAt;
        $this->totalPresupuestos = $totalPresupuestos;
    }

    /**
     * Crea una instancia de ClienteDTO desde un arreglo asociativo.
     *
     * @param array<string, mixed> $data Datos provenientes de BD o petición HTTP
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null,
            (string) ($data['nombre'] ?? ''),
            (string) ($data['telefono'] ?? ''),
            isset($data['correo']) ? (string) $data['correo'] : null,
            isset($data['direccion']) ? (string) $data['direccion'] : null,
            isset($data['created_at']) ? (string) $data['created_at'] : null,
            isset($data['total_presupuestos']) ? (int) $data['total_presupuestos'] : 0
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
    public function getNombre(): string
    {
        return $this->nombre;
    }

    /** @param string $nombre */
    public function setNombre(string $nombre): void
    {
        $this->nombre = trim($nombre);
    }

    /** @return string */
    public function getTelefono(): string
    {
        return $this->telefono;
    }

    /** @param string $telefono */
    public function setTelefono(string $telefono): void
    {
        $this->telefono = trim($telefono);
    }

    /** @return string|null */
    public function getCorreo(): ?string
    {
        return $this->correo;
    }

    /** @param string|null $correo */
    public function setCorreo(?string $correo): void
    {
        $this->correo = $correo !== null && trim($correo) !== '' ? trim($correo) : null;
    }

    /** @return string|null */
    public function getDireccion(): ?string
    {
        return $this->direccion;
    }

    /** @param string|null $direccion */
    public function setDireccion(?string $direccion): void
    {
        $this->direccion = $direccion !== null && trim($direccion) !== '' ? trim($direccion) : null;
    }

    /** @return string|null */
    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    /** @return int */
    public function getTotalPresupuestos(): int
    {
        return $this->totalPresupuestos;
    }

    /**
     * Convierte el DTO a un arreglo asociativo serializable a JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'telefono' => $this->telefono,
            'correo' => $this->correo,
            'direccion' => $this->direccion,
            'created_at' => $this->createdAt,
            'total_presupuestos' => $this->totalPresupuestos,
        ];
    }
}

