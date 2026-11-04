<?php
/**
 * Archivo: EmpresaDTO.php
 * Tipo: Data Transfer Object (DTO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Objeto de transferencia de datos que representa la configuración fiscal,
 * datos de contacto y ruta del logotipo de la empresa emisora de presupuestos.
 * Se utiliza para transportar información estructurada entre el DAO, Controller y View.
 */

class EmpresaDTO
{
    /** @var int|null Identificador único de la empresa */
    private ?int $id;

    /** @var string Nombre o razón social de la empresa */
    private string $nombre;

    /** @var string Registro Federal de Contribuyentes (RFC) */
    private string $rfc;

    /** @var string Dirección física o fiscal completa */
    private string $direccion;

    /** @var string Número telefónico de contacto */
    private string $telefono;

    /** @var string Correo electrónico oficial de contacto */
    private string $correo;

    /** @var string|null Ruta relativa del logotipo almacenado en assets/img/ */
    private ?string $rutaLogotipo;

    /** @var string|null Fecha y hora de registro */
    private ?string $createdAt;

    /**
     * Constructor de EmpresaDTO.
     *
     * @param int|null    $id           ID de la empresa
     * @param string      $nombre       Nombre comercial o razón social
     * @param string      $rfc          RFC fiscal
     * @param string      $direccion    Domicilio fiscal
     * @param string      $telefono     Teléfono de contacto
     * @param string      $correo       Correo electrónico
     * @param string|null $rutaLogotipo Ruta del archivo de logotipo en assets/img/
     * @param string|null $createdAt    Fecha de creación del registro
     */
    public function __construct(
        ?int $id = null,
        string $nombre = '',
        string $rfc = '',
        string $direccion = '',
        string $telefono = '',
        string $correo = '',
        ?string $rutaLogotipo = 'assets/img/logo.png',
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->nombre = trim($nombre);
        $this->rfc = strtoupper(trim($rfc));
        $this->direccion = trim($direccion);
        $this->telefono = trim($telefono);
        $this->correo = trim($correo);
        $this->rutaLogotipo = $rutaLogotipo;
        $this->createdAt = $createdAt;
    }

    /**
     * Construye una instancia de EmpresaDTO a partir de un arreglo asociativo.
     *
     * @param array<string, mixed> $data Arreglo con columnas de BD o formulario
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null,
            (string) ($data['nombre'] ?? ''),
            (string) ($data['rfc'] ?? ''),
            (string) ($data['direccion'] ?? ''),
            (string) ($data['telefono'] ?? ''),
            (string) ($data['correo'] ?? ''),
            isset($data['ruta_logotipo']) && $data['ruta_logotipo'] !== '' ? (string) $data['ruta_logotipo'] : 'assets/img/logo.png',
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
    public function getRfc(): string
    {
        return $this->rfc;
    }

    /** @param string $rfc */
    public function setRfc(string $rfc): void
    {
        $this->rfc = strtoupper(trim($rfc));
    }

    /** @return string */
    public function getDireccion(): string
    {
        return $this->direccion;
    }

    /** @param string $direccion */
    public function setDireccion(string $direccion): void
    {
        $this->direccion = trim($direccion);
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

    /** @return string */
    public function getCorreo(): string
    {
        return $this->correo;
    }

    /** @param string $correo */
    public function setCorreo(string $correo): void
    {
        $this->correo = trim($correo);
    }

    /** @return string|null */
    public function getRutaLogotipo(): ?string
    {
        return $this->rutaLogotipo;
    }

    /** @param string|null $rutaLogotipo */
    public function setRutaLogotipo(?string $rutaLogotipo): void
    {
        $this->rutaLogotipo = $rutaLogotipo;
    }

    /** @return string|null */
    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    /**
     * Convierte el objeto DTO en un arreglo asociativo listo para JSON o vistas.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'rfc' => $this->rfc,
            'direccion' => $this->direccion,
            'telefono' => $this->telefono,
            'correo' => $this->correo,
            'ruta_logotipo' => $this->rutaLogotipo,
            'created_at' => $this->createdAt,
        ];
    }
}

