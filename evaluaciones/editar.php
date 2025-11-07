<?php
/**
 * Editar Evaluación
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Editar Evaluación';
$db = Database::getInstance()->getConnection();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = 'ID de evaluación no válido.';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Obtener datos de la evaluación
try {
    $stmt = $db->prepare("SELECT * FROM evaluaciones WHERE id_evaluacion = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $evaluacion = $stmt->fetch();
    
    if (!$evaluacion) {
        throw new Exception("Evaluación no encontrada.");
    }
} catch (Exception $e) {
    $_SESSION['message'] = $e->getMessage();
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

// Obtener inscripciones
try {
    $sql = "SELECT 
                i.id_inscripcion,
                CONCAT(e.nombres, ' ', e.apellidos, ' - ', n.nombre_nivel, ' (', p.nombre_periodo, ')') as info_completa
            FROM inscripciones i
            INNER JOIN estudiantes e ON i.id_estudiante = e.id_estudiante
            INNER JOIN niveles n ON e.id_nivel = n.id_nivel
            INNER JOIN periodos p ON i.id_periodo = p.id_periodo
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
                CONCAT(i.descripcion, ' (', n.nombre_nivel, ' - ', i.categoria, ')') as info_completa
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
        
        $sql = "UPDATE evaluaciones SET id_inscripcion = :id_inscripcion, id_indicador = :id_indicador, 
                valoracion = :valoracion, observaciones = :observaciones, fecha_evaluacion = :fecha_evaluacion 
                WHERE id_evaluacion = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id_inscripcion', $id_inscripcion, PDO::PARAM_INT);
        $stmt->bindParam(':id_indicador', $id_indicador, PDO::PARAM_INT);
        $stmt->bindParam(':valoracion', $valoracion);
        $stmt->bindParam(':observaciones', $observaciones);
        $stmt->bindParam(':fecha_evaluacion', $fecha_evaluacion);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Evaluación actualizada exitosamente.';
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
            <li class="breadcrumb-item active">Editar</li>
        </ol>
    </nav>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-edit"></i> Editar Evaluación</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="editar.php?id=<?php echo $id; ?>" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="id_inscripcion" class="form-label">
                        Estudiante (Inscripción) <span class="text-danger">*</span>
                    </label>
                    <select class="form-control" id="id_inscripcion" name="id_inscripcion" required>
                        <option value="">Seleccione un estudiante...</option>
                        <?php foreach ($inscripciones as $inscripcion): ?>
                            <option value="<?php echo $inscripcion['id_inscripcion']; ?>"
                                    <?php echo ($evaluacion['id_inscripcion'] == $inscripcion['id_inscripcion']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($inscripcion['info_completa']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label for="id_indicador" class="form-label">
                        Indicador de Desarrollo <span class="text-danger">*</span>
                    </label>
                    <select class="form-control" id="id_indicador" name="id_indicador" required>
                        <option value="">Seleccione un indicador...</option>
                        <?php foreach ($indicadores as $indicador): ?>
                            <option value="<?php echo $indicador['id_indicador']; ?>"
                                    <?php echo ($evaluacion['id_indicador'] == $indicador['id_indicador']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($indicador['info_completa']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="col-md-6 mb-3">
                        <label for="valoracion" class="form-label">
                            Valoración <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="valoracion" name="valoracion" required>
                            <option value="">Seleccione valoración...</option>
                            <option value="Logrado" <?php echo ($evaluacion['valoracion'] === 'Logrado') ? 'selected' : ''; ?>>
                                ✓ Logrado
                            </option>
                            <option value="En proceso" <?php echo ($evaluacion['valoracion'] === 'En proceso') ? 'selected' : ''; ?>>
                                ⏳ En proceso
                            </option>
                            <option value="No logrado" <?php echo ($evaluacion['valoracion'] === 'No logrado') ? 'selected' : ''; ?>>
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
                               value="<?php echo htmlspecialchars($evaluacion['fecha_evaluacion']); ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="observaciones" class="form-label">Observaciones</label>
                    <textarea class="form-control" 
                              id="observaciones" 
                              name="observaciones" 
                              rows="4"><?php echo htmlspecialchars($evaluacion['observaciones']); ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Actualizar Evaluación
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

