<?php
/**
 * Archivo: EmpresaDAO.php
 * Tipo: Data Access Object (DAO)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Capa de acceso a datos para la tabla `empresa`.
 * Permite consultar y guardar los datos fiscales, de contacto y la ruta del logotipo
 * corporativo empleado en la interfaz y en los documentos PDF de presupuestos.
 */

require_once __DIR__ . '/../DTO/EmpresaDTO.php';

class EmpresaDAO
{
    /** @var mysqli Instancia activa de conexión MySQLi proveniente de Includes/config.php */
    private mysqli $db;

    /**
     * Constructor de EmpresaDAO.
     *
     * @param mysqli $conexion Conexión activa a la base de datos
     */
    public function __construct(mysqli $conexion)
    {
        $this->db = $conexion;
    }

    /**
     * Obtiene el registro principal de configuración de la empresa.
     * Si aún no existe ningún registro, devuelve un EmpresaDTO con valores por defecto.
     *
     * @return EmpresaDTO
     */
    public function obtenerEmpresa(): EmpresaDTO
    {
        $sql = "SELECT id, nombre, rfc, direccion, telefono, correo, ruta_logotipo, created_at
                FROM empresa
                ORDER BY id ASC
                LIMIT 1";
        $result = $this->db->query($sql);

        if ($result && $row = $result->fetch_assoc()) {
            return EmpresaDTO::fromArray($row);
        }

        return new EmpresaDTO(
            null,
            'Sonia',
            'XAXX010101000',
            'Sin dirección configurada',
            '0000000000',
            'contacto@ejemplo.com',
            'assets/img/logo.png'
        );
    }

    /**
     * Guarda (inserta o actualiza) la información de la empresa emisora.
     *
     * @param EmpresaDTO $dto Objeto con los datos actualizados de la empresa
     * @return bool True en caso de éxito, False en caso de error
     */
    public function guardar(EmpresaDTO $dto): bool
    {
        $actual = $this->obtenerEmpresa();

        $nombre = $dto->getNombre();
        $rfc = $dto->getRfc();
        $direccion = $dto->getDireccion();
        $telefono = $dto->getTelefono();
        $correo = $dto->getCorreo();
        $rutaLogo = $dto->getRutaLogotipo() ?? $actual->getRutaLogotipo() ?? 'assets/img/logo.png';

        if ($actual->getId() !== null) {
            $id = $actual->getId();
            $sql = "UPDATE empresa
                    SET nombre = ?, rfc = ?, direccion = ?, telefono = ?, correo = ?, ruta_logotipo = ?
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param('ssssssi', $nombre, $rfc, $direccion, $telefono, $correo, $rutaLogo, $id);
            $ok = $stmt->execute();
            $stmt->close();
            return $ok;
        }

        $sql = "INSERT INTO empresa (nombre, rfc, direccion, telefono, correo, ruta_logotipo)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('ssssss', $nombre, $rfc, $direccion, $telefono, $correo, $rutaLogo);
        $ok = $stmt->execute();
        if ($ok) {
            $dto->setId((int) $this->db->insert_id);
        }
        $stmt->close();
        return $ok;
    }
}

