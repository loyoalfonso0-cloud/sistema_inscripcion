<?php
/**
 * AJAX - Crear Docente
 * Sistema de Inscripción y Evaluación
 */

header('Content-Type: application/json');

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    $required = ['nombres', 'apellidos', 'telefono', 'email', 'id_nivel'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("El campo " . ucfirst($field) . " es requerido");
        }
    }
    
    $nombres = trim($_POST['nombres']);
    $apellidos = trim($_POST['apellidos']);
    $telefono = trim($_POST['telefono']);
    $email = trim($_POST['email']);
    $id_nivel = (int)$_POST['id_nivel'];
    
    $sql = "INSERT INTO docentes (nombres, apellidos, telefono, email, id_nivel) 
            VALUES (:nombres, :apellidos, :telefono, :email, :id_nivel)";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':nombres', $nombres);
    $stmt->bindParam(':apellidos', $apellidos);
    $stmt->bindParam(':telefono', $telefono);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':id_nivel', $id_nivel, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        $id_docente = $db->lastInsertId();
        
        $sql = "SELECT d.*, n.nombre_nivel 
                FROM docentes d
                INNER JOIN niveles n ON d.id_nivel = n.id_nivel
                WHERE d.id_docente = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id_docente, PDO::PARAM_INT);
        $stmt->execute();
        $docente = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'message' => 'Docente registrado exitosamente',
            'docente' => $docente
        ]);
    } else {
        throw new Exception("Error al insertar el docente");
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

