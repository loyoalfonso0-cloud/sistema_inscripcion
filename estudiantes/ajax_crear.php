<?php
/**
 * AJAX - Crear Estudiante
 * Sistema de Inscripción y Evaluación
 */

// Configurar respuesta JSON
header('Content-Type: application/json');

// Incluir configuración
require_once '../config/session.php';
require_once '../config/database.php';

// Verificar autenticación
Session::requireLogin();

// Verificar que sea petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

try {
    // Obtener conexión
    $db = Database::getInstance()->getConnection();
    
    // Validar datos requeridos
    $required = ['nombres', 'apellidos', 'fecha_nacimiento', 'genero', 'id_nivel', 'representante', 'telefono_representante'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("El campo " . ucfirst($field) . " es requerido");
        }
    }
    
    // Preparar datos
    $nombres = trim($_POST['nombres']);
    $apellidos = trim($_POST['apellidos']);
    $fecha_nacimiento = $_POST['fecha_nacimiento'];
    $genero = $_POST['genero'];
    $id_nivel = (int)$_POST['id_nivel'];
    $representante = trim($_POST['representante']);
    $telefono_representante = trim($_POST['telefono_representante']);
    $direccion = trim($_POST['direccion'] ?? '');
    
    // Insertar estudiante
    $sql = "INSERT INTO estudiantes 
            (nombres, apellidos, fecha_nacimiento, genero, id_nivel, representante, telefono_representante, direccion) 
            VALUES 
            (:nombres, :apellidos, :fecha_nacimiento, :genero, :id_nivel, :representante, :telefono_representante, :direccion)";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':nombres', $nombres);
    $stmt->bindParam(':apellidos', $apellidos);
    $stmt->bindParam(':fecha_nacimiento', $fecha_nacimiento);
    $stmt->bindParam(':genero', $genero);
    $stmt->bindParam(':id_nivel', $id_nivel, PDO::PARAM_INT);
    $stmt->bindParam(':representante', $representante);
    $stmt->bindParam(':telefono_representante', $telefono_representante);
    $stmt->bindParam(':direccion', $direccion);
    
    if ($stmt->execute()) {
        $id_estudiante = $db->lastInsertId();
        
        // Obtener el estudiante recién creado con su nivel
        $sql = "SELECT e.*, n.nombre_nivel 
                FROM estudiantes e
                INNER JOIN niveles n ON e.id_nivel = n.id_nivel
                WHERE e.id_estudiante = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id_estudiante, PDO::PARAM_INT);
        $stmt->execute();
        $estudiante = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'message' => 'Estudiante registrado exitosamente',
            'estudiante' => $estudiante
        ]);
    } else {
        throw new Exception("Error al insertar el estudiante");
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

