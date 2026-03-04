<?php 
session_start();
require_once 'config.php';

// Validación de sesión
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: admin_page.php");
    exit;
}

// Obtener ID por GET
if (!isset($_GET['id'])) {
    die("ID de usuario no especificado.");
}

$id_user = intval($_GET['id']);

// Obtener datos del usuario
$stmt = $conn->prepare("SELECT id_user, email, password, role, direction FROM users WHERE id_user = ?");
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Usuario no encontrado.");
}

$user = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuario</title>

    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="stylegeneral.css">
    <link rel="stylesheet" href="stylenavbar.css">
</head>

<body>

<nav class="navbar navbar-default navbar-fixed-top" style="background-color:#58b7ff">
    <div class="container text-center">
        <a href="admin_page.php" class="navbar-brand-center">
            <img src="Imagenes/LogoCEA.png" style="width:250px;height:70px" alt="CEA Querétaro">
        </a>

        <h1 class="navbar-title" style="color:#fff">
        Sistema de Gestión de Obras Hídricas – EDITAR USUARIO
        </h1>

        <ul class="nav nav-pills navbar-links">
            <li><a href="logout.php">Cerrar Sesión</a></li>
            <li><a href="admin_page.php">Inicio</a></li>
            <li><a href="obras_admin.php">Obras</a></li>
            <li><a href="puntuacion.php">Puntuación de Obras</a></li>
            <li><a href="admin_panel.php">Admin-Panel</a></li>
        </ul>
    </div>
</nav>



<div class="container" style="margin-top:120px; max-width:900px;">
    <div class="panel panel-primary">
        <div class="panel-heading text-center">
            <h3 class="panel-title">Editar Usuario</h3>
        </div>

        <div class="panel-body">
            <form action="edit_user.php" method="POST">

                <input type="hidden" name="id_user" value="<?= $user['id_user'] ?>">

                <!-- EMAIL -->
                <div class="form-group">
                    <label>Email:</label>
                    <input type="text" class="form-control" name="email" required 
                           value="<?= htmlspecialchars($user['email']) ?>">
                </div>

                <!-- PASSWORD -->
                <div class="form-group">
                    <label>Contraseña (texto plano):</label>
                    <input type="text" class="form-control" name="password" required
                           value="<?= htmlspecialchars($user['password']) ?>">
                </div>

                <!-- ROLE -->
                <div class="form-group">
                    <label>Rol:</label>
                    <select class="form-control" name="role" required>
                        <option value="user"  <?= $user['role']=='user'?'selected':'' ?>>Usuario</option>
                        <option value="admin" <?= $user['role']=='admin'?'selected':'' ?>>Admin</option>
                    </select>
                </div>

                <!-- DIRECTION -->
                <div class="form-group">
                    <label>Dirección:</label>
                    <select class="form-control" name="direction" required>
                        <?php
                        $dirs = ["DDAS","DDC","DDD","DDHE","DDS","DGAEI","UPE"];
                        foreach ($dirs as $dir) {
                            $sel = ($user['direction'] == $dir) ? 'selected' : '';
                            echo "<option value='$dir' $sel>$dir</option>";
                        }
                        ?>
                    </select>
                </div>

                <!-- BOTÓN -->
                <div class="form-group text-center">
                    <button type="submit" class="btn btn-warning btn-lg">
                        Guardar Cambios
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>



<footer class="footer-custom">
    <div class="container text-center">
        <p>&copy; 2025 CEA & Unidad de Planeación Estratégica</p>
    </div>
</footer>

</body>
</html>
