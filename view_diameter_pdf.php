<?php
$host = "localhost";
$user = "cea_user";
$password = "CEA$!2025";
$database = "users_db";

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) die("Error: " . $conn->connect_error);

$id = (int)($_GET["id_work"] ?? 0);
if ($id <= 0) die("ID inválido.");

$stmt = $conn->prepare("SELECT diameter_tube FROM works WHERE id_work = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) die("No existe la obra.");
$row = $res->fetch_assoc();

if (empty($row["diameter_tube"])) die("No hay PDF.");

header("Content-Type: application/pdf");
header("Content-Disposition: inline; filename=\"diametro_$id.pdf\"");
echo $row["diameter_tube"];
