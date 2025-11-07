<?php
/**
 * Configuración general del sistema
 * Sistema de Inscripción y Evaluación
 */

// URL base del sistema (modificar si se cambia la ubicación)
define('BASE_URL', '/sistema_inscripcion');

// Rutas absolutas para recursos
define('ASSETS_URL', BASE_URL . '/assets');
define('CSS_URL', ASSETS_URL . '/css');
define('JS_URL', ASSETS_URL . '/js');

// Función helper para generar URLs
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

// Función helper para assets
function asset($path = '') {
    return ASSETS_URL . '/' . ltrim($path, '/');
}

