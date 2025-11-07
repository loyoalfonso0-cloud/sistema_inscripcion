<?php
/**
 * Listado de Niveles Educativos
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Gestión de Niveles';
$db = Database::getInstance()->getConnection();

// Procesar eliminación
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    try {
        $id = (int)$_GET['id'];
        
        // Verificar si hay estudiantes asignados
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM estudiantes WHERE id_nivel = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        
        if ($result['total'] > 0) {
            throw new Exception("No se puede eliminar el nivel porque tiene estudiantes asignados.");
        }
        
        $stmt = $db->prepare("DELETE FROM niveles WHERE id_nivel = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $_SESSION['message'] = 'Nivel eliminado exitosamente.';
        $_SESSION['message_type'] = 'success';
    } catch (Exception $e) {
        $_SESSION['message'] = $e->getMessage();
        $_SESSION['message_type'] = 'danger';
    }
    header('Location: index.php');
    exit();
}

// Configuración de paginación
$registros_por_pagina = 10;
$pagina_actual = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// Obtener total de registros
try {
    $stmt = $db->query("SELECT COUNT(*) as total FROM niveles");
    $total_registros = $stmt->fetch()['total'];
    $total_paginas = ceil($total_registros / $registros_por_pagina);
} catch (PDOException $e) {
    $total_registros = 0;
    $total_paginas = 0;
}

// Obtener lista de niveles con estadísticas (paginada)
try {
    $sql = "SELECT 
                n.*,
                COUNT(DISTINCT e.id_estudiante) as total_estudiantes,
                COUNT(DISTINCT d.id_docente) as total_docentes
            FROM niveles n
            LEFT JOIN estudiantes e ON n.id_nivel = e.id_nivel
            LEFT JOIN docentes d ON n.id_nivel = d.id_nivel
            GROUP BY n.id_nivel
            ORDER BY n.nombre_nivel
            LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':limit', $registros_por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $niveles = $stmt->fetchAll();
} catch (PDOException $e) {
    $niveles = [];
    $error = "Error al obtener niveles: " . $e->getMessage();
}

include '../includes/header.php';
?>

<div class="content-area">
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show">
            <?php 
            echo htmlspecialchars($_SESSION['message']); 
            unset($_SESSION['message'], $_SESSION['message_type']);
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5><i class="fas fa-layer-group"></i> Lista de Niveles Educativos</h5>
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoNivel">
                <i class="fas fa-plus"></i> Nuevo Nivel
            </button>
        </div>
        
        <div class="card-body">
            <?php if (count($niveles) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre del Nivel</th>
                                <th>Descripción</th>
                                <th>Estudiantes</th>
                                <th>Docentes</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($niveles as $nivel): ?>
                                <tr>
                                    <td><?php echo $nivel['id_nivel']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($nivel['nombre_nivel']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($nivel['descripcion']); ?></td>
                                    <td>
                                        <span class="badge badge-info">
                                            <i class="fas fa-user-graduate"></i> 
                                            <?php echo $nivel['total_estudiantes']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-success">
                                            <i class="fas fa-chalkboard-teacher"></i> 
                                            <?php echo $nivel['total_docentes']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="editar.php?id=<?php echo $nivel['id_nivel']; ?>" 
                                           class="btn btn-warning btn-sm" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($nivel['total_estudiantes'] == 0 && $nivel['total_docentes'] == 0): ?>
                                            <a href="index.php?action=delete&id=<?php echo $nivel['id_nivel']; ?>" 
                                               class="btn btn-danger btn-sm btn-delete" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary btn-sm" disabled title="No se puede eliminar (tiene registros asociados)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Paginación -->
                <?php if ($total_paginas > 1): ?>
                    <nav aria-label="Paginación">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $pagina_actual <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $pagina_actual - 1; ?>">
                                    <i class="fas fa-chevron-left"></i> Anterior
                                </a>
                            </li>
                            
                            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                                <?php if ($i == 1 || $i == $total_paginas || abs($i - $pagina_actual) <= 2): ?>
                                    <li class="page-item <?php echo $i == $pagina_actual ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php elseif (abs($i - $pagina_actual) == 3): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo $pagina_actual >= $total_paginas ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $pagina_actual + 1; ?>">
                                    Siguiente <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                    
                    <p class="text-center text-muted mt-2">
                        Mostrando <?php echo min($offset + 1, $total_registros); ?> 
                        a <?php echo min($offset + $registros_por_pagina, $total_registros); ?> 
                        de <?php echo $total_registros; ?> registros
                    </p>
                <?php endif; ?>
            <?php else: ?>
                <p class="text-center text-muted">No hay niveles registrados.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Nuevo Nivel -->
<div class="modal fade" id="modalNuevoNivel" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Nuevo Nivel Educativo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevoNivel">
                    <div class="mb-3">
                        <label for="nombre_nivel" class="form-label">Nombre del Nivel *</label>
                        <input type="text" class="form-control" id="nombre_nivel" name="nombre_nivel" required>
                        <small class="text-muted">Ejemplo: Primer Nivel, Segundo Nivel</small>
                    </div>
                    <div class="mb-3">
                        <label for="descripcion_nivel" class="form-label">Descripción *</label>
                        <textarea class="form-control" id="descripcion_nivel" name="descripcion" rows="3" required></textarea>
                    </div>
                    <div class="alert alert-danger d-none" id="errorMessageNiv"></div>
                    <div class="alert alert-success d-none" id="successMessageNiv"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn btn-success" id="btnGuardarNivel">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('btnGuardarNivel').addEventListener('click', function() {
    const form = document.getElementById('formNuevoNivel');
    const formData = new FormData(form);
    const btn = this;
    const errorDiv = document.getElementById('errorMessageNiv');
    const successDiv = document.getElementById('successMessageNiv');
    
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
    errorDiv.classList.add('d-none');
    successDiv.classList.add('d-none');
    
    fetch('ajax_crear.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            successDiv.textContent = data.message;
            successDiv.classList.remove('d-none');
            
            setTimeout(() => {
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalNuevoNivel'));
                modal.hide();
                location.reload();
            }, 1000);
        } else {
            errorDiv.textContent = data.message;
            errorDiv.classList.remove('d-none');
        }
    })
    .catch(error => {
        errorDiv.textContent = 'Error: ' + error.message;
        errorDiv.classList.remove('d-none');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Guardar';
    });
});

document.getElementById('modalNuevoNivel').addEventListener('hidden.bs.modal', function () {
    document.getElementById('formNuevoNivel').reset();
    document.getElementById('errorMessageNiv').classList.add('d-none');
    document.getElementById('successMessageNiv').classList.add('d-none');
});
</script>

<?php include '../includes/footer.php'; ?>

