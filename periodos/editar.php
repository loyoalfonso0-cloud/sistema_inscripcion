<?php
/**
 * Editar Periodo Académico
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Editar Periodo';
$db = Database::getInstance()->getConnection();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = 'ID de periodo no válido.';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Obtener datos del periodo
try {
    $stmt = $db->prepare("SELECT * FROM periodos WHERE id_periodo = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $periodo = $stmt->fetch();
    
    if (!$periodo) {
        throw new Exception("Periodo no encontrado.");
    }
} catch (Exception $e) {
    $_SESSION['message'] = $e->getMessage();
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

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
        
        if (strtotime($fecha_inicio) >= strtotime($fecha_fin)) {
            throw new Exception("La fecha de inicio debe ser anterior a la fecha de fin.");
        }
        
        $sql = "UPDATE periodos SET nombre_periodo = :nombre_periodo, fecha_inicio = :fecha_inicio, 
                fecha_fin = :fecha_fin, estado = :estado WHERE id_periodo = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':nombre_periodo', $nombre_periodo);
        $stmt->bindParam(':fecha_inicio', $fecha_inicio);
        $stmt->bindParam(':fecha_fin', $fecha_fin);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Periodo actualizado exitosamente.';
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
            <h5><i class="fas fa-calendar-edit"></i> Editar Periodo Académico</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="editar.php?id=<?php echo $id; ?>" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="nombre_periodo" class="form-label">
                        Nombre del Periodo <span class="text-danger">*</span>
                    </label>
                    <input type="text" 
                           class="form-control" 
                           id="nombre_periodo" 
                           name="nombre_periodo" 
                           required
                           value="<?php echo htmlspecialchars($periodo['nombre_periodo']); ?>">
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
                               value="<?php echo htmlspecialchars($periodo['fecha_inicio']); ?>">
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
                               value="<?php echo htmlspecialchars($periodo['fecha_fin']); ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="estado" class="form-label">
                            Estado <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="estado" name="estado" required>
                            <option value="Activo" <?php echo ($periodo['estado'] === 'Activo') ? 'selected' : ''; ?>>
                                Activo
                            </option>
                            <option value="Finalizado" <?php echo ($periodo['estado'] === 'Finalizado') ? 'selected' : ''; ?>>
                                Finalizado
                            </option>
                        </select>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Actualizar Periodo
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

