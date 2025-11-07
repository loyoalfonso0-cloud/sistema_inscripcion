<?php
/**
 * Editar Indicador de Desarrollo
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Editar Indicador';
$db = Database::getInstance()->getConnection();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = 'ID de indicador no válido.';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Obtener datos del indicador
try {
    $stmt = $db->prepare("SELECT * FROM indicadores WHERE id_indicador = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $indicador = $stmt->fetch();
    
    if (!$indicador) {
        throw new Exception("Indicador no encontrado.");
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
        
        $sql = "UPDATE indicadores SET descripcion = :descripcion, categoria = :categoria, 
                id_nivel = :id_nivel WHERE id_indicador = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':descripcion', $descripcion);
        $stmt->bindParam(':categoria', $categoria);
        $stmt->bindParam(':id_nivel', $id_nivel, PDO::PARAM_INT);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Indicador actualizado exitosamente.';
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
            <h5><i class="fas fa-edit"></i> Editar Indicador de Desarrollo</h5>
        </div>
        
        <div class="card-body">
            <form method="POST" action="editar.php?id=<?php echo $id; ?>" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="descripcion" class="form-label">
                        Descripción del Indicador <span class="text-danger">*</span>
                    </label>
                    <textarea class="form-control" 
                              id="descripcion" 
                              name="descripcion" 
                              rows="3" 
                              required><?php echo htmlspecialchars($indicador['descripcion']); ?></textarea>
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
                                        <?php echo ($indicador['categoria'] === $cat) ? 'selected' : ''; ?>>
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
                                        <?php echo ($indicador['id_nivel'] == $nivel['id_nivel']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($nivel['nombre_nivel']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Actualizar Indicador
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

