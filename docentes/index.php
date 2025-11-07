<?php
/**
 * Listado de Docentes
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Gestión de Docentes';
$db = Database::getInstance()->getConnection();

// Procesar eliminación
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    try {
        $id = (int)$_GET['id'];
        $stmt = $db->prepare("DELETE FROM docentes WHERE id_docente = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $_SESSION['message'] = 'Docente eliminado exitosamente.';
        $_SESSION['message_type'] = 'success';
    } catch (PDOException $e) {
        $_SESSION['message'] = 'Error al eliminar docente: ' . $e->getMessage();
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
    $stmt = $db->query("SELECT COUNT(*) as total FROM docentes");
    $total_registros = $stmt->fetch()['total'];
    $total_paginas = ceil($total_registros / $registros_por_pagina);
} catch (PDOException $e) {
    $total_registros = 0;
    $total_paginas = 0;
}

// Obtener lista de docentes (paginada)
try {
    $sql = "SELECT d.*, n.nombre_nivel 
            FROM docentes d
            INNER JOIN niveles n ON d.id_nivel = n.id_nivel
            ORDER BY d.apellidos, d.nombres
            LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':limit', $registros_por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $docentes = $stmt->fetchAll();
} catch (PDOException $e) {
    $docentes = [];
    $error = "Error al obtener docentes: " . $e->getMessage();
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
            <h5><i class="fas fa-chalkboard-teacher"></i> Lista de Docentes</h5>
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoDocente">
                <i class="fas fa-plus"></i> Nuevo Docente
            </button>
        </div>
        
        <div class="card-body">
            <?php if (count($docentes) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombres</th>
                                <th>Apellidos</th>
                                <th>Teléfono</th>
                                <th>Email</th>
                                <th>Nivel Asignado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($docentes as $docente): ?>
                                <tr>
                                    <td><?php echo $docente['id_docente']; ?></td>
                                    <td><?php echo htmlspecialchars($docente['nombres']); ?></td>
                                    <td><?php echo htmlspecialchars($docente['apellidos']); ?></td>
                                    <td><?php echo htmlspecialchars($docente['telefono']); ?></td>
                                    <td><?php echo htmlspecialchars($docente['email']); ?></td>
                                    <td>
                                        <span class="badge badge-info">
                                            <?php echo htmlspecialchars($docente['nombre_nivel']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="editar.php?id=<?php echo $docente['id_docente']; ?>" 
                                           class="btn btn-warning btn-sm" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="index.php?action=delete&id=<?php echo $docente['id_docente']; ?>" 
                                           class="btn btn-danger btn-sm btn-delete" title="Eliminar">
                                            <i class="fas fa-trash"></i>
                                        </a>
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
                <p class="text-center text-muted">No hay docentes registrados.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Nuevo Docente -->
<div class="modal fade" id="modalNuevoDocente" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus"></i> Nuevo Docente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevoDocente">
                    <div class="mb-3">
                        <label for="nombres_doc" class="form-label">Nombres *</label>
                        <input type="text" class="form-control" id="nombres_doc" name="nombres" required>
                    </div>
                    <div class="mb-3">
                        <label for="apellidos_doc" class="form-label">Apellidos *</label>
                        <input type="text" class="form-control" id="apellidos_doc" name="apellidos" required>
                    </div>
                    <div class="mb-3">
                        <label for="telefono_doc" class="form-label">Teléfono *</label>
                        <input type="tel" class="form-control" id="telefono_doc" name="telefono" required>
                    </div>
                    <div class="mb-3">
                        <label for="email_doc" class="form-label">Email *</label>
                        <input type="email" class="form-control" id="email_doc" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="id_nivel_doc" class="form-label">Nivel Asignado *</label>
                        <select class="form-control" id="id_nivel_doc" name="id_nivel" required>
                            <option value="">Seleccione...</option>
                            <?php
                            try {
                                $stmt = $db->query("SELECT id_nivel, nombre_nivel FROM niveles ORDER BY nombre_nivel");
                                while ($nivel = $stmt->fetch()) {
                                    echo '<option value="' . $nivel['id_nivel'] . '">' . htmlspecialchars($nivel['nombre_nivel']) . '</option>';
                                }
                            } catch (PDOException $e) {}
                            ?>
                        </select>
                    </div>
                    <div class="alert alert-danger d-none" id="errorMessageDoc"></div>
                    <div class="alert alert-success d-none" id="successMessageDoc"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn btn-success" id="btnGuardarDocente">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('btnGuardarDocente').addEventListener('click', function() {
    const form = document.getElementById('formNuevoDocente');
    const formData = new FormData(form);
    const btn = this;
    const errorDiv = document.getElementById('errorMessageDoc');
    const successDiv = document.getElementById('successMessageDoc');
    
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
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalNuevoDocente'));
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

document.getElementById('modalNuevoDocente').addEventListener('hidden.bs.modal', function () {
    document.getElementById('formNuevoDocente').reset();
    document.getElementById('errorMessageDoc').classList.add('d-none');
    document.getElementById('successMessageDoc').classList.add('d-none');
});
</script>

<?php include '../includes/footer.php'; ?>

