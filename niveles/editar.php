<?php
/**
 * Editar Nivel Educativo
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Editar Nivel';
$db = Database::getInstance()->getConnection();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = 'ID de nivel no válido.';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Obtener datos del nivel
try {
    $stmt = $db->prepare("SELECT * FROM niveles WHERE id_nivel = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $nivel = $stmt->fetch();
    
    if (!$nivel) {
        throw new Exception("Nivel no encontrado.");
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
        $nombre_nivel = trim($_POST['nombre_nivel']);
        $descripcion = trim($_POST['descripcion']);
        
        if (empty($nombre_nivel)) {
            throw new Exception("El nombre del nivel es obligatorio.");
        }
        
        $sql = "UPDATE niveles SET nombre_nivel = :nombre_nivel, descripcion = :descripcion 
                WHERE id_nivel = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':nombre_nivel', $nombre_nivel);
        $stmt->bindParam(':descripcion', $descripcion);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Nivel actualizado exitosamente.';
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
            <h5><i class="fas fa-edit"></i> Editar Nivel Educativo</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="editar.php?id=<?php echo $id; ?>" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="nombre_nivel" class="form-label">
                        Nombre del Nivel <span class="text-danger">*</span>
                    </label>
                    <input type="text" 
                           class="form-control" 
                           id="nombre_nivel" 
                           name="nombre_nivel" 
                           required
                           value="<?php echo htmlspecialchars($nivel['nombre_nivel']); ?>">
                </div>
                
                <div class="mb-3">
                    <label for="descripcion" class="form-label">Descripción</label>
                    <textarea class="form-control" 
                              id="descripcion" 
                              name="descripcion" 
                              rows="4"><?php echo htmlspecialchars($nivel['descripcion']); ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Actualizar Nivel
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

