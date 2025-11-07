<?php
/**
 * AJAX - Crear Inscripción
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
    
    $required = ['id_estudiante', 'id_periodo', 'estado'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("El campo " . ucfirst($field) . " es requerido");
        }
    }
    
    $id_estudiante = (int)$_POST['id_estudiante'];
    $id_periodo = (int)$_POST['id_periodo'];
    $estado = $_POST['estado'];
    $notas = trim($_POST['notas'] ?? '');
    
    // Verificar si el estudiante ya está inscrito en ese periodo
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM inscripciones 
                          WHERE id_estudiante = :id_estudiante AND id_periodo = :id_periodo");
    $stmt->bindParam(':id_estudiante', $id_estudiante, PDO::PARAM_INT);
    $stmt->bindParam(':id_periodo', $id_periodo, PDO::PARAM_INT);
    $stmt->execute();
    $existe = $stmt->fetch();
    
    if ($existe['total'] > 0) {
        throw new Exception("El estudiante ya está inscrito en este periodo académico");
    }
    
    $sql = "INSERT INTO inscripciones (id_estudiante, id_periodo, fecha_inscripcion, estado, notas) 
            VALUES (:id_estudiante, :id_periodo, NOW(), :estado, :notas)";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':id_estudiante', $id_estudiante, PDO::PARAM_INT);
    $stmt->bindParam(':id_periodo', $id_periodo, PDO::PARAM_INT);
    $stmt->bindParam(':estado', $estado);
    $stmt->bindParam(':notas', $notas);
    
    if ($stmt->execute()) {
        $id_inscripcion = $db->lastInsertId();
        
        $sql = "SELECT 
                    i.*,
                    CONCAT(e.nombres, ' ', e.apellidos) as estudiante,
                    n.nombre_nivel,
                    p.nombre_periodo
                FROM inscripciones i
                INNER JOIN estudiantes e ON i.id_estudiante = e.id_estudiante
                INNER JOIN niveles n ON e.id_nivel = n.id_nivel
                INNER JOIN periodos p ON i.id_periodo = p.id_periodo
                WHERE i.id_inscripcion = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id_inscripcion, PDO::PARAM_INT);
        $stmt->execute();
        $inscripcion = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'message' => 'Inscripción registrada exitosamente',
            'inscripcion' => $inscripcion
        ]);
    } else {
        throw new Exception("Error al insertar la inscripción");
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
