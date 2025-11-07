<?php
/**
 * Cerrar sesión
 * Sistema de Inscripción y Evaluación
 */

// Incluir configuración de sesión
require_once 'config/session.php';

// Cerrar sesión
Session::logout();

// Redirigir al login con mensaje de éxito
header('Location: login.php?logout=success');
exit();

