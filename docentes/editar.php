<?php
/**
 * Editar Docente
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Editar Docente';
$db = Database::getInstance()->getConnection();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = 'ID de docente no válido.';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Obtener datos del docente
try {
    $stmt = $db->prepare("SELECT * FROM docentes WHERE id_docente = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $docente = $stmt->fetch();
    
    if (!$docente) {
        throw new Exception("Docente no encontrado.");
    }
} catch (Exception $e) {
    $_SESSION['message'] = $e->getMessage();
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

// Obtener niveles
try {
    $stmt = $db->query("SELECT id_nivel, nombre_nivel FROM niveles ORDER BY nombre_nivel");
    $niveles = $stmt->fetchAll();
} catch (PDOException $e) {
    $niveles = [];
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $nombres = trim($_POST['nombres']);
        $apellidos = trim($_POST['apellidos']);
        $telefono = trim($_POST['telefono']);
        $email = trim($_POST['email']);
        $id_nivel = (int)$_POST['id_nivel'];
        
        if (empty($nombres) || empty($apellidos) || empty($id_nivel)) {
            throw new Exception("Los campos nombres, apellidos y nivel son obligatorios.");
        }
        
        $sql = "UPDATE docentes SET nombres = :nombres, apellidos = :apellidos, 
                telefono = :telefono, email = :email, id_nivel = :id_nivel
                WHERE id_docente = :id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':nombres', $nombres);
        $stmt->bindParam(':apellidos', $apellidos);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':id_nivel', $id_nivel, PDO::PARAM_INT);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Docente actualizado exitosamente.';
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
            <li class="breadcrumb-item"><a href="index.php">Docentes</a></li>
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
            <h5><i class="fas fa-user-edit"></i> Editar Docente</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="editar.php?id=<?php echo $id; ?>" class="needs-validation" novalidate>
                <div class="form-row">
                    <div class="col-md-6 mb-3">
                        <label for="nombres" class="form-label">Nombres <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nombres" name="nombres" required
                               value="<?php echo htmlspecialchars($docente['nombres']); ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="apellidos" class="form-label">Apellidos <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="apellidos" name="apellidos" required
                               value="<?php echo htmlspecialchars($docente['apellidos']); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="col-md-4 mb-3">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="tel" class="form-control" id="telefono" name="telefono"
                               value="<?php echo htmlspecialchars($docente['telefono']); ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?php echo htmlspecialchars($docente['email']); ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="id_nivel" class="form-label">Nivel Asignado <span class="text-danger">*</span></label>
                        <select class="form-control" id="id_nivel" name="id_nivel" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($niveles as $nivel): ?>
                                <option value="<?php echo $nivel['id_nivel']; ?>"
                                        <?php echo ($docente['id_nivel'] == $nivel['id_nivel']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($nivel['nombre_nivel']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Actualizar Docente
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

