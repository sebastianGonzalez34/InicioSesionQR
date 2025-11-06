<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || !isset($_SESSION['temp_2fa_secret'])) {
    header("Location: index.php");
    exit;
}

// Las variables $secret y $qr_url deben venir del index.php
$secret = isset($secret_display) ? $secret_display : $_SESSION['temp_2fa_secret'];
$qr_url = isset($qr_url) ? $qr_url : '';

// Si no hay QR URL, generar una manualmente
if (empty($qr_url) && isset($_SESSION['temp_2fa_secret'])) {
    $username = $_SESSION['username'];
    $secret = $_SESSION['temp_2fa_secret'];
    $appName = "Sistema Seguro";
    $qr_data = "otpauth://totp/" . urlencode($appName) . ":" . urlencode($username) . "?secret=" . $secret . "&issuer=" . urlencode($appName);
    $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($qr_data);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activar 2FA - Sistema Seguro</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .qr-container {
            text-align: center;
            margin: 20px 0;
        }
        .qr-code {
            border: 2px solid #ddd;
            border-radius: 10px;
            padding: 10px;
            background: white;
            display: inline-block;
        }
        .secret-code {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            font-family: monospace;
            margin: 15px 0;
            border: 1px solid #dee2e6;
            text-align: center;
            font-size: 18px;
            letter-spacing: 2px;
        }
        .steps {
            text-align: left;
            margin: 20px 0;
            padding: 20px;
            background: #e7f3ff;
            border-radius: 10px;
            border-left: 4px solid #007bff;
        }
        .steps h3 {
            margin-top: 0;
            color: #0056b3;
        }
        .steps ol {
            padding-left: 20px;
        }
        .steps li {
            margin-bottom: 10px;
            line-height: 1.5;
        }
        .btn-container {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
        }
        .btn-secondary:hover {
            background: #545b62;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔒 Activar Autenticación de Dos Factores</h1>
            <p>Protege tu cuenta con un nivel adicional de seguridad</p>
        </div>
        
        <div class="form-container">
            <?php if (isset($_GET['error']) && $_GET['error'] == 1): ?>
                <div class="alert alert-error">
                    ❌ Código incorrecto. Por favor, intenta nuevamente.
                </div>
            <?php endif; ?>

            <div class="steps">
                <h3>📋 Pasos para activar 2FA:</h3>
                <ol>
                    <li><strong>Descarga Google Authenticator</strong> en tu teléfono desde la App Store o Google Play</li>
                    <li><strong>Escanea el código QR</strong> con la aplicación o ingresa el código secreto manualmente</li>
                    <li><strong>Ingresa el código de 6 dígitos</strong> generado por la aplicación</li>
                    <li><strong>¡Listo!</strong> Tu cuenta estará protegida con autenticación de dos factores</li>
                </ol>
            </div>

            <div class="qr-container">
                <h3>📷 Escanea este Código QR</h3>
                <div class="qr-code">
                    <?php if (!empty($qr_url)): ?>
                        <img src="<?php echo $qr_url; ?>" alt="Código QR para Google Authenticator" style="border-radius: 5px;">
                    <?php else: ?>
                        <div style="padding: 20px; color: #666;">
                            ❌ No se pudo generar el código QR
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="secret-code">
                    <strong>🔑 Código secreto (para ingreso manual):</strong><br>
                    <span style="font-size: 16px; font-weight: bold;"><?php echo chunk_split($secret, 4, ' '); ?></span>
                </div>
            </div>

            <form action="index.php?action=verify_2fa_setup" method="POST">
                <div class="form-group">
                    <label for="verification_code">Código de Verificación (6 dígitos):</label>
                    <input type="text" id="verification_code" name="verification_code" class="form-control" 
                           required maxlength="6" pattern="[0-9]{6}" placeholder="123456"
                           style="text-align: center; font-size: 18px; letter-spacing: 5px;">
                    <small style="color: #666;">Ingresa el código de 6 dígitos que aparece en Google Authenticator</small>
                </div>
                
                <div class="btn-container">
                    <button type="submit" class="btn btn-primary">Activar 2FA</button>
                    <a href="index.php?action=cancel_2fa" class="btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>