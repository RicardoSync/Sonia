<?php
/**
 * Archivo: UsuarioDTO.php
 * Tipo: Data Transfer Object (DTO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Objeto de transferencia de datos para la entidad `usuarios`.
 * Modela los atributos de acceso (nombre completo, nombre de usuario, hash o contraseña
 * temporal para persistencia, rol, estado activo/inactivo y bitácora de último ingreso).
 * Nunca expone el hash de contraseña en `toArray()` hacia las vistas o respuestas JSON.
 */

class UsuarioDTO
{
    /** @var array<int, string> Roles soportados en Sonia */
    public const ROLES_VALIDOS = ['admin', 'vendedor'];

    /** @var int|null Identificador único del usuario */
    private ?int $id;

    /** @var string Nombre completo de la persona */
    private string $nombre;

    /** @var string Nombre de usuario único para iniciar sesión */
    private string $usuario;

    /** @var string|null Hash bcrypt almacenado o contraseña en tránsito interno hacia DAO */
    private ?string $password;

    /** @var string Rol asignado ('admin' o 'vendedor') */
    private string $rol;

    /** @var int Estado de acceso (1 = Activo, 0 = Inactivo) */
    private int $estado;

    /** @var string|null Fecha y hora del último inicio de sesión exitoso */
    private ?string $ultimoLogin;

    /** @var string|null Fecha y hora de creación del usuario */
    private ?string $createdAt;

    /**
     * Constructor de UsuarioDTO.
     *
     * @param int|null    $id          ID del usuario
     * @param string      $nombre      Nombre completo
     * @param string      $usuario     Identificador de acceso único
     * @param string|null $password    Hash bcrypt (lectura) o texto plano antes de hashear
     * @param string      $rol         Rol operativo ('admin' | 'vendedor')
     * @param int         $estado      1 activo, 0 bloqueado/inactivo
     * @param string|null $ultimoLogin Timestamp del último acceso
     * @param string|null $createdAt   Timestamp de creación
     */
    public function __construct(
        ?int $id = null,
        string $nombre = '',
        string $usuario = '',
        ?string $password = null,
        string $rol = 'admin',
        int $estado = 1,
        ?string $ultimoLogin = null,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->nombre = trim($nombre);
        $this->usuario = strtolower(trim($usuario));
        $this->password = $password !== null && $password !== '' ? $password : null;
        $rolNorm = strtolower(trim($rol));
        $this->rol = in_array($rolNorm, self::ROLES_VALIDOS, true) ? $rolNorm : 'admin';
        $this->estado = $estado ? 1 : 0;
        $this->ultimoLogin = $ultimoLogin;
        $this->createdAt = $createdAt;
    }

    /**
     * Instancia un UsuarioDTO desde un arreglo asociativo proveniente de BD o formulario.
     *
     * @param array<string, mixed> $data Datos del usuario
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null,
            (string) ($data['nombre'] ?? ''),
            (string) ($data['usuario'] ?? ''),
            isset($data['password']) && $data['password'] !== '' ? (string) $data['password'] : null,
            (string) ($data['rol'] ?? 'admin'),
            isset($data['estado']) ? (int) $data['estado'] : 1,
            isset($data['ultimo_login']) ? (string) $data['ultimo_login'] : null,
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
    public function getUsuario(): string
    {
        return $this->usuario;
    }

    /** @param string $usuario */
    public function setUsuario(string $usuario): void
    {
        $this->usuario = strtolower(trim($usuario));
    }

    /** @return string|null */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    /** @param string|null $password */
    public function setPassword(?string $password): void
    {
        $this->password = $password;
    }

    /** @return string */
    public function getRol(): string
    {
        return $this->rol;
    }

    /** @param string $rol */
    public function setRol(string $rol): void
    {
        $rolNorm = strtolower(trim($rol));
        $this->rol = in_array($rolNorm, self::ROLES_VALIDOS, true) ? $rolNorm : 'admin';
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
    public function getUltimoLogin(): ?string
    {
        return $this->ultimoLogin;
    }

    /** @return string|null */
    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    /**
     * Convierte el DTO a un arreglo seguro para JSON (omite deliberadamente `password`).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'usuario' => $this->usuario,
            'rol' => $this->rol,
            'estado' => $this->estado,
            'ultimo_login' => $this->ultimoLogin,
            'created_at' => $this->createdAt,
        ];
    }
}

