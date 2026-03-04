<?php
session_start();
require_once 'config.php';

// Solo admin puede editar
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$id_user   = $_POST['id_user'];
$email     = $_POST['email'];
$password  = $_POST['password'];   // texto plano
$role      = $_POST['role'];
$direction = $_POST['direction'];

if (!$id_user || !$email || !$password || !$role || !$direction) {
    die("Error: Datos incompletos.");
}

$sql = "UPDATE users 
        SET email = ?, password = ?, role = ?, direction = ?
        WHERE id_user = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssi", $email, $password, $role, $direction, $id_user);

if ($stmt->execute()) {
    echo "<script>alert('Usuario actualizado exitosamente'); window.location='admin_panel.php';</script>";
} else {
    echo "Error al actualizar: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
