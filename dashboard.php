<?php
/**
 * Dashboard Principal
 * Sistema de Inscripción y Evaluación
 * Escuela José María Velázquez Irazu
 */

// Incluir configuración y requerir autenticación
require_once 'config/session.php';
require_once 'config/database.php';

// Requerir que el usuario esté autenticado
Session::requireLogin();

// Obtener conexión a base de datos
$db = Database::getInstance()->getConnection();

// Obtener estadísticas del sistema
try {
    // Total de estudiantes
    $stmt = $db->query("SELECT COUNT(*) as total FROM estudiantes");
    $totalEstudiantes = $stmt->fetch()['total'];
    
    // Total de docentes
    $stmt = $db->query("SELECT COUNT(*) as total FROM docentes");
    $totalDocentes = $stmt->fetch()['total'];
    
    // Total de inscripciones activas
    $stmt = $db->query("SELECT COUNT(*) as total FROM inscripciones WHERE estado = 'Activo'");
    $totalInscripciones = $stmt->fetch()['total'];
    
    // Total de evaluaciones realizadas
    $stmt = $db->query("SELECT COUNT(*) as total FROM evaluaciones");
    $totalEvaluaciones = $stmt->fetch()['total'];
    
    // Inscripciones recientes
    $stmt = $db->query("
        SELECT 
            i.id_inscripcion,
            CONCAT(e.nombres, ' ', e.apellidos) as estudiante,
            n.nombre_nivel,
            p.nombre_periodo,
            i.fecha_inscripcion,
            i.estado
        FROM inscripciones i
        INNER JOIN estudiantes e ON i.id_estudiante = e.id_estudiante
        INNER JOIN niveles n ON e.id_nivel = n.id_nivel
        INNER JOIN periodos p ON i.id_periodo = p.id_periodo
        ORDER BY i.fecha_inscripcion DESC
        LIMIT 5
    ");
    $inscripcionesRecientes = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $totalEstudiantes = 0;
    $totalDocentes = 0;
    $totalInscripciones = 0;
    $totalEvaluaciones = 0;
    $inscripcionesRecientes = [];
    error_log("Error obteniendo estadísticas: " . $e->getMessage());
}

// Incluir header
include 'includes/header.php';
?>

<!-- Área de contenido principal -->
<div class="content-area">
    <!-- Mensaje de bienvenida -->
    <div class="card">
        <div class="card-body">
            <h4>
                <i class="fas fa-home"></i> 
                Bienvenido, <?php echo htmlspecialchars(Session::getUserFullName()); ?>
            </h4>
            <p class="text-muted mb-0">
                Rol: <strong><?php echo htmlspecialchars(Session::getUserRole()); ?></strong>
            </p>
        </div>
    </div>
    
    <!-- Tarjetas de estadísticas -->
    <div class="stats-grid">
        <!-- Estudiantes -->
        <div class="stat-card">
            <div class="stat-icon primary">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $totalEstudiantes; ?></h3>
                <p>Estudiantes Registrados</p>
            </div>
        </div>
        
        <!-- Docentes -->
        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $totalDocentes; ?></h3>
                <p>Docentes Activos</p>
            </div>
        </div>
        
        <!-- Inscripciones -->
        <div class="stat-card">
            <div class="stat-icon warning">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $totalInscripciones; ?></h3>
                <p>Inscripciones Activas</p>
            </div>
        </div>
        
        <!-- Evaluaciones -->
        <div class="stat-card">
            <div class="stat-icon info">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $totalEvaluaciones; ?></h3>
                <p>Evaluaciones Realizadas</p>
            </div>
        </div>
    </div>
    
    <!-- Inscripciones recientes -->
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-history"></i> Inscripciones Recientes</h5>
        </div>
        <div class="card-body">
            <?php if (count($inscripcionesRecientes) > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Estudiante</th>
                                <th>Nivel</th>
                                <th>Periodo</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inscripcionesRecientes as $inscripcion): ?>
                                <tr>
                                    <td><?php echo $inscripcion['id_inscripcion']; ?></td>
                                    <td><?php echo htmlspecialchars($inscripcion['estudiante']); ?></td>
                                    <td><?php echo htmlspecialchars($inscripcion['nombre_nivel']); ?></td>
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
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted text-center mb-0">No hay inscripciones registradas.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// Incluir footer
include 'includes/footer.php';
?>

