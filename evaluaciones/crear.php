<?php
/**
 * Crear Nueva Evaluación
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Crear Evaluación';
$db = Database::getInstance()->getConnection();

// Obtener inscripciones activas
try {
    $sql = "SELECT 
                i.id_inscripcion,
                CONCAT(e.nombres, ' ', e.apellidos, ' - ', n.nombre_nivel, ' (', p.nombre_periodo, ')') as info_completa,
                e.id_nivel
            FROM inscripciones i
            INNER JOIN estudiantes e ON i.id_estudiante = e.id_estudiante
            INNER JOIN niveles n ON e.id_nivel = n.id_nivel
            INNER JOIN periodos p ON i.id_periodo = p.id_periodo
            WHERE i.estado = 'Activo'
            ORDER BY e.apellidos, e.nombres";
    $stmt = $db->query($sql);
    $inscripciones = $stmt->fetchAll();
} catch (PDOException $e) {
    $inscripciones = [];
}

// Obtener indicadores
try {
    $sql = "SELECT 
                i.id_indicador,
                CONCAT(i.descripcion, ' (', n.nombre_nivel, ' - ', i.categoria, ')') as info_completa,
                i.id_nivel
            FROM indicadores i
            INNER JOIN niveles n ON i.id_nivel = n.id_nivel
            ORDER BY n.nombre_nivel, i.categoria, i.descripcion";
    $stmt = $db->query($sql);
    $indicadores = $stmt->fetchAll();
} catch (PDOException $e) {
    $indicadores = [];
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id_inscripcion = (int)$_POST['id_inscripcion'];
        $id_indicador = (int)$_POST['id_indicador'];
        $valoracion = $_POST['valoracion'];
        $observaciones = trim($_POST['observaciones']);
        $fecha_evaluacion = $_POST['fecha_evaluacion'];
        
        if (empty($id_inscripcion) || empty($id_indicador) || empty($valoracion) || empty($fecha_evaluacion)) {
            throw new Exception("Todos los campos obligatorios deben ser completados.");
        }
        
        $sql = "INSERT INTO evaluaciones (id_inscripcion, id_indicador, valoracion, observaciones, fecha_evaluacion) 
                VALUES (:id_inscripcion, :id_indicador, :valoracion, :observaciones, :fecha_evaluacion)";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id_inscripcion', $id_inscripcion, PDO::PARAM_INT);
        $stmt->bindParam(':id_indicador', $id_indicador, PDO::PARAM_INT);
        $stmt->bindParam(':valoracion', $valoracion);
        $stmt->bindParam(':observaciones', $observaciones);
        $stmt->bindParam(':fecha_evaluacion', $fecha_evaluacion);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Evaluación registrada exitosamente.';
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
            <li class="breadcrumb-item"><a href="index.php">Evaluaciones</a></li>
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
            <h5><i class="fas fa-chart-line"></i> Nueva Evaluación</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="crear.php" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="id_inscripcion" class="form-label">
                        Estudiante (Inscripción) <span class="text-danger">*</span>
                    </label>
                    <select class="form-control" id="id_inscripcion" name="id_inscripcion" required>
                        <option value="">Seleccione un estudiante...</option>
                        <?php foreach ($inscripciones as $inscripcion): ?>
                            <option value="<?php echo $inscripcion['id_inscripcion']; ?>"
                                    data-nivel="<?php echo $inscripcion['id_nivel']; ?>"
                                    <?php echo (isset($_POST['id_inscripcion']) && $_POST['id_inscripcion'] == $inscripcion['id_inscripcion']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($inscripcion['info_completa']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted">
                        Seleccione el estudiante que será evaluado
                    </small>
                </div>
                
                <div class="mb-3">
                    <label for="id_indicador" class="form-label">
                        Indicador de Desarrollo <span class="text-danger">*</span>
                    </label>
                    <select class="form-control" id="id_indicador" name="id_indicador" required>
                        <option value="">Seleccione un indicador...</option>
                        <?php foreach ($indicadores as $indicador): ?>
                            <option value="<?php echo $indicador['id_indicador']; ?>"
                                    data-nivel="<?php echo $indicador['id_nivel']; ?>"
                                    <?php echo (isset($_POST['id_indicador']) && $_POST['id_indicador'] == $indicador['id_indicador']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($indicador['info_completa']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted">
                        Seleccione el indicador que se está evaluando
                    </small>
                </div>
                
                <div class="form-row">
                    <div class="col-md-6 mb-3">
                        <label for="valoracion" class="form-label">
                            Valoración <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="valoracion" name="valoracion" required>
                            <option value="">Seleccione valoración...</option>
                            <option value="Logrado" <?php echo (isset($_POST['valoracion']) && $_POST['valoracion'] === 'Logrado') ? 'selected' : ''; ?>>
                                ✓ Logrado
                            </option>
                            <option value="En proceso" <?php echo (isset($_POST['valoracion']) && $_POST['valoracion'] === 'En proceso') ? 'selected' : ''; ?>>
                                ⏳ En proceso
                            </option>
                            <option value="No logrado" <?php echo (isset($_POST['valoracion']) && $_POST['valoracion'] === 'No logrado') ? 'selected' : ''; ?>>
                                ✗ No logrado
                            </option>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="fecha_evaluacion" class="form-label">
                            Fecha de Evaluación <span class="text-danger">*</span>
                        </label>
                        <input type="date" 
                               class="form-control" 
                               id="fecha_evaluacion" 
                               name="fecha_evaluacion" 
                               required
                               value="<?php echo isset($_POST['fecha_evaluacion']) ? htmlspecialchars($_POST['fecha_evaluacion']) : date('Y-m-d'); ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="observaciones" class="form-label">Observaciones</label>
                    <textarea class="form-control" 
                              id="observaciones" 
                              name="observaciones" 
                              rows="4"
                              placeholder="Ingrese observaciones adicionales sobre el desempeño del estudiante..."><?php echo isset($_POST['observaciones']) ? htmlspecialchars($_POST['observaciones']) : ''; ?></textarea>
                </div>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Criterios de valoración:</strong>
                    <ul class="mb-0 mt-2">
                        <li><strong>Logrado:</strong> El estudiante domina completamente la habilidad</li>
                        <li><strong>En proceso:</strong> El estudiante está desarrollando la habilidad</li>
                        <li><strong>No logrado:</strong> El estudiante aún no ha desarrollado la habilidad</li>
                    </ul>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Evaluación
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

