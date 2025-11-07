<?php
/**
 * Página de inicio de sesión
 * Sistema de Inscripción y Evaluación
 * Escuela José María Velázquez Irazu
 */

// Incluir configuración de sesión y autenticación
require_once 'config/session.php';
require_once 'classes/Auth.php';

// Si ya está autenticado, redirigir al dashboard
if (Session::isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

// Variables para mensajes
$error = '';
$success = '';

// Procesar formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obtener y sanitizar datos del formulario
    $username = Auth::sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validar que los campos no estén vacíos
    if (empty($username) || empty($password)) {
        $error = 'Por favor, complete todos los campos.';
    } else {
        // Intentar autenticar
        $auth = new Auth();
        $user = $auth->login($username, $password);
        
        if ($user) {
            // Login exitoso - iniciar sesión
            Session::login($user);
            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}

// Verificar si hay mensaje de logout
if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $success = 'Sesión cerrada exitosamente.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Evaluación</title>
    
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Contenedor principal de login -->
    <div class="login-page">
        <div class="login-container">
            <!-- Header con logo y título -->
            <div class="login-header">
                <i class="fas fa-graduation-cap"></i>
                <h2>Sistema de Evaluación</h2>
                <p>Escuela José María Velázquez Irazu</p>
            </div>
            
            <!-- Cuerpo del formulario -->
            <div class="login-body">
                <?php if (!empty($error)): ?>
                    <!-- Mensaje de error -->
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <!-- Mensaje de éxito -->
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Formulario de login -->
                <form method="POST" action="login.php">
                    <!-- Campo de usuario -->
                    <div class="form-group">
                        <label for="username" class="form-label">
                            <i class="fas fa-user"></i> Usuario
                        </label>
                        <div class="input-icon">
                            <i class="fas fa-user"></i>
                            <input 
                                type="text" 
                                id="username" 
                                name="username" 
                                class="form-control" 
                                placeholder="Ingrese su usuario"
                                required
                                autofocus
                                value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                            >
                        </div>
                    </div>
                    
                    <!-- Campo de contraseña -->
                    <div class="form-group">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock"></i> Contraseña
                        </label>
                        <div class="input-icon">
                            <i class="fas fa-lock"></i>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                class="form-control" 
                                placeholder="Ingrese su contraseña"
                                required
                            >
                        </div>
                    </div>
                    
                    <!-- Botón de submit -->
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

