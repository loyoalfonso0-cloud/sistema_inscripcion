<?php
/**
 * Editar Inscripción
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Editar Inscripción';
$db = Database::getInstance()->getConnection();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = 'ID de inscripción no válido.';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Obtener datos de la inscripción
try {
    $stmt = $db->prepare("SELECT * FROM inscripciones WHERE id_inscripcion = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $inscripcion = $stmt->fetch();
    
    if (!$inscripcion) {
        throw new Exception("Inscripción no encontrada.");
    }
} catch (Exception $e) {
    $_SESSION['message'] = $e->getMessage();
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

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

// Obtener periodos
try {
    $stmt = $db->query("SELECT id_periodo, nombre_periodo, fecha_inicio, fecha_fin 
                        FROM periodos ORDER BY fecha_inicio DESC");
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
        
        $sql = "UPDATE inscripciones SET id_estudiante = :id_estudiante, id_periodo = :id_periodo, 
                fecha_inscripcion = :fecha_inscripcion, estado = :estado 
                WHERE id_inscripcion = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id_estudiante', $id_estudiante, PDO::PARAM_INT);
        $stmt->bindParam(':id_periodo', $id_periodo, PDO::PARAM_INT);
        $stmt->bindParam(':fecha_inscripcion', $fecha_inscripcion);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Inscripción actualizada exitosamente.';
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
            <h5><i class="fas fa-edit"></i> Editar Inscripción</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="editar.php?id=<?php echo $id; ?>" class="needs-validation" novalidate>
                <div class="form-row">
                    <div class="col-md-6 mb-3">
                        <label for="id_estudiante" class="form-label">
                            Estudiante <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="id_estudiante" name="id_estudiante" required>
                            <option value="">Seleccione un estudiante...</option>
                            <?php foreach ($estudiantes as $estudiante): ?>
                                <option value="<?php echo $estudiante['id_estudiante']; ?>"
                                        <?php echo ($inscripcion['id_estudiante'] == $estudiante['id_estudiante']) ? 'selected' : ''; ?>>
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
                                        <?php echo ($inscripcion['id_periodo'] == $periodo['id_periodo']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($periodo['nombre_periodo']); ?>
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
                               value="<?php echo htmlspecialchars($inscripcion['fecha_inscripcion']); ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="estado" class="form-label">
                            Estado <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="estado" name="estado" required>
                            <option value="Activo" <?php echo ($inscripcion['estado'] === 'Activo') ? 'selected' : ''; ?>>Activo</option>
                            <option value="Retirado" <?php echo ($inscripcion['estado'] === 'Retirado') ? 'selected' : ''; ?>>Retirado</option>
                            <option value="Finalizado" <?php echo ($inscripcion['estado'] === 'Finalizado') ? 'selected' : ''; ?>>Finalizado</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Actualizar Inscripción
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

