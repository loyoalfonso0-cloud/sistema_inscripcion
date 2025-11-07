<?php
/**
 * Crear Nuevo Indicador de Desarrollo
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Crear Indicador';
$db = Database::getInstance()->getConnection();

// Obtener niveles
try {
    $stmt = $db->query("SELECT id_nivel, nombre_nivel FROM niveles ORDER BY nombre_nivel");
    $niveles = $stmt->fetchAll();
} catch (PDOException $e) {
    $niveles = [];
}

// Categorías predefinidas
$categorias = [
    'Área cognitiva',
    'Área socioemocional',
    'Área motriz',
    'Área del lenguaje',
    'Área matemática',
    'Área artística'
];

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $descripcion = trim($_POST['descripcion']);
        $categoria = trim($_POST['categoria']);
        $id_nivel = (int)$_POST['id_nivel'];
        
        if (empty($descripcion) || empty($categoria) || empty($id_nivel)) {
            throw new Exception("Todos los campos son obligatorios.");
        }
        
        $sql = "INSERT INTO indicadores (descripcion, categoria, id_nivel) 
                VALUES (:descripcion, :categoria, :id_nivel)";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':descripcion', $descripcion);
        $stmt->bindParam(':categoria', $categoria);
        $stmt->bindParam(':id_nivel', $id_nivel, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Indicador creado exitosamente.';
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
            <li class="breadcrumb-item"><a href="index.php">Indicadores</a></li>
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
            <h5><i class="fas fa-plus-circle"></i> Nuevo Indicador de Desarrollo</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="crear.php" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="descripcion" class="form-label">
                        Descripción del Indicador <span class="text-danger">*</span>
                    </label>
                    <textarea class="form-control" 
                              id="descripcion" 
                              name="descripcion" 
                              rows="3" 
                              placeholder="Ej: Reconoce los colores primarios"
                              required><?php echo isset($_POST['descripcion']) ? htmlspecialchars($_POST['descripcion']) : ''; ?></textarea>
                    <small class="form-text text-muted">
                        Describa la habilidad o competencia que se evaluará
                    </small>
                </div>
                
                <div class="form-row">
                    <div class="col-md-6 mb-3">
                        <label for="categoria" class="form-label">
                            Categoría <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="categoria" name="categoria" required>
                            <option value="">Seleccione una categoría...</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat; ?>"
                                        <?php echo (isset($_POST['categoria']) && $_POST['categoria'] === $cat) ? 'selected' : ''; ?>>
                                    <?php echo $cat; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="id_nivel" class="form-label">
                            Nivel <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="id_nivel" name="id_nivel" required>
                            <option value="">Seleccione un nivel...</option>
                            <?php foreach ($niveles as $nivel): ?>
                                <option value="<?php echo $nivel['id_nivel']; ?>"
                                        <?php echo (isset($_POST['id_nivel']) && $_POST['id_nivel'] == $nivel['id_nivel']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($nivel['nombre_nivel']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Ejemplos de indicadores:</strong>
                    <ul class="mb-0 mt-2">
                        <li><strong>Área cognitiva:</strong> Reconoce colores, identifica figuras geométricas</li>
                        <li><strong>Área socioemocional:</strong> Se comunica con compañeros, comparte juguetes</li>
                        <li><strong>Área motriz:</strong> Coordina movimientos finos, salta con ambos pies</li>
                    </ul>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Indicador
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

