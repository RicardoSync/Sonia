<?php
/**
 * Archivo: DTO/AdminwispApiDTO.php
 * Tipo: Data Transfer Object (DTO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Modela la configuración única (`id = 1`) de integración con la API de AdminWisp
 * (Endpoint base, token de seguridad, subdominio e ID de usuario administrador).
 */

class AdminwispApiDTO
{
    /** @var int Identificador fijo (limitado a 1 registro) */
    private int $id;

    /** @var string URL base del servidor AdminWisp (ej. https://miwispro.net) */
    private string $endpoint;

    /** @var string Token de seguridad configurado en AdminWisp */
    private string $token;

    /** @var string Subdominio del tenant en AdminWisp */
    private string $subdominio;

    /** @var int ID de usuario administrador en AdminWisp */
    private int $idUsuarioAdmin;

    /** @var string|null Fecha de creación */
    private ?string $createdAt;

    /** @var string|null Fecha de última actualización */
    private ?string $updatedAt;

    public function __construct(
        int $id = 1,
        string $endpoint = '',
        string $token = '',
        string $subdominio = '',
        int $idUsuarioAdmin = 0,
        ?string $createdAt = null,
        ?string $updatedAt = null
    ) {
        $this->id = 1;
        $this->endpoint = rtrim(trim($endpoint), '/');
        $this->token = trim($token);
        $this->subdominio = strtolower(trim($subdominio));
        $this->idUsuarioAdmin = max(0, $idUsuarioAdmin);
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    /**
     * Construye un AdminwispApiDTO desde un arreglo asociativo.
     *
     * @param array<string, mixed> $data Datos del registro
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            1,
            (string) ($data['endpoint'] ?? ''),
            (string) ($data['token'] ?? ''),
            (string) ($data['subdominio'] ?? ''),
            (int) ($data['id_usuario_admin'] ?? 0),
            isset($data['created_at']) ? (string) $data['created_at'] : null,
            isset($data['updated_at']) ? (string) $data['updated_at'] : null
        );
    }

    public function getId(): int { return $this->id; }
    public function getEndpoint(): string { return $this->endpoint; }
    public function getToken(): string { return $this->token; }
    public function getSubdominio(): string { return $this->subdominio; }
    public function getIdUsuarioAdmin(): int { return $this->idUsuarioAdmin; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    public function setToken(string $token): void { $this->token = trim($token); }

    /**
     * Devuelve una versión enmascarada del token para visualización segura.
     */
    public function getTokenEnmascarado(): string
    {
        $len = strlen($this->token);
        if ($len <= 6) {
            return str_repeat('•', max(4, $len));
        }
        return substr($this->token, 0, 3) . str_repeat('•', min(12, $len - 6)) . substr($this->token, -3);
    }

    /**
     * Serializa el DTO a arreglo asociativo para respuestas JSON.
     *
     * @param bool $incluirTokenPlano Si es true incluye el token completo (para edición del admin)
     * @return array<string, mixed>
     */
    public function toArray(bool $incluirTokenPlano = false): array
    {
        $arr = [
            'id' => $this->id,
            'endpoint' => $this->endpoint,
            'token_enmascarado' => $this->getTokenEnmascarado(),
            'subdominio' => $this->subdominio,
            'id_usuario_admin' => $this->idUsuarioAdmin,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
        if ($incluirTokenPlano) {
            $arr['token'] = $this->token;
        }
        return $arr;
    }
}

