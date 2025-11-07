<?php
/**
 * Listado de Indicadores de Desarrollo
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Gestión de Indicadores';
$db = Database::getInstance()->getConnection();

// Procesar eliminación
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    try {
        $id = (int)$_GET['id'];
        $stmt = $db->prepare("DELETE FROM indicadores WHERE id_indicador = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $_SESSION['message'] = 'Indicador eliminado exitosamente.';
        $_SESSION['message_type'] = 'success';
    } catch (PDOException $e) {
        $_SESSION['message'] = 'Error al eliminar indicador: ' . $e->getMessage();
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
    $stmt = $db->query("SELECT COUNT(*) as total FROM indicadores");
    $total_registros = $stmt->fetch()['total'];
    $total_paginas = ceil($total_registros / $registros_por_pagina);
} catch (PDOException $e) {
    $total_registros = 0;
    $total_paginas = 0;
}

// Obtener lista de indicadores agrupados por nivel (paginada)
try {
    $sql = "SELECT i.*, n.nombre_nivel
            FROM indicadores i
            INNER JOIN niveles n ON i.id_nivel = n.id_nivel
            ORDER BY n.nombre_nivel, i.categoria, i.descripcion
            LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':limit', $registros_por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $indicadores = $stmt->fetchAll();
} catch (PDOException $e) {
    $indicadores = [];
    $error = "Error al obtener indicadores: " . $e->getMessage();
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
            <h5><i class="fas fa-list-check"></i> Lista de Indicadores de Desarrollo</h5>
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoIndicador">
                <i class="fas fa-plus"></i> Nuevo Indicador
            </button>
        </div>
        
        <div class="card-body">
            <?php if (count($indicadores) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Descripción</th>
                                <th>Categoría</th>
                                <th>Nivel</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($indicadores as $indicador): ?>
                                <tr>
                                    <td><?php echo $indicador['id_indicador']; ?></td>
                                    <td><?php echo htmlspecialchars($indicador['descripcion']); ?></td>
                                    <td>
                                        <?php
                                        $badgeClass = 'badge-info';
                                        if (stripos($indicador['categoria'], 'cognitiva') !== false) $badgeClass = 'badge-primary';
                                        if (stripos($indicador['categoria'], 'socioemocional') !== false) $badgeClass = 'badge-success';
                                        if (stripos($indicador['categoria'], 'motriz') !== false) $badgeClass = 'badge-warning';
                                        ?>
                                        <span class="badge <?php echo $badgeClass; ?>">
                                            <?php echo htmlspecialchars($indicador['categoria']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-info">
                                            <?php echo htmlspecialchars($indicador['nombre_nivel']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="editar.php?id=<?php echo $indicador['id_indicador']; ?>" 
                                           class="btn btn-warning btn-sm" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="index.php?action=delete&id=<?php echo $indicador['id_indicador']; ?>" 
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
                <p class="text-center text-muted">No hay indicadores registrados.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Nuevo Indicador -->
<div class="modal fade" id="modalNuevoIndicador" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Nuevo Indicador de Desarrollo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevoIndicador">
                    <div class="mb-3">
                        <label for="descripcion_ind" class="form-label">Descripción del Indicador *</label>
                        <textarea class="form-control" id="descripcion_ind" name="descripcion" rows="3" required></textarea>
                        <small class="text-muted">Ejemplo: "Reconoce los colores primarios"</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="categoria_ind" class="form-label">Categoría *</label>
                            <select class="form-control" id="categoria_ind" name="categoria" required>
                                <option value="">Seleccione...</option>
                                <option value="Área cognitiva">Área cognitiva</option>
                                <option value="Área socioemocional">Área socioemocional</option>
                                <option value="Área motriz">Área motriz</option>
                                <option value="Área matemática">Área matemática</option>
                                <option value="Área comunicación">Área comunicación</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="id_nivel_ind" class="form-label">Nivel Educativo *</label>
                            <select class="form-control" id="id_nivel_ind" name="id_nivel" required>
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
                    </div>
                    <div class="alert alert-danger d-none" id="errorMessageInd"></div>
                    <div class="alert alert-success d-none" id="successMessageInd"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn btn-success" id="btnGuardarIndicador">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('btnGuardarIndicador').addEventListener('click', function() {
    const form = document.getElementById('formNuevoIndicador');
    const formData = new FormData(form);
    const btn = this;
    const errorDiv = document.getElementById('errorMessageInd');
    const successDiv = document.getElementById('successMessageInd');
    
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
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalNuevoIndicador'));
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

document.getElementById('modalNuevoIndicador').addEventListener('hidden.bs.modal', function () {
    document.getElementById('formNuevoIndicador').reset();
    document.getElementById('errorMessageInd').classList.add('d-none');
    document.getElementById('successMessageInd').classList.add('d-none');
});
</script>

<?php include '../includes/footer.php'; ?>

