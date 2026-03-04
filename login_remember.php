<?php
session_start();
require_once 'config.php';

// ======== LOGIN ========
if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Buscar usuario
    $stmt = $conn->prepare("SELECT id_user, email, password, role 
                            FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    // Verificar usuario
    if ($result->num_rows > 0) {
        $user   = $result->fetch_assoc();
        $stored = $user['password'];

        // Detectar tipo de contraseña
        if (is_string($stored) && 
           (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon'))) 
        {
            // HASH
            $ok = password_verify($password, $stored);
        } else {
            // Texto plano
            $ok = ($stored === $password);
        }

        if ($ok) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id_user'];  // FIX ✔
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: admin_page.php");
            } else {
                header("Location: user_page.php");
            }
            exit;
        }
    }

    // Error de credenciales
    $_SESSION['login_error'] = 'Email o Contraseña incorrectos';
    $_SESSION['active_form'] = 'login';
    header("Location: index.php");
    exit;
}

// Acceso directo sin POST
header("Location: index.php");
exit;
?>
