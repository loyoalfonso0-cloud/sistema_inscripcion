<?php
/**
 * AJAX - Crear Evaluación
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
    
    $required = ['id_inscripcion', 'id_indicador', 'valoracion', 'fecha_evaluacion', 'observaciones'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("El campo " . ucfirst($field) . " es requerido");
        }
    }
    
    $id_inscripcion = (int)$_POST['id_inscripcion'];
    $id_indicador = (int)$_POST['id_indicador'];
    $valoracion = $_POST['valoracion'];
    $fecha_evaluacion = $_POST['fecha_evaluacion'];
    $observaciones = trim($_POST['observaciones']);
    
    $sql = "INSERT INTO evaluaciones (id_inscripcion, id_indicador, valoracion, fecha_evaluacion, observaciones) 
            VALUES (:id_inscripcion, :id_indicador, :valoracion, :fecha_evaluacion, :observaciones)";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':id_inscripcion', $id_inscripcion, PDO::PARAM_INT);
    $stmt->bindParam(':id_indicador', $id_indicador, PDO::PARAM_INT);
    $stmt->bindParam(':valoracion', $valoracion);
    $stmt->bindParam(':fecha_evaluacion', $fecha_evaluacion);
    $stmt->bindParam(':observaciones', $observaciones);
    
    if ($stmt->execute()) {
        $id_evaluacion = $db->lastInsertId();
        
        $sql = "SELECT 
                    ev.*,
                    CONCAT(e.nombres, ' ', e.apellidos) as estudiante,
                    n.nombre_nivel,
                    p.nombre_periodo,
                    ind.descripcion as indicador_descripcion,
                    ind.categoria
                FROM evaluaciones ev
                INNER JOIN inscripciones i ON ev.id_inscripcion = i.id_inscripcion
                INNER JOIN estudiantes e ON i.id_estudiante = e.id_estudiante
                INNER JOIN niveles n ON e.id_nivel = n.id_nivel
                INNER JOIN periodos p ON i.id_periodo = p.id_periodo
                INNER JOIN indicadores ind ON ev.id_indicador = ind.id_indicador
                WHERE ev.id_evaluacion = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id_evaluacion, PDO::PARAM_INT);
        $stmt->execute();
        $evaluacion = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'message' => 'Evaluación registrada exitosamente',
            'evaluacion' => $evaluacion
        ]);
    } else {
        throw new Exception("Error al insertar la evaluación");
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
