<?php
/**
 * Crear Nueva Inscripción
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Crear Inscripción';
$db = Database::getInstance()->getConnection();

// Obtener estudiantes
try {
    $sql = "SELECT id_estudiante, CONCAT(nombres, ' ', apellidos) as nombre_completo, 
            n.nombre_nivel 
            FROM estudiantes e
            INNER JOIN niveles n ON e.id_nivel = n.id_nivel
            ORDER BY apellidos, nombres";
    $stmt = $db->query($sql);
    $estudiantes = $stmt->fetchAll();
} catch (PDOException $e) {
    $estudiantes = [];
}

// Obtener periodos activos
try {
    $stmt = $db->query("SELECT id_periodo, nombre_periodo, fecha_inicio, fecha_fin 
                        FROM periodos WHERE estado = 'Activo' ORDER BY fecha_inicio DESC");
    $periodos = $stmt->fetchAll();
} catch (PDOException $e) {
    $periodos = [];
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id_estudiante = (int)$_POST['id_estudiante'];
        $id_periodo = (int)$_POST['id_periodo'];
        $fecha_inscripcion = $_POST['fecha_inscripcion'];
        $estado = $_POST['estado'];
        
        if (empty($id_estudiante) || empty($id_periodo) || empty($fecha_inscripcion)) {
            throw new Exception("Todos los campos obligatorios deben ser completados.");
        }
        
        // Verificar si ya existe inscripción para este estudiante en este periodo
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM inscripciones 
                             WHERE id_estudiante = :id_estudiante AND id_periodo = :id_periodo");
        $stmt->bindParam(':id_estudiante', $id_estudiante, PDO::PARAM_INT);
        $stmt->bindParam(':id_periodo', $id_periodo, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        
        if ($result['total'] > 0) {
            throw new Exception("Este estudiante ya está inscrito en el periodo seleccionado.");
        }
        
        $sql = "INSERT INTO inscripciones (id_estudiante, id_periodo, fecha_inscripcion, estado) 
                VALUES (:id_estudiante, :id_periodo, :fecha_inscripcion, :estado)";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id_estudiante', $id_estudiante, PDO::PARAM_INT);
        $stmt->bindParam(':id_periodo', $id_periodo, PDO::PARAM_INT);
        $stmt->bindParam(':fecha_inscripcion', $fecha_inscripcion);
        $stmt->bindParam(':estado', $estado);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Inscripción creada exitosamente.';
            $_SESSION['message_type'] = 'success';
            header('Location: index.php');
            exit();
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="content-area">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="index.php">Inscripciones</a></li>
            <li class="breadcrumb-item active">Crear</li>
        </ol>
    </nav>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-plus-circle"></i> Nueva Inscripción</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="crear.php" class="needs-validation" novalidate>
                <div class="form-row">
                    <div class="col-md-6 mb-3">
                        <label for="id_estudiante" class="form-label">
                            Estudiante <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="id_estudiante" name="id_estudiante" required>
                            <option value="">Seleccione un estudiante...</option>
                            <?php foreach ($estudiantes as $estudiante): ?>
                                <option value="<?php echo $estudiante['id_estudiante']; ?>"
                                        <?php echo (isset($_POST['id_estudiante']) && $_POST['id_estudiante'] == $estudiante['id_estudiante']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($estudiante['nombre_completo']); ?> 
                                    - <?php echo htmlspecialchars($estudiante['nombre_nivel']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="id_periodo" class="form-label">
                            Periodo Académico <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="id_periodo" name="id_periodo" required>
                            <option value="">Seleccione un periodo...</option>
                            <?php foreach ($periodos as $periodo): ?>
                                <option value="<?php echo $periodo['id_periodo']; ?>"
                                        <?php echo (isset($_POST['id_periodo']) && $_POST['id_periodo'] == $periodo['id_periodo']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($periodo['nombre_periodo']); ?>
                                    (<?php echo date('d/m/Y', strtotime($periodo['fecha_inicio'])); ?> - 
                                     <?php echo date('d/m/Y', strtotime($periodo['fecha_fin'])); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="col-md-6 mb-3">
                        <label for="fecha_inscripcion" class="form-label">
                            Fecha de Inscripción <span class="text-danger">*</span>
                        </label>
                        <input type="date" 
                               class="form-control" 
                               id="fecha_inscripcion" 
                               name="fecha_inscripcion" 
                               required
                               value="<?php echo isset($_POST['fecha_inscripcion']) ? htmlspecialchars($_POST['fecha_inscripcion']) : date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="estado" class="form-label">
                            Estado <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="estado" name="estado" required>
                            <option value="Activo" selected>Activo</option>
                            <option value="Retirado">Retirado</option>
                            <option value="Finalizado">Finalizado</option>
                        </select>
                    </div>
                </div>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Nota:</strong> La inscripción registra al estudiante en un periodo académico específico para poder realizar evaluaciones.
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Inscripción
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

