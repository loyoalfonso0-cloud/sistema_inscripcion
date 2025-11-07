<?php
/**
 * Listado de Estudiantes
 * Sistema de Inscripción y Evaluación
 */

// Incluir configuración y requerir autenticación
require_once '../config/session.php';
require_once '../config/database.php';

// Requerir autenticación
Session::requireLogin();

// Definir título de página
$pageTitle = 'Gestión de Estudiantes';

// Obtener conexión a base de datos
$db = Database::getInstance()->getConnection();

// Procesar eliminación si se solicita
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    try {
        $id = (int)$_GET['id'];
        $stmt = $db->prepare("DELETE FROM estudiantes WHERE id_estudiante = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $_SESSION['message'] = 'Estudiante eliminado exitosamente.';
        $_SESSION['message_type'] = 'success';
    } catch (PDOException $e) {
        $_SESSION['message'] = 'Error al eliminar estudiante: ' . $e->getMessage();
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
    $stmt = $db->query("SELECT COUNT(*) as total FROM estudiantes");
    $total_registros = $stmt->fetch()['total'];
    $total_paginas = ceil($total_registros / $registros_por_pagina);
} catch (PDOException $e) {
    $total_registros = 0;
    $total_paginas = 0;
}

// Obtener lista de estudiantes con información de nivel (paginada)
try {
    $sql = "
        SELECT 
            e.*,
            n.nombre_nivel
        FROM estudiantes e
        INNER JOIN niveles n ON e.id_nivel = n.id_nivel
        ORDER BY e.apellidos, e.nombres
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':limit', $registros_por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $estudiantes = $stmt->fetchAll();
} catch (PDOException $e) {
    $estudiantes = [];
    $error = "Error al obtener estudiantes: " . $e->getMessage();
}

// Incluir header
include '../includes/header.php';
?>

<!-- Área de contenido -->
<div class="content-area">
    <!-- Mensajes -->
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show">
            <?php 
            echo htmlspecialchars($_SESSION['message']); 
            unset($_SESSION['message']);
            unset($_SESSION['message_type']);
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <!-- Tarjeta principal -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5><i class="fas fa-user-graduate"></i> Lista de Estudiantes</h5>
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoEstudiante">
                <i class="fas fa-plus"></i> Nuevo Estudiante
            </button>
        </div>
        
        <div class="card-body">
            <?php if (count($estudiantes) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombres</th>
                                <th>Apellidos</th>
                                <th>Fecha Nac.</th>
                                <th>Género</th>
                                <th>Nivel</th>
                                <th>Representante</th>
                                <th>Teléfono</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($estudiantes as $estudiante): ?>
                                <tr>
                                    <td><?php echo $estudiante['id_estudiante']; ?></td>
                                    <td><?php echo htmlspecialchars($estudiante['nombres']); ?></td>
                                    <td><?php echo htmlspecialchars($estudiante['apellidos']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($estudiante['fecha_nacimiento'])); ?></td>
                                    <td>
                                        <span class="badge badge-info">
                                            <?php echo htmlspecialchars($estudiante['genero']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($estudiante['nombre_nivel']); ?></td>
                                    <td><?php echo htmlspecialchars($estudiante['representante']); ?></td>
                                    <td><?php echo htmlspecialchars($estudiante['telefono_representante']); ?></td>
                                    <td>
                                        <a href="editar.php?id=<?php echo $estudiante['id_estudiante']; ?>" 
                                           class="btn btn-warning btn-sm" 
                                           title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="index.php?action=delete&id=<?php echo $estudiante['id_estudiante']; ?>" 
                                           class="btn btn-danger btn-sm btn-delete" 
                                           title="Eliminar">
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
                            <!-- Botón anterior -->
                            <li class="page-item <?php echo $pagina_actual <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $pagina_actual - 1; ?>">
                                    <i class="fas fa-chevron-left"></i> Anterior
                                </a>
                            </li>
                            
                            <!-- Números de página -->
                            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                                <?php if ($i == 1 || $i == $total_paginas || abs($i - $pagina_actual) <= 2): ?>
                                    <li class="page-item <?php echo $i == $pagina_actual ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php elseif (abs($i - $pagina_actual) == 3): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <!-- Botón siguiente -->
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
                <p class="text-center text-muted">No hay estudiantes registrados.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Nuevo Estudiante -->
<div class="modal fade" id="modalNuevoEstudiante" tabindex="-1" aria-labelledby="modalNuevoEstudianteLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalNuevoEstudianteLabel">
                    <i class="fas fa-user-plus"></i> Nuevo Estudiante
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevoEstudiante">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="nombres" class="form-label">Nombres *</label>
                            <input type="text" class="form-control" id="nombres" name="nombres" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="apellidos" class="form-label">Apellidos *</label>
                            <input type="text" class="form-control" id="apellidos" name="apellidos" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fecha_nacimiento" class="form-label">Fecha de Nacimiento *</label>
                            <input type="date" class="form-control" id="fecha_nacimiento" name="fecha_nacimiento" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="genero" class="form-label">Género *</label>
                            <select class="form-control" id="genero" name="genero" required>
                                <option value="">Seleccione...</option>
                                <option value="Masculino">Masculino</option>
                                <option value="Femenino">Femenino</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="id_nivel" class="form-label">Nivel Educativo *</label>
                            <select class="form-control" id="id_nivel" name="id_nivel" required>
                                <option value="">Seleccione un nivel...</option>
                                <?php
                                try {
                                    $stmt = $db->query("SELECT id_nivel, nombre_nivel FROM niveles ORDER BY nombre_nivel");
                                    while ($nivel = $stmt->fetch()) {
                                        echo '<option value="' . $nivel['id_nivel'] . '">' . htmlspecialchars($nivel['nombre_nivel']) . '</option>';
                                    }
                                } catch (PDOException $e) {
                                    echo '<option value="">Error al cargar niveles</option>';
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="representante" class="form-label">Nombre del Representante *</label>
                            <input type="text" class="form-control" id="representante" name="representante" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="telefono_representante" class="form-label">Teléfono del Representante *</label>
                            <input type="tel" class="form-control" id="telefono_representante" name="telefono_representante" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="direccion" class="form-label">Dirección</label>
                            <textarea class="form-control" id="direccion" name="direccion" rows="2"></textarea>
                        </div>
                    </div>
                    
                    <div class="alert alert-danger d-none" id="errorMessage"></div>
                    <div class="alert alert-success d-none" id="successMessage"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn btn-success" id="btnGuardarEstudiante">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Manejar envío del formulario con AJAX
document.getElementById('btnGuardarEstudiante').addEventListener('click', function() {
    const form = document.getElementById('formNuevoEstudiante');
    const formData = new FormData(form);
    const btn = this;
    const errorDiv = document.getElementById('errorMessage');
    const successDiv = document.getElementById('successMessage');
    
    // Validar formulario
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    // Deshabilitar botón
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
    
    // Ocultar mensajes previos
    errorDiv.classList.add('d-none');
    successDiv.classList.add('d-none');
    
    // Enviar datos con AJAX
    fetch('ajax_crear.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mostrar mensaje de éxito
            successDiv.textContent = data.message;
            successDiv.classList.remove('d-none');
            
            // Agregar nueva fila a la tabla
            const tbody = document.querySelector('.table tbody');
            if (tbody) {
                const newRow = crearFilaEstudiante(data.estudiante);
                tbody.insertAdjacentHTML('afterbegin', newRow);
                
                // Resaltar nueva fila
                const firstRow = tbody.querySelector('tr:first-child');
                firstRow.style.backgroundColor = '#d5f4e6';
                setTimeout(() => {
                    firstRow.style.backgroundColor = '';
                }, 2000);
            }
            
            // Cerrar modal después de 1 segundo
            setTimeout(() => {
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalNuevoEstudiante'));
                modal.hide();
                form.reset();
                successDiv.classList.add('d-none');
                
                // Recargar página para actualizar contadores
                location.reload();
            }, 1000);
        } else {
            // Mostrar error
            errorDiv.textContent = data.message;
            errorDiv.classList.remove('d-none');
        }
    })
    .catch(error => {
        errorDiv.textContent = 'Error de conexión: ' + error.message;
        errorDiv.classList.remove('d-none');
    })
    .finally(() => {
        // Rehabilitar botón
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Guardar';
    });
});

// Función para crear HTML de nueva fila
function crearFilaEstudiante(estudiante) {
    const fechaNac = new Date(estudiante.fecha_nacimiento);
    const fechaFormateada = fechaNac.toLocaleDateString('es-ES');
    
    return `
        <tr>
            <td>${estudiante.id_estudiante}</td>
            <td>${estudiante.nombres}</td>
            <td>${estudiante.apellidos}</td>
            <td>${fechaFormateada}</td>
            <td>
                <span class="badge badge-info">${estudiante.genero}</span>
            </td>
            <td>${estudiante.nombre_nivel}</td>
            <td>${estudiante.representante}</td>
            <td>${estudiante.telefono_representante}</td>
            <td>
                <a href="editar.php?id=${estudiante.id_estudiante}" 
                   class="btn btn-warning btn-sm" 
                   title="Editar">
                    <i class="fas fa-edit"></i>
                </a>
                <a href="index.php?action=delete&id=${estudiante.id_estudiante}" 
                   class="btn btn-danger btn-sm btn-delete" 
                   title="Eliminar">
                    <i class="fas fa-trash"></i>
                </a>
            </td>
        </tr>
    `;
}

// Limpiar formulario al cerrar modal
document.getElementById('modalNuevoEstudiante').addEventListener('hidden.bs.modal', function () {
    document.getElementById('formNuevoEstudiante').reset();
    document.getElementById('errorMessage').classList.add('d-none');
    document.getElementById('successMessage').classList.add('d-none');
});
</script>

<?php
// Incluir footer
include '../includes/footer.php';
?>

