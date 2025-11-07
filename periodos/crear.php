<?php
/**
 * Crear Nuevo Periodo Académico
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Crear Periodo';
$db = Database::getInstance()->getConnection();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $nombre_periodo = trim($_POST['nombre_periodo']);
        $fecha_inicio = $_POST['fecha_inicio'];
        $fecha_fin = $_POST['fecha_fin'];
        $estado = $_POST['estado'];
        
        if (empty($nombre_periodo) || empty($fecha_inicio) || empty($fecha_fin)) {
            throw new Exception("Todos los campos son obligatorios.");
        }
        
        // Validar que la fecha de inicio sea menor a la fecha de fin
        if (strtotime($fecha_inicio) >= strtotime($fecha_fin)) {
            throw new Exception("La fecha de inicio debe ser anterior a la fecha de fin.");
        }
        
        $sql = "INSERT INTO periodos (nombre_periodo, fecha_inicio, fecha_fin, estado) 
                VALUES (:nombre_periodo, :fecha_inicio, :fecha_fin, :estado)";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':nombre_periodo', $nombre_periodo);
        $stmt->bindParam(':fecha_inicio', $fecha_inicio);
        $stmt->bindParam(':fecha_fin', $fecha_fin);
        $stmt->bindParam(':estado', $estado);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Periodo creado exitosamente.';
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
            <li class="breadcrumb-item"><a href="index.php">Periodos</a></li>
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
            <h5><i class="fas fa-calendar-plus"></i> Nuevo Periodo Académico</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="crear.php" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="nombre_periodo" class="form-label">
                        Nombre del Periodo <span class="text-danger">*</span>
                    </label>
                    <input type="text" 
                           class="form-control" 
                           id="nombre_periodo" 
                           name="nombre_periodo" 
                           placeholder="Ej: 2025 - Primer Trimestre" 
                           required
                           value="<?php echo isset($_POST['nombre_periodo']) ? htmlspecialchars($_POST['nombre_periodo']) : ''; ?>">
                </div>
                
                <div class="form-row">
                    <div class="col-md-4 mb-3">
                        <label for="fecha_inicio" class="form-label">
                            Fecha de Inicio <span class="text-danger">*</span>
                        </label>
                        <input type="date" 
                               class="form-control" 
                               id="fecha_inicio" 
                               name="fecha_inicio" 
                               required
                               value="<?php echo isset($_POST['fecha_inicio']) ? htmlspecialchars($_POST['fecha_inicio']) : ''; ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="fecha_fin" class="form-label">
                            Fecha de Fin <span class="text-danger">*</span>
                        </label>
                        <input type="date" 
                               class="form-control" 
                               id="fecha_fin" 
                               name="fecha_fin" 
                               required
                               value="<?php echo isset($_POST['fecha_fin']) ? htmlspecialchars($_POST['fecha_fin']) : ''; ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="estado" class="form-label">
                            Estado <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="estado" name="estado" required>
                            <option value="Activo" <?php echo (isset($_POST['estado']) && $_POST['estado'] === 'Activo') ? 'selected' : ''; ?>>
                                Activo
                            </option>
                            <option value="Finalizado" <?php echo (isset($_POST['estado']) && $_POST['estado'] === 'Finalizado') ? 'selected' : ''; ?>>
                                Finalizado
                            </option>
                        </select>
                    </div>
                </div>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Nota:</strong> El periodo académico define el marco temporal durante el cual se realizan las inscripciones y evaluaciones de los estudiantes.
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Periodo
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

