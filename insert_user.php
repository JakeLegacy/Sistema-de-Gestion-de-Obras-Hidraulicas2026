<?php
session_start();

// Solo admin puede insertar
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Conexión a la BD users_db
$host = "localhost";
$user = "cea_user";      // AJUSTA si usas otro usuario
$password = "CEA$!2025";      // AJUSTA si tienes contraseña
$database = "users_db";

$conn = new mysqli($host, $user, $password, $database);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Recibir datos del formulario
$email = $_POST['email'];
$password = $_POST['password'];
$role = $_POST['role'];
$direction = $_POST['direction'];

// Query de inserción
$sql = "INSERT INTO users (
email, password, role, direction
        ) VALUES (?, ?, ?, ?)";

// Preparar statement
$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "ssss",
    $email,
    $password,
    $role,
    $direction
);


// Ejecutar
if ($stmt->execute()) {
    echo "<script>alert('Usuario registrado exitosamente.'); window.location='admin_panel.php';</script>";
} else {
    echo "Error al insertar: " . $conn->error;
}

$stmt->close();
$conn->close();
?>
