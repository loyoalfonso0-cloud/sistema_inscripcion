<?php
/**
 * Configuración y manejo de sesiones
 * Sistema de Inscripción y Evaluación
 */

// Configuración de seguridad de sesiones
ini_set('session.cookie_httponly', 1);      // Prevenir acceso a cookies via JavaScript
ini_set('session.use_only_cookies', 1);     // Solo usar cookies para sesiones
ini_set('session.cookie_secure', 0);        // Cambiar a 1 si se usa HTTPS
ini_set('session.cookie_samesite', 'Strict'); // Protección CSRF

// Configuración de tiempo de vida de sesión (30 minutos)
ini_set('session.gc_maxlifetime', 1800);
ini_set('session.cookie_lifetime', 1800);

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Clase Session
 * Maneja todas las operaciones relacionadas con sesiones de usuario
 */
class Session {
    
    /**
     * Iniciar sesión de usuario
     * @param array $userData Datos del usuario autenticado
     */
    public static function login($userData) {
        // Regenerar ID de sesión para prevenir session fixation
        session_regenerate_id(true);
        
        // Almacenar datos del usuario en la sesión
        $_SESSION['user_id'] = $userData['id_usuario'];
        $_SESSION['username'] = $userData['username'];
        $_SESSION['nombres'] = $userData['nombres'];
        $_SESSION['apellidos'] = $userData['apellidos'];
        $_SESSION['rol'] = $userData['rol'];
        $_SESSION['email'] = $userData['email'];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
    }

    /**
     * Cerrar sesión del usuario
     */
    public static function logout() {
        // Limpiar todas las variables de sesión
        $_SESSION = array();
        
        // Destruir la cookie de sesión
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        // Destruir la sesión
        session_destroy();
    }

    /**
     * Verificar si el usuario está autenticado
     * @return bool True si está autenticado, False en caso contrario
     */
    public static function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /**
     * Obtener ID del usuario autenticado
     * @return int|null ID del usuario o null si no está autenticado
     */
    public static function getUserId() {
        return self::isLoggedIn() ? $_SESSION['user_id'] : null;
    }

    /**
     * Obtener rol del usuario autenticado
     * @return string|null Rol del usuario o null si no está autenticado
     */
    public static function getUserRole() {
        return self::isLoggedIn() ? $_SESSION['rol'] : null;
    }

    /**
     * Obtener nombre completo del usuario
     * @return string Nombre completo del usuario
     */
    public static function getUserFullName() {
        if (self::isLoggedIn()) {
            return $_SESSION['nombres'] . ' ' . $_SESSION['apellidos'];
        }
        return '';
    }

    /**
     * Verificar timeout de sesión (30 minutos de inactividad)
     * @return bool True si la sesión expiró, False en caso contrario
     */
    public static function checkTimeout() {
        if (self::isLoggedIn()) {
            $timeout = 1800; // 30 minutos
            if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
                self::logout();
                return true;
            }
            $_SESSION['last_activity'] = time();
        }
        return false;
    }

    /**
     * Verificar si el usuario tiene un rol específico
     * @param string|array $roles Rol(es) a verificar
     * @return bool True si el usuario tiene el rol, False en caso contrario
     */
    public static function hasRole($roles) {
        if (!self::isLoggedIn()) {
            return false;
        }
        
        $userRole = self::getUserRole();
        
        if (is_array($roles)) {
            return in_array($userRole, $roles);
        }
        
        return $userRole === $roles;
    }

    /**
     * Requerir autenticación, redirige al login si no está autenticado
     */
    public static function requireLogin() {
        if (!self::isLoggedIn() || self::checkTimeout()) {
            header('Location: /sistema_inscripcion/login.php');
            exit();
        }
    }

    /**
     * Requerir rol específico
     * @param string|array $roles Rol(es) requerido(s)
     */
    public static function requireRole($roles) {
        self::requireLogin();
        
        if (!self::hasRole($roles)) {
            header('Location: /sistema_inscripcion/dashboard.php?error=permission_denied');
            exit();
        }
    }
}

