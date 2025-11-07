<?php
/**
 * Clase Auth
 * Maneja la autenticación de usuarios
 * Sistema de Inscripción y Evaluación
 */

require_once __DIR__ . '/../config/database.php';

class Auth {
    private $db;

    /**
     * Constructor
     */
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Autenticar usuario con username y password
     * @param string $username Nombre de usuario
     * @param string $password Contraseña
     * @return array|false Datos del usuario o false si falla
     */
    public function login($username, $password) {
        try {
            // Preparar consulta para obtener usuario
            $sql = "SELECT * FROM usuarios WHERE username = :username AND estado = 'Activo' LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();
            
            // Verificar si existe el usuario
            if ($stmt->rowCount() === 0) {
                return false;
            }
            
            $user = $stmt->fetch();
            
            // Verificar contraseña
            if (password_verify($password, $user['password'])) {
                // Actualizar último acceso
                $this->updateLastAccess($user['id_usuario']);
                
                // Retornar datos del usuario (sin password)
                unset($user['password']);
                return $user;
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Error en login: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Actualizar fecha de último acceso del usuario
     * @param int $userId ID del usuario
     */
    private function updateLastAccess($userId) {
        try {
            $sql = "UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
            $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error actualizando último acceso: " . $e->getMessage());
        }
    }

    /**
     * Crear hash de contraseña
     * @param string $password Contraseña en texto plano
     * @return string Hash de la contraseña
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    /**
     * Validar fortaleza de contraseña
     * @param string $password Contraseña a validar
     * @return bool True si es válida, False en caso contrario
     */
    public static function validatePassword($password) {
        // Mínimo 6 caracteres
        if (strlen($password) < 6) {
            return false;
        }
        return true;
    }

    /**
     * Sanitizar input de usuario
     * @param string $data Datos a sanitizar
     * @return string Datos sanitizados
     */
    public static function sanitizeInput($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
}

