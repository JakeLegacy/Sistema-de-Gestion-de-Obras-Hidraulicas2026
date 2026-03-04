<?php
session_start();

// Validar sesión
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    header("Location: user_page.php");
    exit;
}

require 'config.php';

// Verificar que venga el ID
if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    die("ID inválido.");
}

$id_work = intval($_POST['id']);

// Preparar DELETE
$stmt = $conn->prepare("DELETE FROM works WHERE id_work = ?");
$stmt->bind_param("i", $id_work);

// Ejecutar
if (!$stmt->execute()) {
    die("Error al eliminar la obra: " . $stmt->error);
}

// Cerrar
$stmt->close();
$conn->close();

// Mensaje de éxito + redirección
echo "<script>
        alert('La obra fue eliminada correctamente.');
        window.location.href = 'obras_admin.php';
      </script>";
?>
