<?php
/**
 * Crear Nuevo Estudiante
 * Sistema de Inscripción y Evaluación
 */

// Incluir configuración y requerir autenticación
require_once '../config/session.php';
require_once '../config/database.php';

// Requerir autenticación
Session::requireLogin();

// Definir título de página
$pageTitle = 'Crear Estudiante';

// Obtener conexión a base de datos
$db = Database::getInstance()->getConnection();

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
        
        // Insertar estudiante
        $sql = "INSERT INTO estudiantes (nombres, apellidos, fecha_nacimiento, genero, 
                representante, telefono_representante, direccion, id_nivel) 
                VALUES (:nombres, :apellidos, :fecha_nacimiento, :genero, 
                :representante, :telefono_representante, :direccion, :id_nivel)";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':nombres', $nombres);
        $stmt->bindParam(':apellidos', $apellidos);
        $stmt->bindParam(':fecha_nacimiento', $fecha_nacimiento);
        $stmt->bindParam(':genero', $genero);
        $stmt->bindParam(':representante', $representante);
        $stmt->bindParam(':telefono_representante', $telefono_representante);
        $stmt->bindParam(':direccion', $direccion);
        $stmt->bindParam(':id_nivel', $id_nivel, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Estudiante creado exitosamente.';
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
            <li class="breadcrumb-item active">Crear</li>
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
            <h5><i class="fas fa-user-plus"></i> Nuevo Estudiante</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="crear.php" class="needs-validation" novalidate>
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
                               value="<?php echo isset($_POST['nombres']) ? htmlspecialchars($_POST['nombres']) : ''; ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="apellidos" class="form-label">Apellidos <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control" 
                               id="apellidos" 
                               name="apellidos" 
                               required
                               value="<?php echo isset($_POST['apellidos']) ? htmlspecialchars($_POST['apellidos']) : ''; ?>">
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
                               value="<?php echo isset($_POST['fecha_nacimiento']) ? htmlspecialchars($_POST['fecha_nacimiento']) : ''; ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="genero" class="form-label">Género <span class="text-danger">*</span></label>
                        <select class="form-control" id="genero" name="genero" required>
                            <option value="">Seleccione...</option>
                            <option value="Masculino" <?php echo (isset($_POST['genero']) && $_POST['genero'] === 'Masculino') ? 'selected' : ''; ?>>Masculino</option>
                            <option value="Femenino" <?php echo (isset($_POST['genero']) && $_POST['genero'] === 'Femenino') ? 'selected' : ''; ?>>Femenino</option>
                            <option value="Otro" <?php echo (isset($_POST['genero']) && $_POST['genero'] === 'Otro') ? 'selected' : ''; ?>>Otro</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="id_nivel" class="form-label">Nivel <span class="text-danger">*</span></label>
                        <select class="form-control" id="id_nivel" name="id_nivel" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($niveles as $nivel): ?>
                                <option value="<?php echo $nivel['id_nivel']; ?>"
                                        <?php echo (isset($_POST['id_nivel']) && $_POST['id_nivel'] == $nivel['id_nivel']) ? 'selected' : ''; ?>>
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
                               value="<?php echo isset($_POST['representante']) ? htmlspecialchars($_POST['representante']) : ''; ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="telefono_representante" class="form-label">Teléfono del Representante</label>
                        <input type="tel" 
                               class="form-control" 
                               id="telefono_representante" 
                               name="telefono_representante"
                               value="<?php echo isset($_POST['telefono_representante']) ? htmlspecialchars($_POST['telefono_representante']) : ''; ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="direccion" class="form-label">Dirección</label>
                    <textarea class="form-control" 
                              id="direccion" 
                              name="direccion" 
                              rows="3"><?php echo isset($_POST['direccion']) ? htmlspecialchars($_POST['direccion']) : ''; ?></textarea>
                </div>
                
                <!-- Botones de acción -->
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Estudiante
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

