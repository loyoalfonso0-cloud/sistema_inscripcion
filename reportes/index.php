<?php
/**
 * Módulo de Reportes
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Reportes y Consultas';
$db = Database::getInstance()->getConnection();

// Obtener datos para filtros
try {
    $niveles = $db->query("SELECT id_nivel, nombre_nivel FROM niveles ORDER BY nombre_nivel")->fetchAll();
    $periodos = $db->query("SELECT id_periodo, nombre_periodo FROM periodos ORDER BY fecha_inicio DESC")->fetchAll();
} catch (PDOException $e) {
    $niveles = [];
    $periodos = [];
}

include '../includes/header.php';
?>

<div class="content-area">
    <div class="card mb-4">
        <div class="card-header">
            <h5><i class="fas fa-file-pdf"></i> Reportes del Sistema</h5>
        </div>
        <div class="card-body">
            <p>Seleccione el tipo de reporte que desea generar:</p>
            
            <div class="row">
                <!-- Reporte de Estudiantes -->
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6><i class="fas fa-user-graduate text-primary"></i> Reporte de Estudiantes</h6>
                            <p class="small text-muted">Lista completa de estudiantes por nivel</p>
                            <form action="reporte_estudiantes.php" method="GET" target="_blank">
                                <div class="mb-2">
                                    <select name="nivel" class="form-control form-control-sm">
                                        <option value="">Todos los niveles</option>
                                        <?php foreach ($niveles as $nivel): ?>
                                            <option value="<?php echo $nivel['id_nivel']; ?>">
                                                <?php echo htmlspecialchars($nivel['nombre_nivel']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="fas fa-download"></i> Generar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Reporte de Evaluaciones -->
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6><i class="fas fa-chart-line text-success"></i> Reporte de Evaluaciones</h6>
                            <p class="small text-muted">Evaluaciones por estudiante y periodo</p>
                            <form action="reporte_evaluaciones.php" method="GET" target="_blank">
                                <div class="mb-2">
                                    <select name="periodo" class="form-control form-control-sm" required>
                                        <option value="">Seleccione periodo</option>
                                        <?php foreach ($periodos as $periodo): ?>
                                            <option value="<?php echo $periodo['id_periodo']; ?>">
                                                <?php echo htmlspecialchars($periodo['nombre_periodo']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="fas fa-download"></i> Generar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Reporte de Inscripciones -->
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6><i class="fas fa-clipboard-list text-warning"></i> Reporte de Inscripciones</h6>
                            <p class="small text-muted">Inscripciones por periodo académico</p>
                            <form action="reporte_inscripciones.php" method="GET" target="_blank">
                                <div class="mb-2">
                                    <select name="periodo" class="form-control form-control-sm" required>
                                        <option value="">Seleccione periodo</option>
                                        <?php foreach ($periodos as $periodo): ?>
                                            <option value="<?php echo $periodo['id_periodo']; ?>">
                                                <?php echo htmlspecialchars($periodo['nombre_periodo']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-warning btn-sm">
                                    <i class="fas fa-download"></i> Generar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Reporte por Estudiante -->
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6><i class="fas fa-file-alt text-info"></i> Boleta por Estudiante</h6>
                            <p class="small text-muted">Informe detallado de un estudiante</p>
                            <a href="boleta_estudiante.php" class="btn btn-info btn-sm">
                                <i class="fas fa-search"></i> Buscar Estudiante
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Estadísticas Rápidas -->
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-chart-bar"></i> Estadísticas Generales</h5>
        </div>
        <div class="card-body">
            <?php
            try {
                // Estadísticas por nivel
                $sql = "SELECT 
                            n.nombre_nivel,
                            COUNT(DISTINCT e.id_estudiante) as total_estudiantes,
                            COUNT(DISTINCT d.id_docente) as total_docentes
                        FROM niveles n
                        LEFT JOIN estudiantes e ON n.id_nivel = e.id_nivel
                        LEFT JOIN docentes d ON n.id_nivel = d.id_nivel
                        GROUP BY n.id_nivel
                        ORDER BY n.nombre_nivel";
                $stats = $db->query($sql)->fetchAll();
            } catch (PDOException $e) {
                $stats = [];
            }
            ?>
            
            <?php if (count($stats) > 0): ?>
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Nivel</th>
                            <th>Estudiantes</th>
                            <th>Docentes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats as $stat): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($stat['nombre_nivel']); ?></td>
                                <td>
                                    <span class="badge badge-primary">
                                        <?php echo $stat['total_estudiantes']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-success">
                                        <?php echo $stat['total_docentes']; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

