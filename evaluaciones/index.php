<?php
/**
 * Listado de Evaluaciones
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Gestión de Evaluaciones';
$db = Database::getInstance()->getConnection();

// Procesar eliminación
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    try {
        $id = (int)$_GET['id'];
        $stmt = $db->prepare("DELETE FROM evaluaciones WHERE id_evaluacion = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $_SESSION['message'] = 'Evaluación eliminada exitosamente.';
        $_SESSION['message_type'] = 'success';
    } catch (PDOException $e) {
        $_SESSION['message'] = 'Error al eliminar evaluación: ' . $e->getMessage();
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
    $stmt = $db->query("SELECT COUNT(*) as total FROM evaluaciones");
    $total_registros = $stmt->fetch()['total'];
    $total_paginas = ceil($total_registros / $registros_por_pagina);
} catch (PDOException $e) {
    $total_registros = 0;
    $total_paginas = 0;
}

// Obtener lista de evaluaciones (paginada)
try {
    $sql = "SELECT 
                ev.*,
                CONCAT(e.nombres, ' ', e.apellidos) as estudiante,
                n.nombre_nivel,
                p.nombre_periodo,
                ind.descripcion as indicador_descripcion,
                ind.categoria
            FROM evaluaciones ev
            INNER JOIN inscripciones i ON ev.id_inscripcion = i.id_inscripcion
            INNER JOIN estudiantes e ON i.id_estudiante = e.id_estudiante
            INNER JOIN niveles n ON e.id_nivel = n.id_nivel
            INNER JOIN periodos p ON i.id_periodo = p.id_periodo
            INNER JOIN indicadores ind ON ev.id_indicador = ind.id_indicador
            ORDER BY ev.fecha_evaluacion DESC, e.apellidos
            LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':limit', $registros_por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $evaluaciones = $stmt->fetchAll();
} catch (PDOException $e) {
    $evaluaciones = [];
    $error = "Error al obtener evaluaciones: " . $e->getMessage();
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
            <h5><i class="fas fa-chart-line"></i> Lista de Evaluaciones</h5>
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevaEvaluacion">
                <i class="fas fa-plus"></i> Nueva Evaluación
            </button>
        </div>
        
        <div class="card-body">
            <?php if (count($evaluaciones) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Estudiante</th>
                                <th>Nivel</th>
                                <th>Periodo</th>
                                <th>Indicador</th>
                                <th>Categoría</th>
                                <th>Valoración</th>
                                <th>Fecha</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($evaluaciones as $evaluacion): ?>
                                <tr>
                                    <td><?php echo $evaluacion['id_evaluacion']; ?></td>
                                    <td><?php echo htmlspecialchars($evaluacion['estudiante']); ?></td>
                                    <td>
                                        <span class="badge badge-info">
                                            <?php echo htmlspecialchars($evaluacion['nombre_nivel']); ?>
                                        </span>
                                    </td>
                                    <td><small><?php echo htmlspecialchars($evaluacion['nombre_periodo']); ?></small></td>
                                    <td><?php echo htmlspecialchars($evaluacion['indicador_descripcion']); ?></td>
                                    <td>
                                        <small><em><?php echo htmlspecialchars($evaluacion['categoria']); ?></em></small>
                                    </td>
                                    <td>
                                        <?php
                                        $badgeClass = 'badge-info';
                                        if ($evaluacion['valoracion'] === 'Logrado') $badgeClass = 'badge-success';
                                        if ($evaluacion['valoracion'] === 'En proceso') $badgeClass = 'badge-warning';
                                        if ($evaluacion['valoracion'] === 'No logrado') $badgeClass = 'badge-danger';
                                        ?>
                                        <span class="badge <?php echo $badgeClass; ?>">
                                            <?php echo $evaluacion['valoracion']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($evaluacion['fecha_evaluacion'])); ?></td>
                                    <td>
                                        <a href="editar.php?id=<?php echo $evaluacion['id_evaluacion']; ?>" 
                                           class="btn btn-warning btn-sm" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="index.php?action=delete&id=<?php echo $evaluacion['id_evaluacion']; ?>" 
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
                <p class="text-center text-muted">No hay evaluaciones registradas.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Nueva Evaluación -->
<div class="modal fade" id="modalNuevaEvaluacion" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-chart-bar"></i> Nueva Evaluación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevaEvaluacion">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="id_inscripcion_eval" class="form-label">Inscripción (Estudiante + Periodo) *</label>
                            <select class="form-control" id="id_inscripcion_eval" name="id_inscripcion" required>
                                <option value="">Seleccione una inscripción...</option>
                                <?php
                                try {
                                    $sql_ins = "SELECT 
                                                i.id_inscripcion,
                                                CONCAT(e.apellidos, ', ', e.nombres) as estudiante,
                                                p.nombre_periodo
                                                FROM inscripciones i
                                                INNER JOIN estudiantes e ON i.id_estudiante = e.id_estudiante
                                                INNER JOIN periodos p ON i.id_periodo = p.id_periodo
                                                WHERE i.estado = 'Activo'
                                                ORDER BY e.apellidos";
                                    $stmt = $db->query($sql_ins);
                                    while ($ins = $stmt->fetch()) {
                                        echo '<option value="' . $ins['id_inscripcion'] . '">' . 
                                             htmlspecialchars($ins['estudiante'] . ' - ' . $ins['nombre_periodo']) . '</option>';
                                    }
                                } catch (PDOException $e) {}
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="id_indicador_eval" class="form-label">Indicador de Desarrollo *</label>
                            <select class="form-control" id="id_indicador_eval" name="id_indicador" required>
                                <option value="">Seleccione un indicador...</option>
                                <?php
                                try {
                                    $stmt = $db->query("SELECT id_indicador, descripcion, categoria FROM indicadores ORDER BY descripcion");
                                    while ($ind = $stmt->fetch()) {
                                        echo '<option value="' . $ind['id_indicador'] . '">' . 
                                             htmlspecialchars($ind['descripcion'] . ' (' . $ind['categoria'] . ')') . '</option>';
                                    }
                                } catch (PDOException $e) {}
                                ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="valoracion_eval" class="form-label">Valoración *</label>
                            <select class="form-control" id="valoracion_eval" name="valoracion" required>
                                <option value="">Seleccione...</option>
                                <option value="Logrado">Logrado</option>
                                <option value="En proceso">En proceso</option>
                                <option value="No logrado">No logrado</option>
                            </select>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label for="fecha_evaluacion_eval" class="form-label">Fecha de Evaluación *</label>
                            <input type="date" class="form-control" id="fecha_evaluacion_eval" name="fecha_evaluacion" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="observaciones_eval" class="form-label">Observaciones *</label>
                        <textarea class="form-control" id="observaciones_eval" name="observaciones" rows="3" required></textarea>
                        <small class="text-muted">Describe el desempeño del estudiante en este indicador</small>
                    </div>
                    <div class="alert alert-danger d-none" id="errorMessageEval"></div>
                    <div class="alert alert-success d-none" id="successMessageEval"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn btn-success" id="btnGuardarEvaluacion">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('btnGuardarEvaluacion').addEventListener('click', function() {
    const form = document.getElementById('formNuevaEvaluacion');
    const formData = new FormData(form);
    const btn = this;
    const errorDiv = document.getElementById('errorMessageEval');
    const successDiv = document.getElementById('successMessageEval');
    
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
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalNuevaEvaluacion'));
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

document.getElementById('modalNuevaEvaluacion').addEventListener('hidden.bs.modal', function () {
    document.getElementById('formNuevaEvaluacion').reset();
    document.getElementById('errorMessageEval').classList.add('d-none');
    document.getElementById('successMessageEval').classList.add('d-none');
});
</script>

<?php include '../includes/footer.php'; ?>

