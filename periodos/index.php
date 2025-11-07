<?php
/**
 * Listado de Periodos Académicos
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Gestión de Periodos';
$db = Database::getInstance()->getConnection();

// Procesar eliminación
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    try {
        $id = (int)$_GET['id'];
        
        // Verificar si hay inscripciones
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM inscripciones WHERE id_periodo = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        
        if ($result['total'] > 0) {
            throw new Exception("No se puede eliminar el periodo porque tiene inscripciones asociadas.");
        }
        
        $stmt = $db->prepare("DELETE FROM periodos WHERE id_periodo = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $_SESSION['message'] = 'Periodo eliminado exitosamente.';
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
    $stmt = $db->query("SELECT COUNT(*) as total FROM periodos");
    $total_registros = $stmt->fetch()['total'];
    $total_paginas = ceil($total_registros / $registros_por_pagina);
} catch (PDOException $e) {
    $total_registros = 0;
    $total_paginas = 0;
}

// Obtener lista de periodos (paginada)
try {
    $sql = "SELECT 
                p.*,
                COUNT(i.id_inscripcion) as total_inscripciones
            FROM periodos p
            LEFT JOIN inscripciones i ON p.id_periodo = i.id_periodo
            GROUP BY p.id_periodo
            ORDER BY p.fecha_inicio DESC
            LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':limit', $registros_por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $periodos = $stmt->fetchAll();
} catch (PDOException $e) {
    $periodos = [];
    $error = "Error al obtener periodos: " . $e->getMessage();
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
            <h5><i class="fas fa-calendar-alt"></i> Lista de Periodos Académicos</h5>
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoPeriodo">
                <i class="fas fa-plus"></i> Nuevo Periodo
            </button>
        </div>
        
        <div class="card-body">
            <?php if (count($periodos) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre del Periodo</th>
                                <th>Fecha Inicio</th>
                                <th>Fecha Fin</th>
                                <th>Duración</th>
                                <th>Estado</th>
                                <th>Inscripciones</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($periodos as $periodo): ?>
                                <?php
                                // Calcular duración en días
                                $inicio = new DateTime($periodo['fecha_inicio']);
                                $fin = new DateTime($periodo['fecha_fin']);
                                $duracion = $inicio->diff($fin)->days;
                                ?>
                                <tr>
                                    <td><?php echo $periodo['id_periodo']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($periodo['nombre_periodo']); ?></strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($periodo['fecha_inicio'])); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($periodo['fecha_fin'])); ?></td>
                                    <td><?php echo $duracion; ?> días</td>
                                    <td>
                                        <?php if ($periodo['estado'] === 'Activo'): ?>
                                            <span class="badge badge-success">
                                                <i class="fas fa-check-circle"></i> Activo
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">
                                                <i class="fas fa-times-circle"></i> Finalizado
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-info">
                                            <i class="fas fa-users"></i> <?php echo $periodo['total_inscripciones']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="editar.php?id=<?php echo $periodo['id_periodo']; ?>" 
                                           class="btn btn-warning btn-sm" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($periodo['total_inscripciones'] == 0): ?>
                                            <a href="index.php?action=delete&id=<?php echo $periodo['id_periodo']; ?>" 
                                               class="btn btn-danger btn-sm btn-delete" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary btn-sm" disabled title="No se puede eliminar (tiene inscripciones)">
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
                <p class="text-center text-muted">No hay periodos registrados.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Nuevo Periodo -->
<div class="modal fade" id="modalNuevoPeriodo" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-calendar-plus"></i> Nuevo Periodo Académico</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevoPeriodo">
                    <div class="mb-3">
                        <label for="nombre_periodo" class="form-label">Nombre del Periodo *</label>
                        <input type="text" class="form-control" id="nombre_periodo" name="nombre_periodo" required>
                        <small class="text-muted">Ejemplo: Año Escolar 2024-2025</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fecha_inicio" class="form-label">Fecha de Inicio *</label>
                            <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="fecha_fin" class="form-label">Fecha de Fin *</label>
                            <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="estado_per" class="form-label">Estado *</label>
                        <select class="form-control" id="estado_per" name="estado" required>
                            <option value="">Seleccione...</option>
                            <option value="Activo">Activo</option>
                            <option value="Finalizado">Finalizado</option>
                        </select>
                    </div>
                    <div class="alert alert-danger d-none" id="errorMessagePer"></div>
                    <div class="alert alert-success d-none" id="successMessagePer"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn btn-success" id="btnGuardarPeriodo">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('btnGuardarPeriodo').addEventListener('click', function() {
    const form = document.getElementById('formNuevoPeriodo');
    const formData = new FormData(form);
    const btn = this;
    const errorDiv = document.getElementById('errorMessagePer');
    const successDiv = document.getElementById('successMessagePer');
    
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
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalNuevoPeriodo'));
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

document.getElementById('modalNuevoPeriodo').addEventListener('hidden.bs.modal', function () {
    document.getElementById('formNuevoPeriodo').reset();
    document.getElementById('errorMessagePer').classList.add('d-none');
    document.getElementById('successMessagePer').classList.add('d-none');
});
</script>

<?php include '../includes/footer.php'; ?>

