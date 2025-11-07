<?php
/**
 * Listado de Inscripciones
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Gestión de Inscripciones';
$db = Database::getInstance()->getConnection();

// Procesar eliminación
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    try {
        $id = (int)$_GET['id'];
        $stmt = $db->prepare("DELETE FROM inscripciones WHERE id_inscripcion = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $_SESSION['message'] = 'Inscripción eliminada exitosamente.';
        $_SESSION['message_type'] = 'success';
    } catch (PDOException $e) {
        $_SESSION['message'] = 'Error al eliminar inscripción: ' . $e->getMessage();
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
    $stmt = $db->query("SELECT COUNT(*) as total FROM inscripciones");
    $total_registros = $stmt->fetch()['total'];
    $total_paginas = ceil($total_registros / $registros_por_pagina);
} catch (PDOException $e) {
    $total_registros = 0;
    $total_paginas = 0;
}

// Obtener lista de inscripciones (paginada)
try {
    $sql = "SELECT 
                i.*,
                CONCAT(e.nombres, ' ', e.apellidos) as estudiante,
                n.nombre_nivel,
                p.nombre_periodo
            FROM inscripciones i
            INNER JOIN estudiantes e ON i.id_estudiante = e.id_estudiante
            INNER JOIN niveles n ON e.id_nivel = n.id_nivel
            INNER JOIN periodos p ON i.id_periodo = p.id_periodo
            ORDER BY i.fecha_inscripcion DESC
            LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':limit', $registros_por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $inscripciones = $stmt->fetchAll();
} catch (PDOException $e) {
    $inscripciones = [];
    $error = "Error al obtener inscripciones: " . $e->getMessage();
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
            <h5><i class="fas fa-clipboard-list"></i> Lista de Inscripciones</h5>
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevaInscripcion">
                <i class="fas fa-plus"></i> Nueva Inscripción
            </button>
        </div>
        
        <div class="card-body">
            <?php if (count($inscripciones) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Estudiante</th>
                                <th>Nivel</th>
                                <th>Periodo</th>
                                <th>Fecha Inscripción</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inscripciones as $inscripcion): ?>
                                <tr>
                                    <td><?php echo $inscripcion['id_inscripcion']; ?></td>
                                    <td><?php echo htmlspecialchars($inscripcion['estudiante']); ?></td>
                                    <td>
                                        <span class="badge badge-info">
                                            <?php echo htmlspecialchars($inscripcion['nombre_nivel']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($inscripcion['nombre_periodo']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($inscripcion['fecha_inscripcion'])); ?></td>
                                    <td>
                                        <?php
                                        $badgeClass = 'badge-info';
                                        if ($inscripcion['estado'] === 'Activo') $badgeClass = 'badge-success';
                                        if ($inscripcion['estado'] === 'Retirado') $badgeClass = 'badge-danger';
                                        if ($inscripcion['estado'] === 'Finalizado') $badgeClass = 'badge-warning';
                                        ?>
                                        <span class="badge <?php echo $badgeClass; ?>">
                                            <?php echo $inscripcion['estado']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="editar.php?id=<?php echo $inscripcion['id_inscripcion']; ?>" 
                                           class="btn btn-warning btn-sm" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="index.php?action=delete&id=<?php echo $inscripcion['id_inscripcion']; ?>" 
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
                <p class="text-center text-muted">No hay inscripciones registradas.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Nueva Inscripción -->
<div class="modal fade" id="modalNuevaInscripcion" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus"></i> Nueva Inscripción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevaInscripcion">
                    <div class="mb-3">
                        <label for="id_estudiante_ins" class="form-label">Estudiante *</label>
                        <select class="form-control" id="id_estudiante_ins" name="id_estudiante" required>
                            <option value="">Seleccione un estudiante...</option>
                            <?php
                            try {
                                $stmt = $db->query("SELECT id_estudiante, nombres, apellidos FROM estudiantes ORDER BY apellidos, nombres");
                                while ($est = $stmt->fetch()) {
                                    echo '<option value="' . $est['id_estudiante'] . '">' . 
                                         htmlspecialchars($est['apellidos'] . ', ' . $est['nombres']) . '</option>';
                                }
                            } catch (PDOException $e) {}
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="id_periodo_ins" class="form-label">Periodo Académico *</label>
                        <select class="form-control" id="id_periodo_ins" name="id_periodo" required>
                            <option value="">Seleccione un periodo...</option>
                            <?php
                            try {
                                $stmt = $db->query("SELECT id_periodo, nombre_periodo FROM periodos ORDER BY fecha_inicio DESC");
                                while ($per = $stmt->fetch()) {
                                    echo '<option value="' . $per['id_periodo'] . '">' . 
                                         htmlspecialchars($per['nombre_periodo']) . '</option>';
                                }
                            } catch (PDOException $e) {}
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="estado_ins" class="form-label">Estado *</label>
                        <select class="form-control" id="estado_ins" name="estado" required>
                            <option value="">Seleccione...</option>
                            <option value="Activo">Activo</option>
                            <option value="Retirado">Retirado</option>
                            <option value="Finalizado">Finalizado</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="notas_ins" class="form-label">Notas Adicionales</label>
                        <textarea class="form-control" id="notas_ins" name="notas" rows="3"></textarea>
                    </div>
                    <div class="alert alert-danger d-none" id="errorMessageIns"></div>
                    <div class="alert alert-success d-none" id="successMessageIns"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn btn-success" id="btnGuardarInscripcion">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('btnGuardarInscripcion').addEventListener('click', function() {
    const form = document.getElementById('formNuevaInscripcion');
    const formData = new FormData(form);
    const btn = this;
    const errorDiv = document.getElementById('errorMessageIns');
    const successDiv = document.getElementById('successMessageIns');
    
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
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalNuevaInscripcion'));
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

document.getElementById('modalNuevaInscripcion').addEventListener('hidden.bs.modal', function () {
    document.getElementById('formNuevaInscripcion').reset();
    document.getElementById('errorMessageIns').classList.add('d-none');
    document.getElementById('successMessageIns').classList.add('d-none');
});
</script>

<?php include '../includes/footer.php'; ?>

