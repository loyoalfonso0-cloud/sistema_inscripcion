<?php
/**
 * Editar Estudiante
 * Sistema de Inscripción y Evaluación
 */

// Incluir configuración y requerir autenticación
require_once '../config/session.php';
require_once '../config/database.php';

// Requerir autenticación
Session::requireLogin();

// Definir título de página
$pageTitle = 'Editar Estudiante';

// Obtener conexión a base de datos
$db = Database::getInstance()->getConnection();

// Verificar que se recibió el ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = 'ID de estudiante no válido.';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Obtener datos del estudiante
try {
    $stmt = $db->prepare("SELECT * FROM estudiantes WHERE id_estudiante = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $estudiante = $stmt->fetch();
    
    if (!$estudiante) {
        throw new Exception("Estudiante no encontrado.");
    }
} catch (Exception $e) {
    $_SESSION['message'] = $e->getMessage();
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

// Obtener niveles para el select
try {
    $stmt = $db->query("SELECT id_nivel, nombre_nivel FROM niveles ORDER BY nombre_nivel");
    $niveles = $stmt->fetchAll();
} catch (PDOException $e) {
    $niveles = [];
    $error = "Error al obtener niveles: " . $e->getMessage();
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Obtener y sanitizar datos
        $nombres = trim($_POST['nombres']);
        $apellidos = trim($_POST['apellidos']);
        $fecha_nacimiento = $_POST['fecha_nacimiento'];
        $genero = $_POST['genero'];
        $representante = trim($_POST['representante']);
        $telefono_representante = trim($_POST['telefono_representante']);
        $direccion = trim($_POST['direccion']);
        $id_nivel = (int)$_POST['id_nivel'];
        
        // Validar campos requeridos
        if (empty($nombres) || empty($apellidos) || empty($fecha_nacimiento) || 
            empty($genero) || empty($representante) || empty($id_nivel)) {
            throw new Exception("Todos los campos obligatorios deben ser completados.");
        }
        
        // Actualizar estudiante
        $sql = "UPDATE estudiantes SET 
                nombres = :nombres, 
                apellidos = :apellidos, 
                fecha_nacimiento = :fecha_nacimiento, 
                genero = :genero, 
                representante = :representante, 
                telefono_representante = :telefono_representante, 
                direccion = :direccion, 
                id_nivel = :id_nivel
                WHERE id_estudiante = :id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':nombres', $nombres);
        $stmt->bindParam(':apellidos', $apellidos);
        $stmt->bindParam(':fecha_nacimiento', $fecha_nacimiento);
        $stmt->bindParam(':genero', $genero);
        $stmt->bindParam(':representante', $representante);
        $stmt->bindParam(':telefono_representante', $telefono_representante);
        $stmt->bindParam(':direccion', $direccion);
        $stmt->bindParam(':id_nivel', $id_nivel, PDO::PARAM_INT);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Estudiante actualizado exitosamente.';
            $_SESSION['message_type'] = 'success';
            header('Location: index.php');
            exit();
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Incluir header
include '../includes/header.php';
?>

<!-- Área de contenido -->
<div class="content-area">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="index.php">Estudiantes</a></li>
            <li class="breadcrumb-item active">Editar</li>
        </ol>
    </nav>
    
    <!-- Mensajes de error -->
    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <!-- Formulario -->
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-user-edit"></i> Editar Estudiante</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="editar.php?id=<?php echo $id; ?>" class="needs-validation" novalidate>
                <!-- Información Personal -->
                <h6 class="mb-3"><i class="fas fa-user"></i> Información Personal</h6>
                
                <div class="form-row">
                    <div class="col-md-6 mb-3">
                        <label for="nombres" class="form-label">Nombres <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control" 
                               id="nombres" 
                               name="nombres" 
                               required
                               value="<?php echo htmlspecialchars($estudiante['nombres']); ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="apellidos" class="form-label">Apellidos <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control" 
                               id="apellidos" 
                               name="apellidos" 
                               required
                               value="<?php echo htmlspecialchars($estudiante['apellidos']); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="col-md-4 mb-3">
                        <label for="fecha_nacimiento" class="form-label">Fecha de Nacimiento <span class="text-danger">*</span></label>
                        <input type="date" 
                               class="form-control" 
                               id="fecha_nacimiento" 
                               name="fecha_nacimiento" 
                               required
                               value="<?php echo htmlspecialchars($estudiante['fecha_nacimiento']); ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="genero" class="form-label">Género <span class="text-danger">*</span></label>
                        <select class="form-control" id="genero" name="genero" required>
                            <option value="">Seleccione...</option>
                            <option value="Masculino" <?php echo ($estudiante['genero'] === 'Masculino') ? 'selected' : ''; ?>>Masculino</option>
                            <option value="Femenino" <?php echo ($estudiante['genero'] === 'Femenino') ? 'selected' : ''; ?>>Femenino</option>
                            <option value="Otro" <?php echo ($estudiante['genero'] === 'Otro') ? 'selected' : ''; ?>>Otro</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="id_nivel" class="form-label">Nivel <span class="text-danger">*</span></label>
                        <select class="form-control" id="id_nivel" name="id_nivel" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($niveles as $nivel): ?>
                                <option value="<?php echo $nivel['id_nivel']; ?>"
                                        <?php echo ($estudiante['id_nivel'] == $nivel['id_nivel']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($nivel['nombre_nivel']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Información del Representante -->
                <h6 class="mb-3 mt-4"><i class="fas fa-users"></i> Información del Representante</h6>
                
                <div class="form-row">
                    <div class="col-md-6 mb-3">
                        <label for="representante" class="form-label">Nombre del Representante <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control" 
                               id="representante" 
                               name="representante" 
                               required
                               value="<?php echo htmlspecialchars($estudiante['representante']); ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="telefono_representante" class="form-label">Teléfono del Representante</label>
                        <input type="tel" 
                               class="form-control" 
                               id="telefono_representante" 
                               name="telefono_representante"
                               value="<?php echo htmlspecialchars($estudiante['telefono_representante']); ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="direccion" class="form-label">Dirección</label>
                    <textarea class="form-control" 
                              id="direccion" 
                              name="direccion" 
                              rows="3"><?php echo htmlspecialchars($estudiante['direccion']); ?></textarea>
                </div>
                
                <!-- Botones de acción -->
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Actualizar Estudiante
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Incluir footer
include '../includes/footer.php';
?>

