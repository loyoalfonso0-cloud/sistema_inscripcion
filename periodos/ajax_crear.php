<?php
/**
 * AJAX - Crear Periodo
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
    
    $required = ['nombre_periodo', 'fecha_inicio', 'fecha_fin', 'estado'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("El campo " . ucfirst($field) . " es requerido");
        }
    }
    
    $nombre_periodo = trim($_POST['nombre_periodo']);
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    $estado = $_POST['estado'];
    
    // Validar que la fecha fin sea posterior a la fecha inicio
    if (strtotime($fecha_fin) < strtotime($fecha_inicio)) {
        throw new Exception("La fecha de fin debe ser posterior a la fecha de inicio");
    }
    
    $sql = "INSERT INTO periodos (nombre_periodo, fecha_inicio, fecha_fin, estado) 
            VALUES (:nombre_periodo, :fecha_inicio, :fecha_fin, :estado)";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':nombre_periodo', $nombre_periodo);
    $stmt->bindParam(':fecha_inicio', $fecha_inicio);
    $stmt->bindParam(':fecha_fin', $fecha_fin);
    $stmt->bindParam(':estado', $estado);
    
    if ($stmt->execute()) {
        $id_periodo = $db->lastInsertId();
        
        $sql = "SELECT * FROM periodos WHERE id_periodo = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id_periodo, PDO::PARAM_INT);
        $stmt->execute();
        $periodo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'message' => 'Periodo académico registrado exitosamente',
            'periodo' => $periodo
        ]);
    } else {
        throw new Exception("Error al insertar el periodo");
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
