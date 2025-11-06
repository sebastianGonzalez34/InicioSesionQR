<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar si está logueado
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in'])) {
    header("Location: index.php");
    exit;
}

// Obtener instancias necesarias desde el index.php (ya están cargadas)
// No necesitamos requerir los archivos aquí porque ya vienen del index.php
$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'];

// Usar las variables que vienen del index.php
$is_2fa_enabled = isset($is_2fa_enabled) ? $is_2fa_enabled : false;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema Seguro</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎉 ¡Bienvenido!</h1>
            <p>Sistema de Autenticación Segura</p>
        </div>
        
        <div class="form-container">
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($username, 0, 1)); ?>
                </div>
                <h2 class="user-name"><?php echo htmlspecialchars($username); ?></h2>
                <p class="user-email">Usuario autenticado</p>
            </div>
            
            <div class="alert alert-success">
                ✅ Sesión iniciada correctamente
            </div>
            
            <div style="text-align: center; margin-bottom: 20px;">
                <p><strong>Fecha de acceso:</strong> <?php echo date('d/m/Y H:i:s'); ?></p>
                <p><strong>IP:</strong> <?php echo $_SERVER['REMOTE_ADDR']; ?></p>
            </div>

            <!-- Sección 2FA -->
            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px 0;">
                <h3 style="text-align: center; margin-bottom: 15px;">🔒 Gestión de Autenticación 2FA</h3>
                
                <?php if ($is_2fa_enabled): ?>
                    <div class="alert alert-success">
                        ✅ Autenticación 2FA activada
                    </div>
                    <form action="index.php?action=disable_2fa" method="POST" style="text-align: center;">
                        <button type="submit" class="btn btn-danger">Desactivar 2FA</button>
                    </form>
                <?php else: ?>
                    <div class="alert" style="background: #fff3cd; color: #856404;">
                        ⚠️ Autenticación 2FA no activada
                    </div>
                    <div style="text-align: center;">
                        <a href="index.php?action=enable_2fa" class="btn btn-primary">Activar 2FA</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <form action="logout.php" method="POST">
                <button type="submit" class="btn btn-danger">Cerrar Sesión</button>
            </form>
        </div>
    </div>
</body>
</html>