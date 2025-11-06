<?php
session_start();

// Destruir todas las variables de sesión
$_SESSION = array();

// Destruir la sesión
session_destroy();

// Redirigir al login con mensaje de logout
header("Location: index.php?logout=1");
exit;
?>