<?php
// Habilitar logging de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Incluir configuración de rutas
require_once 'config/Database.php';
require_once 'models/User.php';
require_once 'controllers/AuthController.php';

$database = new Database();
$db = $database->getConnection();
$authController = new AuthController($db);

// Verificar estado de Google Auth
if (!$authController->isGoogleAuthAvailable()) {
    error_log("⚠️ Google Authenticator no está disponible");
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

// Mostrar información de debug si hay parámetro debug
if (isset($_GET['debug'])) {
    echo "<pre>";
    echo "=== DEBUG INFO ===\n";
    echo "Action: " . $action . "\n";
    echo "Google Auth Available: " . ($authController->isGoogleAuthAvailable() ? 'Yes' : 'No') . "\n";
    echo "Session: ";
    print_r($_SESSION);
    echo "</pre>";
}
?>

<?php
require_once 'config/Database.php';
require_once 'models/User.php';
require_once 'controllers/AuthController.php';

$database = new Database();
$db = $database->getConnection();
$authController = new AuthController($db);

$action = isset($_GET['action']) ? $_GET['action'] : '';

// Incluir autoload de Composer si existe
if (file_exists('vendor/autoload.php')) {
    require_once 'vendor/autoload.php';
}

switch ($action) {
    case 'login':
        if ($_POST) {
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            
            if ($authController->login($username, $password)) {
                $user_id = $_SESSION['user_id'];
                
                // Verificar si el usuario tiene 2FA activado
                if ($authController->requires2FA($user_id)) {
                    $_SESSION['requires_2fa'] = true;
                    $authController->set2FAVerified(false);
                    header("Location: index.php?action=verify_2fa");
                    exit;
                } else {
                    $authController->set2FAVerified(true);
                    header("Location: index.php");
                    exit;
                }
            } else {
                header("Location: index.php?error=1");
                exit;
            }
        }
        break;
        
    case 'create_user':
        $userModel = new User($db);
        if ($userModel->createUser('admin', '123456')) {
            echo "<div style='text-align:center; padding:20px; background:#d4edda; color:#155724; border-radius:5px; margin:10px;'>✅ Usuario 'admin' creado con contraseña '123456'</div>";
        }
        include 'views/login.php';
        break;
        
    case 'enable_2fa':
        if ($authController->isLoggedIn()) {
            $user_id = $_SESSION['user_id'];
            $username = $authController->getCurrentUser();
            
            // Generar nuevo secreto
            $secret = $authController->generate2FASecret();
            if ($secret) {
                $_SESSION['temp_2fa_secret'] = $secret;
                
                // Generar URL del QR
                $qr_url = $authController->getQRCode($username, $secret, "Tu Sistema Seguro");
                
                // Pasar variables a la vista
                $secret_display = $secret;
                include 'views/enable_2fa.php';
            } else {
                echo "Error: No se pudo generar el código 2FA. Verifica que Composer esté instalado.";
            }
        } else {
            header("Location: index.php");
        }
        break;
        
    case 'verify_2fa_setup':
        if ($_POST && isset($_SESSION['temp_2fa_secret'])) {
            $verification_code = $_POST['verification_code'] ?? '';
            $secret = $_SESSION['temp_2fa_secret'];
            $user_id = $_SESSION['user_id'];
            
            if ($authController->verify2FACode($secret, $verification_code)) {
                // Activar 2FA para el usuario
                if ($authController->enable2FAForUser($user_id, $secret)) {
                    unset($_SESSION['temp_2fa_secret']);
                    $authController->set2FAVerified(true);
                    
                    echo "
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>2FA Activado</title>
                        <link rel='stylesheet' href='css/style.css'>
                    </head>
                    <body>
                        <div class='container'>
                            <div class='header'>
                                <h1>✅ 2FA Activado Exitosamente</h1>
                            </div>
                            <div class='form-container' style='text-align: center;'>
                                <div class='alert alert-success'>
                                    La autenticación de dos factores ha sido activada para tu cuenta.
                                </div>
                                <a href='index.php' class='btn btn-primary'>Continuar al Dashboard</a>
                            </div>
                        </div>
                    </body>
                    </html>
                    ";
                }
            } else {
                header("Location: index.php?action=enable_2fa&error=1");
            }
        }
        break;
        
    case 'verify_2fa_login':
        if ($_POST && isset($_SESSION['user_id']) && isset($_SESSION['requires_2fa'])) {
            $auth_code = $_POST['auth_code'] ?? '';
            $user_id = $_SESSION['user_id'];
            
            $secret_data = $authController->get2FASecret($user_id);
            if ($secret_data && isset($secret_data['secret_2fa'])) {
                $secret = $secret_data['secret_2fa'];
                
                if ($authController->verify2FACode($secret, $auth_code)) {
                    $authController->set2FAVerified(true);
                    unset($_SESSION['requires_2fa']);
                    header("Location: index.php");
                    exit;
                }
            }
            header("Location: index.php?action=verify_2fa&error=1");
        }
        break;
        
    case 'verify_2fa':
        if (isset($_SESSION['user_id']) && isset($_SESSION['requires_2fa'])) {
            include 'views/verify_2fa.php';
        } else {
            header("Location: index.php");
        }
        break;
        
    case 'disable_2fa':
        if ($authController->isLoggedIn()) {
            $user_id = $_SESSION['user_id'];
            $userModel = $authController->getUserModel();
            if ($userModel->disable2FA($user_id)) {
                $authController->set2FAVerified(false);
                
                echo "
                <!DOCTYPE html>
                <html>
                <head>
                    <title>2FA Desactivado</title>
                    <link rel='stylesheet' href='css/style.css'>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>🔓 2FA Desactivado</h1>
                        </div>
                        <div class='form-container' style='text-align: center;'>
                            <div class='alert alert-success'>
                                La autenticación de dos factores ha sido desactivada.
                            </div>
                            <a href='index.php' class='btn btn-primary'>Volver al Dashboard</a>
                        </div>
                    </div>
                </body>
                </html>
                ";
            }
        }
        break;
        
    case 'cancel_2fa':
        unset($_SESSION['temp_2fa_secret']);
        header("Location: index.php");
        break;

    default:
    if ($authController->isLoggedIn()) {
        // Verificar si necesita 2FA
        $user_id = $_SESSION['user_id'];
        
        if ($authController->requires2FA($user_id) && !$authController->is2FAVerified()) {
            $_SESSION['requires_2fa'] = true;
            header("Location: index.php?action=verify_2fa");
            exit;
        }
        
        $username = $authController->getCurrentUser();
        $is_2fa_enabled = $authController->requires2FA($user_id);
        include 'views/dashboard.php';
    } else {
        include 'views/login.php';
    }
    break;
}
?>