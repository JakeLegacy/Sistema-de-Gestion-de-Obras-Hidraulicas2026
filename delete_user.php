<?php
session_start();
require_once 'config.php';

// Solo admin puede eliminar
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Validar que venga el ID
if (!isset($_POST['id_user'])) {
    die("Error: ID de usuario no recibido.");
}

$id_user = intval($_POST['id_user']);

// Evitar que un admin se borre a sí mismo
if ($id_user == $_SESSION['user_id']) {
    echo "<script>alert('No puedes eliminar tu propio usuario.'); window.location='admin_panel.php';</script>";
    exit;
}

// Ejecutar DELETE
$stmt = $conn->prepare("DELETE FROM users WHERE id_user = ?");
$stmt->bind_param("i", $id_user);

if ($stmt->execute()) {
    echo "<script>alert('Usuario eliminado exitosamente.'); window.location='admin_panel.php';</script>";
} else {
    echo "Error al eliminar usuario: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
