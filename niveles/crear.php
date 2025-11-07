<?php
/**
 * Crear Nuevo Nivel Educativo
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Crear Nivel';
$db = Database::getInstance()->getConnection();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $nombre_nivel = trim($_POST['nombre_nivel']);
        $descripcion = trim($_POST['descripcion']);
        
        if (empty($nombre_nivel)) {
            throw new Exception("El nombre del nivel es obligatorio.");
        }
        
        $sql = "INSERT INTO niveles (nombre_nivel, descripcion) VALUES (:nombre_nivel, :descripcion)";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':nombre_nivel', $nombre_nivel);
        $stmt->bindParam(':descripcion', $descripcion);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Nivel creado exitosamente.';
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
            <li class="breadcrumb-item"><a href="index.php">Niveles</a></li>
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
            <h5><i class="fas fa-plus-circle"></i> Nuevo Nivel Educativo</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="crear.php" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="nombre_nivel" class="form-label">
                        Nombre del Nivel <span class="text-danger">*</span>
                    </label>
                    <input type="text" 
                           class="form-control" 
                           id="nombre_nivel" 
                           name="nombre_nivel" 
                           placeholder="Ej: Primer Nivel" 
                           required
                           value="<?php echo isset($_POST['nombre_nivel']) ? htmlspecialchars($_POST['nombre_nivel']) : ''; ?>">
                    <small class="form-text text-muted">
                        Ingrese el nombre del nivel educativo (Ej: Primer Nivel, Segundo Nivel, etc.)
                    </small>
                </div>
                
                <div class="mb-3">
                    <label for="descripcion" class="form-label">Descripción</label>
                    <textarea class="form-control" 
                              id="descripcion" 
                              name="descripcion" 
                              rows="4"
                              placeholder="Ej: Niños de 3 a 4 años"><?php echo isset($_POST['descripcion']) ? htmlspecialchars($_POST['descripcion']) : ''; ?></textarea>
                    <small class="form-text text-muted">
                        Descripción opcional del nivel (edades, características, etc.)
                    </small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Nivel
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

