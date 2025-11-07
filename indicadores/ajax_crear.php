<?php
/**
 * AJAX - Crear Indicador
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
    
    $required = ['descripcion', 'categoria', 'id_nivel'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("El campo " . ucfirst($field) . " es requerido");
        }
    }
    
    $descripcion = trim($_POST['descripcion']);
    $categoria = trim($_POST['categoria']);
    $id_nivel = (int)$_POST['id_nivel'];
    
    $sql = "INSERT INTO indicadores (descripcion, categoria, id_nivel) 
            VALUES (:descripcion, :categoria, :id_nivel)";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':descripcion', $descripcion);
    $stmt->bindParam(':categoria', $categoria);
    $stmt->bindParam(':id_nivel', $id_nivel, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        $id_indicador = $db->lastInsertId();
        
        $sql = "SELECT i.*, n.nombre_nivel 
                FROM indicadores i
                INNER JOIN niveles n ON i.id_nivel = n.id_nivel
                WHERE i.id_indicador = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id_indicador, PDO::PARAM_INT);
        $stmt->execute();
        $indicador = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'message' => 'Indicador registrado exitosamente',
            'indicador' => $indicador
        ]);
    } else {
        throw new Exception("Error al insertar el indicador");
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

