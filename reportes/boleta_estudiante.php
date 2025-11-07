<?php
/**
 * Boleta Individual de Estudiante
 * Sistema de Inscripción y Evaluación
 */

require_once '../config/session.php';
require_once '../config/database.php';

Session::requireLogin();

$pageTitle = 'Boleta de Estudiante';
$db = Database::getInstance()->getConnection();

$estudiante_data = null;
$evaluaciones = [];
$inscripcion_data = null;

// Si se recibió un ID de estudiante e inscripción
if (isset($_GET['estudiante']) && isset($_GET['inscripcion'])) {
    $id_estudiante = (int)$_GET['estudiante'];
    $id_inscripcion = (int)$_GET['inscripcion'];
    
    try {
        // Obtener datos del estudiante y su inscripción
        $sql = "SELECT 
                    e.*,
                    n.nombre_nivel,
                    i.id_inscripcion,
                    i.fecha_inscripcion,
                    i.estado as estado_inscripcion,
                    p.nombre_periodo,
                    p.fecha_inicio,
                    p.fecha_fin
                FROM estudiantes e
                INNER JOIN niveles n ON e.id_nivel = n.id_nivel
                INNER JOIN inscripciones i ON e.id_estudiante = i.id_estudiante
                INNER JOIN periodos p ON i.id_periodo = p.id_periodo
                WHERE e.id_estudiante = :id_estudiante AND i.id_inscripcion = :id_inscripcion";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id_estudiante', $id_estudiante, PDO::PARAM_INT);
        $stmt->bindParam(':id_inscripcion', $id_inscripcion, PDO::PARAM_INT);
        $stmt->execute();
        $estudiante_data = $stmt->fetch();
        
        if ($estudiante_data) {
            // Obtener evaluaciones del estudiante para esta inscripción
            $sql = "SELECT 
                        ev.*,
                        ind.descripcion as indicador_descripcion,
                        ind.categoria
                    FROM evaluaciones ev
                    INNER JOIN indicadores ind ON ev.id_indicador = ind.id_indicador
                    WHERE ev.id_inscripcion = :id_inscripcion
                    ORDER BY ind.categoria, ind.descripcion";
            
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':id_inscripcion', $id_inscripcion, PDO::PARAM_INT);
            $stmt->execute();
            $evaluaciones = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        $error = "Error al obtener datos: " . $e->getMessage();
    }
}

// Si no se recibió ID, mostrar formulario de búsqueda
if (!$estudiante_data) {
    // Obtener lista de estudiantes con inscripciones
    try {
        $sql = "SELECT 
                    e.id_estudiante,
                    CONCAT(e.nombres, ' ', e.apellidos) as nombre_completo,
                    n.nombre_nivel,
                    i.id_inscripcion,
                    p.nombre_periodo
                FROM estudiantes e
                INNER JOIN niveles n ON e.id_nivel = n.id_nivel
                INNER JOIN inscripciones i ON e.id_estudiante = i.id_estudiante
                INNER JOIN periodos p ON i.id_periodo = p.id_periodo
                ORDER BY e.apellidos, e.nombres, p.fecha_inicio DESC";
        $stmt = $db->query($sql);
        $estudiantes = $stmt->fetchAll();
    } catch (PDOException $e) {
        $estudiantes = [];
    }
    
    include '../includes/header.php';
    ?>
    
    <div class="content-area">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="index.php">Reportes</a></li>
                <li class="breadcrumb-item active">Boleta de Estudiante</li>
            </ol>
        </nav>
        
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-search"></i> Buscar Estudiante</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="boleta_estudiante.php">
                    <div class="mb-3">
                        <label for="inscripcion_select" class="form-label">
                            Seleccione estudiante e inscripción:
                        </label>
                        <select class="form-control" id="inscripcion_select" name="inscripcion_temp" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($estudiantes as $est): ?>
                                <option value="<?php echo $est['id_estudiante']; ?>|<?php echo $est['id_inscripcion']; ?>">
                                    <?php echo htmlspecialchars($est['nombre_completo']); ?> - 
                                    <?php echo htmlspecialchars($est['nombre_nivel']); ?> - 
                                    <?php echo htmlspecialchars($est['nombre_periodo']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" onclick="splitValue(event)">
                        <i class="fas fa-file-alt"></i> Ver Boleta
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </form>
                
                <script>
                function splitValue(e) {
                    e.preventDefault();
                    const select = document.getElementById('inscripcion_select');
                    const value = select.value;
                    if (value) {
                        const [estudiante, inscripcion] = value.split('|');
                        window.location.href = `boleta_estudiante.php?estudiante=${estudiante}&inscripcion=${inscripcion}`;
                    }
                }
                </script>
            </div>
        </div>
    </div>
    
    <?php
    include '../includes/footer.php';
    exit();
}

// Si hay datos, mostrar la boleta
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boleta de Evaluación - <?php echo htmlspecialchars($estudiante_data['nombres'] . ' ' . $estudiante_data['apellidos']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @media print {
            .no-print { display: none; }
        }
        body { background: #fff; }
        .boleta-header {
            text-align: center;
            border-bottom: 3px solid #2c3e50;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .info-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container my-4">
        <!-- Botones de acción -->
        <div class="no-print mb-3">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Imprimir
            </button>
            <a href="boleta_estudiante.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
        
        <!-- Encabezado de la boleta -->
        <div class="boleta-header">
            <h2>Escuela José María Velázquez Irazu</h2>
            <h4>Boleta de Evaluación por Indicadores</h4>
            <p class="mb-0"><?php echo htmlspecialchars($estudiante_data['nombre_periodo']); ?></p>
        </div>
        
        <!-- Información del estudiante -->
        <div class="info-section">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Estudiante:</strong> <?php echo htmlspecialchars($estudiante_data['nombres'] . ' ' . $estudiante_data['apellidos']); ?></p>
                    <p><strong>Fecha de Nacimiento:</strong> <?php echo date('d/m/Y', strtotime($estudiante_data['fecha_nacimiento'])); ?></p>
                    <p><strong>Género:</strong> <?php echo htmlspecialchars($estudiante_data['genero']); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Nivel:</strong> <?php echo htmlspecialchars($estudiante_data['nombre_nivel']); ?></p>
                    <p><strong>Representante:</strong> <?php echo htmlspecialchars($estudiante_data['representante']); ?></p>
                    <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($estudiante_data['telefono_representante']); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Evaluaciones -->
        <h5 class="mb-3">Evaluación por Indicadores de Desarrollo</h5>
        
        <?php if (count($evaluaciones) > 0): ?>
            <?php
            // Agrupar evaluaciones por categoría
            $evaluaciones_agrupadas = [];
            foreach ($evaluaciones as $ev) {
                $evaluaciones_agrupadas[$ev['categoria']][] = $ev;
            }
            ?>
            
            <?php foreach ($evaluaciones_agrupadas as $categoria => $evals): ?>
                <h6 class="mt-4 mb-3" style="color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 5px;">
                    <?php echo htmlspecialchars($categoria); ?>
                </h6>
                
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50%;">Indicador</th>
                            <th style="width: 20%;">Valoración</th>
                            <th style="width: 30%;">Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($evals as $ev): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ev['indicador_descripcion']); ?></td>
                                <td class="text-center">
                                    <?php
                                    $icon = '';
                                    $color = '';
                                    if ($ev['valoracion'] === 'Logrado') {
                                        $icon = '✓';
                                        $color = '#27ae60';
                                    } elseif ($ev['valoracion'] === 'En proceso') {
                                        $icon = '⏳';
                                        $color = '#f39c12';
                                    } else {
                                        $icon = '✗';
                                        $color = '#e74c3c';
                                    }
                                    ?>
                                    <strong style="color: <?php echo $color; ?>;">
                                        <?php echo $icon . ' ' . $ev['valoracion']; ?>
                                    </strong>
                                </td>
                                <td><small><?php echo htmlspecialchars($ev['observaciones']); ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
            
            <!-- Leyenda -->
            <div class="mt-4 p-3" style="background: #f8f9fa; border-radius: 8px;">
                <h6>Leyenda de Valoración:</h6>
                <ul>
                    <li><strong style="color: #27ae60;">✓ Logrado:</strong> El estudiante domina completamente la habilidad</li>
                    <li><strong style="color: #f39c12;">⏳ En proceso:</strong> El estudiante está desarrollando la habilidad</li>
                    <li><strong style="color: #e74c3c;">✗ No logrado:</strong> El estudiante aún no ha desarrollado la habilidad</li>
                </ul>
            </div>
            
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                No hay evaluaciones registradas para este estudiante en el periodo seleccionado.
            </div>
        <?php endif; ?>
        
        <!-- Pie de página -->
        <div class="mt-5 pt-4" style="border-top: 1px solid #ddd;">
            <div class="row">
                <div class="col-6 text-center">
                    <div style="border-top: 1px solid #000; width: 60%; margin: 0 auto; padding-top: 5px;">
                        Firma del Docente
                    </div>
                </div>
                <div class="col-6 text-center">
                    <div style="border-top: 1px solid #000; width: 60%; margin: 0 auto; padding-top: 5px;">
                        Firma del Representante
                    </div>
                </div>
            </div>
            <p class="text-center mt-4 text-muted">
                <small>Fecha de emisión: <?php echo date('d/m/Y'); ?></small>
            </p>
        </div>
    </div>
</body>
</html>

