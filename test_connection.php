<?php
require_once 'config.php';

if ($conn->connect_error) {
    die("❌ Error de conexión: " . $conn->connect_error);
} else {
    echo "✅ Conexión exitosa a la base de datos.<br>";
}

// Opcional: prueba listar algo
$sql = "SELECT id, email, role FROM users";
$result = $conn->query($sql);

if ($result) {
    echo "✅ Consulta ejecutada correctamente.<br>";
    while ($row = $result->fetch_assoc()) {
        echo "ID: {$row['id']} | Email: {$row['email']} | Rol: {$row['role']}<br>";
    }
} else {
    echo "❌ Error al ejecutar la consulta: " . $conn->error;
}
