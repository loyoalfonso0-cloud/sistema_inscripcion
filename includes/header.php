<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Evaluación - Escuela José María Velázquez Irazu</title>
    
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="/sistema_inscripcion/assets/css/style.css">
</head>
<body>
    <!-- Contenedor principal -->
    <div class="wrapper">
        <!-- Sidebar -->
        <nav class="sidebar">
            <!-- Header del sidebar -->
            <div class="sidebar-header">
                <i class="fas fa-graduation-cap fa-2x mb-2"></i>
                <h3>Sistema Evaluación</h3>
                <p>J.M. Velázquez Irazu</p>
            </div>
            
            <!-- Menú de navegación -->
            <ul class="sidebar-menu">
                <li>
                    <a href="/sistema_inscripcion/dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <li>
                    <a href="/sistema_inscripcion/estudiantes/index.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'estudiantes') !== false ? 'active' : ''; ?>">
                        <i class="fas fa-user-graduate"></i>
                        <span>Estudiantes</span>
                    </a>
                </li>
                
                <li>
                    <a href="/sistema_inscripcion/docentes/index.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'docentes') !== false ? 'active' : ''; ?>">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <span>Docentes</span>
                    </a>
                </li>
                
                <li>
                    <a href="/sistema_inscripcion/niveles/index.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'niveles') !== false ? 'active' : ''; ?>">
                        <i class="fas fa-layer-group"></i>
                        <span>Niveles</span>
                    </a>
                </li>
                
                <li>
                    <a href="/sistema_inscripcion/periodos/index.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'periodos') !== false ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Periodos</span>
                    </a>
                </li>
                
                <li>
                    <a href="/sistema_inscripcion/inscripciones/index.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'inscripciones') !== false ? 'active' : ''; ?>">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Inscripciones</span>
                    </a>
                </li>
                
                <li>
                    <a href="/sistema_inscripcion/indicadores/index.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'indicadores') !== false ? 'active' : ''; ?>">
                        <i class="fas fa-list-check"></i>
                        <span>Indicadores</span>
                    </a>
                </li>
                
                <li>
                    <a href="/sistema_inscripcion/evaluaciones/index.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'evaluaciones') !== false ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i>
                        <span>Evaluaciones</span>
                    </a>
                </li>
                
                <li>
                    <a href="/sistema_inscripcion/reportes/index.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'reportes') !== false ? 'active' : ''; ?>">
                        <i class="fas fa-file-pdf"></i>
                        <span>Reportes</span>
                    </a>
                </li>
            </ul>
            
            <!-- Botón de cerrar sesión en el sidebar -->
            <div class="sidebar-footer">
                <a href="/sistema_inscripcion/logout.php" class="btn-logout-sidebar">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Salir</span>
                </a>
            </div>
        </nav>
        
        <!-- Contenido principal -->
        <div class="main-content">
            <!-- Navbar superior -->
            <nav class="top-navbar">
                <div class="navbar-left">
                    <h4><?php echo htmlspecialchars($pageTitle ?? 'Dashboard'); ?></h4>
                </div>
                
                <div class="navbar-right">
                    <!-- Información del usuario -->
                    <div class="user-info">
                        <div class="user-avatar">
                            <?php 
                            // Obtener iniciales del nombre
                            $nombres = explode(' ', Session::getUserFullName());
                            $iniciales = '';
                            foreach ($nombres as $nombre) {
                                if (!empty($nombre)) {
                                    $iniciales .= strtoupper($nombre[0]);
                                    if (strlen($iniciales) >= 2) break;
                                }
                            }
                            echo htmlspecialchars($iniciales);
                            ?>
                        </div>
                        <div>
                            <div style="font-weight: 600;">
                                <?php echo htmlspecialchars(Session::getUserFullName()); ?>
                            </div>
                            <small style="color: #7f8c8d;">
                                <?php echo htmlspecialchars(Session::getUserRole()); ?>
                            </small>
                        </div>
                    </div>
                </div>
            </nav>

