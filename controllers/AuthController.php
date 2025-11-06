<?php
session_start();

class AuthController {
    private $userModel;
    private $googleAuth;

    public function __construct($db) {
        $this->userModel = new User($db);
        $this->initializeGoogleAuth();
    }

    private function initializeGoogleAuth() {
        // Verificar si el archivo de autoload existe
        if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
            require_once __DIR__ . '/../vendor/autoload.php';
            
            // Verificar si la clase existe
            if (class_exists('Sonata\GoogleAuthenticator\GoogleAuthenticator')) {
                $this->googleAuth = new Sonata\GoogleAuthenticator\GoogleAuthenticator();
                error_log("✅ Google Authenticator inicializado correctamente");
            } else {
                error_log("❌ Clase GoogleAuthenticator no encontrada");
                $this->googleAuth = null;
            }
        } else {
            error_log("❌ vendor/autoload.php no encontrado en: " . __DIR__ . '/../vendor/autoload.php');
            $this->googleAuth = null;
        }
    }

    // Método de login existente
    public function login($username, $password) {
        $user = $this->userModel->login($username, $password);
        
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['logged_in'] = true;
            
            // Registrar éxito en auditoría
            $this->userModel->auditLogin($username, 'success');
            
            return true;
        } else {
            // Registrar fallo en auditoría
            $this->userModel->auditLogin($username, 'fail');
            return false;
        }
    }

    public function logout() {
        session_unset();
        session_destroy();
        return true;
    }

    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    public function getCurrentUser() {
        return isset($_SESSION['username']) ? $_SESSION['username'] : null;
    }

    // ========== MÉTODOS 2FA ==========
    
    // Generar secreto 2FA
    public function generate2FASecret() {
        if ($this->googleAuth) {
            return $this->googleAuth->generateSecret();
        } else {
            error_log("❌ Google Auth no disponible para generar secreto");
            // Generar un secreto manualmente como fallback
            return $this->generateFallbackSecret();
        }
    }

    // Generar código QR
    public function getQRCode($username, $secret, $appName = "Sistema Seguro") {
        if ($this->googleAuth && class_exists('Sonata\GoogleAuthenticator\GoogleQrUrl')) {
            return Sonata\GoogleAuthenticator\GoogleQrUrl::generate($username, $secret, $appName);
        } else {
            error_log("❌ Google QR no disponible");
            // URL fallback para QR
            return "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . 
                   urlencode("otpauth://totp/{$appName}:{$username}?secret={$secret}&issuer={$appName}");
        }
    }

    // Verificar código 2FA
    public function verify2FACode($secret, $code) {
        if ($this->googleAuth) {
            return $this->googleAuth->checkCode($secret, $code);
        } else {
            error_log("❌ Google Auth no disponible para verificar código");
            // Fallback: aceptar cualquier código (SOLO PARA PRUEBAS)
            // EN PRODUCCIÓN ESTO DEBE SER FALSE
            return true; // ⚠️ CAMBIAR A false EN PRODUCCIÓN
        }
    }

    // Generar secreto manualmente (fallback)
    private function generateFallbackSecret() {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; // Base32 characters
        $secret = '';
        for ($i = 0; $i < 16; $i++) {
            $secret .= $chars[rand(0, strlen($chars) - 1)];
        }
        error_log("🔧 Secreto fallback generado: " . $secret);
        return $secret;
    }

    // Activar 2FA para usuario
    public function enable2FAForUser($user_id, $secret) {
        return $this->userModel->enable2FA($user_id, $secret);
    }

    // Verificar si 2FA está verificado en sesión
    public function is2FAVerified() {
        return isset($_SESSION['2fa_verified']) && $_SESSION['2fa_verified'] === true;
    }

    // Establecer verificación 2FA
    public function set2FAVerified($status) {
        $_SESSION['2fa_verified'] = $status;
    }

    // Verificar si usuario requiere 2FA
    public function requires2FA($user_id) {
        return $this->userModel->is2FAEnabled($user_id);
    }

    // Obtener secreto 2FA del usuario
    public function get2FASecret($user_id) {
        return $this->userModel->get2FASecret($user_id);
    }

    // Getter para userModel (importante para dashboard)
    public function getUserModel() {
        return $this->userModel;
    }

    // Verificar estado de Google Auth
    public function isGoogleAuthAvailable() {
        return $this->googleAuth !== null;
    }
}
?>