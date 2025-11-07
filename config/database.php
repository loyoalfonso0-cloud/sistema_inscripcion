<?php
/**
 * Configuración de conexión a la base de datos
 * Sistema de Inscripción y Evaluación
 * Escuela José María Velázquez Irazu
 */

// Configuración del servidor de base de datos
define('DB_HOST', 'localhost');        // Host del servidor MySQL
define('DB_NAME', 'sistema_evaluacion'); // Nombre de la base de datos
define('DB_USER', 'root');              // Usuario de la base de datos
define('DB_PASS', '');                  // Contraseña de la base de datos
define('DB_CHARSET', 'utf8mb4');        // Codificación de caracteres

/**
 * Clase Database
 * Maneja la conexión PDO a la base de datos con singleton pattern
 */
class Database {
    private static $instance = null;
    private $connection;

    /**
     * Constructor privado para implementar patrón Singleton
     */
    private function __construct() {
        try {
            // Configurar DSN (Data Source Name)
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            // Opciones de PDO para manejo de errores y modo de fetch
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Lanzar excepciones en errores
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Modo de fetch asociativo por defecto
                PDO::ATTR_EMULATE_PREPARES   => false,                   // Desactivar emulación de prepared statements
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"      // Establecer charset
            ];
            
            // Crear nueva conexión PDO
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            
        } catch (PDOException $e) {
            // Manejo de errores de conexión
            die("Error de conexión a la base de datos: " . $e->getMessage());
        }
    }

    /**
     * Obtener instancia única de Database (Singleton)
     * @return Database Instancia única de la clase
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Obtener conexión PDO
     * @return PDO Objeto de conexión PDO
     */
    public function getConnection() {
        return $this->connection;
    }

    /**
     * Prevenir clonación del objeto
     */
    private function __clone() {}

    /**
     * Prevenir deserialización del objeto
     */
    public function __wakeup() {
        throw new Exception("No se puede deserializar un singleton.");
    }
}

