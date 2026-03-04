<?php

$host = "localhost";
$user = "cea_user";
$password = "CEA$!2025";
$database = "users_db";

$conn = new mysqli($host, $user, $password, $database);

if($conn -> connect_error) {
    die("La conexión falló: " . $conn -> connect_error);
}

?>  