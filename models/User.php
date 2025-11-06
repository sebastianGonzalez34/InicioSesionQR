<?php
class User {
    private $conn;
    private $table_users = "usuarios";
    private $table_audit = "login_audit";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Verificar credenciales del usuario
    public function login($username, $password) {
        $query = "SELECT id, username, password FROM " . $this->table_users . " WHERE username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $username);
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch();
            if (password_verify($password, $row['password'])) {
                return $row;
            }
        }
        return false;
    }

    // Registrar intento de login en auditoría
    public function auditLogin($username, $status) {
        $query = "INSERT INTO " . $this->table_audit . " (username, status) VALUES (:username, :status)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":status", $status);
        return $stmt->execute();
    }

    // Crear usuario (para testing)
    public function createUser($username, $password) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $query = "INSERT INTO " . $this->table_users . " (username, password) VALUES (:username, :password)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":password", $hashed_password);
        return $stmt->execute();
    }

    // ========== MÉTODOS 2FA ==========
    
    // Activar 2FA para usuario
    public function enable2FA($user_id, $secret) {
        $query = "UPDATE " . $this->table_users . " SET secret_2fa = :secret, is_2fa_enabled = 1 WHERE id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":secret", $secret);
        $stmt->bindParam(":user_id", $user_id);
        return $stmt->execute();
    }

    // Desactivar 2FA
    public function disable2FA($user_id) {
        $query = "UPDATE " . $this->table_users . " SET secret_2fa = NULL, is_2fa_enabled = 0 WHERE id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        return $stmt->execute();
    }

    // Obtener secreto 2FA
    public function get2FASecret($user_id) {
        $query = "SELECT secret_2fa, is_2fa_enabled FROM " . $this->table_users . " WHERE id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        return $stmt->fetch();
    }

    // Verificar si 2FA está activado
    public function is2FAEnabled($user_id) {
        $query = "SELECT is_2fa_enabled FROM " . $this->table_users . " WHERE id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result && $result['is_2fa_enabled'] == 1;
    }
}
?>