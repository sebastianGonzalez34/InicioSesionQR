<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || !isset($_SESSION['requires_2fa'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación 2FA - Sistema Seguro</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .auth-instructions {
            text-align: center;
            margin: 20px 0;
            padding: 20px;
            background: #fff3cd;
            border-radius: 10px;
            border: 1px solid #ffeaa7;
        }
        .code-input {
            text-align: center;
            font-size: 20px;
            letter-spacing: 10px;
            font-weight: bold;
        }
        .app-links {
            text-align: center;
            margin: 15px 0;
        }
        .app-links a {
            display: inline-block;
            margin: 0 10px;
            padding: 8px 15px;
            background: #f8f9fa;
            border-radius: 5px;
            text-decoration: none;
            color: #007bff;
            border: 1px solid #dee2e6;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔐 Verificación en Dos Pasos</h1>
            <p>Ingresa el código de tu aplicación authenticator</p>
        </div>
        
        <div class="form-container">
            <div class="auth-instructions">
                <h3>📱 Abre Google Authenticator</h3>
                <p>Ingresa el código de 6 dígitos que aparece en tu aplicación</p>
                
                <div class="app-links">
                    <small>¿No tienes la aplicación?</small><br>
                    <a href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank">
                        📥 Descargar para Android
                    </a>
                    <a href="https://apps.apple.com/us/app/google-authenticator/id388497605" target="_blank">
                        📥 Descargar para iOS
                    </a>
                </div>
            </div>

            <?php if (isset($_GET['error']) && $_GET['error'] == 1): ?>
                <div class="alert alert-error">
                    ❌ Código incorrecto. Intenta nuevamente.
                </div>
            <?php endif; ?>

            <form action="index.php?action=verify_2fa_login" method="POST">
                <div class="form-group">
                    <label for="auth_code">Código de Autenticación (6 dígitos):</label>
                    <input type="text" id="auth_code" name="auth_code" class="form-control code-input" 
                           required maxlength="6" pattern="[0-9]{6}" placeholder="000000"
                           style="text-align: center; font-size: 20px; letter-spacing: 10px;"
                           autocomplete="off" autofocus>
                    <small style="color: #666; text-align: center; display: block;">
                        El código cambia cada 30 segundos
                    </small>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    ✅ Verificar e Ingresar
                </button>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="logout.php" style="color: #666; text-decoration: none;">
                        ↩️ Cancelar e iniciar sesión nuevamente
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>