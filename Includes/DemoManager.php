<?php
/**
 * Archivo: DemoManager.php
 * Tipo: Helper (Modo demo compartido sin cuenta)
 * Sistema: Sonia
 * Desarrollador: Software Escobedo
 *
 * Descripción:
 * Administra la base de datos compartida del modo demo (`SONIA_DEMO_DB`).
 * La crea a partir de `Includes/database.sql` (tablas + datos de ejemplo) y la
 * reinicia automáticamente cuando han pasado más de `SONIA_DEMO_REINICIO_SEG`
 * segundos desde la última carga. El reinicio usa un candado de archivo para
 * que dos peticiones simultáneas no lo ejecuten a la vez.
 */

/** Nombre de la base de datos del modo demo (no se registra en tenants.json). */
const SONIA_DEMO_DB = 'sonia_demo';

/** Cada cuánto se reinician los datos del demo (segundos). */
const SONIA_DEMO_REINICIO_SEG = 3600;

class DemoManager
{
    /** @var string Archivo con la marca de tiempo del último reinicio */
    private string $archivoEstado;

    /** @var string Archivo de candado para serializar reinicios */
    private string $archivoCandado;

    public function __construct()
    {
        // Directorio temporal: escribible por el usuario del servidor web y, si se
        // borra, el único efecto es que el demo se reinicia en la siguiente visita.
        $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR);
        $this->archivoEstado = $dir . '/sonia_demo_state.json';
        $this->archivoCandado = $dir . '/sonia_demo.lock';
    }

    /**
     * Garantiza que la BD demo exista y esté vigente; la recrea si caducó.
     *
     * @return bool true si la BD demo está lista para usarse
     */
    public function asegurarBaseDemo(string $host, string $user, string $pass): bool
    {
        if (!$this->requiereReinicio()) {
            return true;
        }

        $fp = @fopen($this->archivoCandado, 'c');
        if ($fp === false) {
            error_log('DemoManager: no se pudo abrir el candado ' . $this->archivoCandado);
            return false;
        }

        try {
            flock($fp, LOCK_EX);
            // Otra petición pudo haber reiniciado mientras esperábamos el candado
            if (!$this->requiereReinicio()) {
                return true;
            }
            $ok = $this->recrearBaseDemo($host, $user, $pass);
            if ($ok) {
                $this->guardarMarcaReinicio(time());
            }
            return $ok;
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    /**
     * Datos del usuario con el que se abre la sesión demo.
     *
     * @return array{id: int, nombre: string, usuario: string, rol: string}
     */
    public function usuarioDemo(): array
    {
        return [
            'id' => 1,
            'nombre' => 'Usuario demo',
            'usuario' => 'demo@sonia',
            'rol' => 'admin',
        ];
    }

    private function requiereReinicio(): bool
    {
        $ultimo = $this->leerMarcaReinicio();
        return $ultimo <= 0 || (time() - $ultimo) >= SONIA_DEMO_REINICIO_SEG;
    }

    private function leerMarcaReinicio(): int
    {
        if (!is_file($this->archivoEstado)) {
            return 0;
        }
        $data = json_decode((string) @file_get_contents($this->archivoEstado), true);
        return is_array($data) ? (int) ($data['ultimo_reinicio'] ?? 0) : 0;
    }

    private function guardarMarcaReinicio(int $ts): void
    {
        @file_put_contents(
            $this->archivoEstado,
            json_encode(['ultimo_reinicio' => $ts], JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }

    /**
     * Elimina y vuelve a crear la BD demo con el esquema y los datos de ejemplo.
     */
    private function recrearBaseDemo(string $host, string $user, string $pass): bool
    {
        $sentencias = $this->obtenerSentenciasDemo();
        if ($sentencias === []) {
            return false;
        }

        $conn = @new mysqli($host, $user, $pass);
        if ($conn->connect_error) {
            error_log('DemoManager conexión MySQL fallida: ' . $conn->connect_error);
            return false;
        }
        $conn->set_charset('utf8mb4');

        $db = SONIA_DEMO_DB;
        $ok = $conn->query("DROP DATABASE IF EXISTS `{$db}`")
            && $conn->query("CREATE DATABASE `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")
            && $conn->select_db($db);

        if (!$ok) {
            error_log('DemoManager error creando BD demo: ' . $conn->error);
            $conn->close();
            return false;
        }

        foreach ($sentencias as $sql) {
            if (!$conn->query($sql)) {
                error_log('DemoManager error ejecutando SQL demo: ' . $conn->error);
                $conn->close();
                return false;
            }
        }

        // Ajustes para que el demo no muestre datos reales
        $usr = $this->usuarioDemo();
        $stmt = $conn->prepare('UPDATE usuarios SET nombre = ?, usuario = ? WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('ssi', $usr['nombre'], $usr['usuario'], $usr['id']);
            $stmt->execute();
            $stmt->close();
        }
        $conn->query(
            "UPDATE empresa SET nombre = 'Empresa Demo S.A. de C.V.', correo = 'demo@ejemplo.com', "
            . "ruta_logotipo = 'assets/img/logo.png'"
        );

        $conn->close();
        return true;
    }

    /**
     * Lee `database.sql` y devuelve las sentencias CREATE TABLE e INSERT
     * (omite CREATE DATABASE y USE).
     *
     * @return array<int, string>
     */
    private function obtenerSentenciasDemo(): array
    {
        $sqlFile = __DIR__ . '/database.sql';
        if (!is_file($sqlFile) || !is_readable($sqlFile)) {
            error_log('DemoManager: no se pudo leer Includes/database.sql');
            return [];
        }

        $contenido = (string) file_get_contents($sqlFile);
        $sinComentarios = preg_replace('/^\s*--[^\r\n]*/m', '', $contenido) ?? $contenido;

        $sentencias = [];
        foreach (explode(";\n", str_replace("\r\n", "\n", $sinComentarios)) as $bloque) {
            $sql = trim($bloque);
            $sql = rtrim($sql, ';');
            if ($sql !== '' && preg_match('/^(CREATE\s+TABLE|INSERT\s+INTO)\b/i', $sql)) {
                $sentencias[] = $sql;
            }
        }
        return $sentencias;
    }
}
