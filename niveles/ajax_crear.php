<?php
/**
 * AJAX - Crear Nivel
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
    
    $required = ['nombre_nivel', 'descripcion'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("El campo " . ucfirst($field) . " es requerido");
        }
    }
    
    $nombre_nivel = trim($_POST['nombre_nivel']);
    $descripcion = trim($_POST['descripcion']);
    
    // Verificar si ya existe un nivel con el mismo nombre
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM niveles WHERE nombre_nivel = :nombre");
    $stmt->bindParam(':nombre', $nombre_nivel);
    $stmt->execute();
    $existe = $stmt->fetch();
    
    if ($existe['total'] > 0) {
        throw new Exception("Ya existe un nivel con el nombre: " . $nombre_nivel);
    }
    
    $sql = "INSERT INTO niveles (nombre_nivel, descripcion) 
            VALUES (:nombre_nivel, :descripcion)";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':nombre_nivel', $nombre_nivel);
    $stmt->bindParam(':descripcion', $descripcion);
    
    if ($stmt->execute()) {
        $id_nivel = $db->lastInsertId();
        
        $sql = "SELECT * FROM niveles WHERE id_nivel = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id_nivel, PDO::PARAM_INT);
        $stmt->execute();
        $nivel = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'message' => 'Nivel registrado exitosamente',
            'nivel' => $nivel
        ]);
    } else {
        throw new Exception("Error al insertar el nivel");
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
