<?php 

session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: admin_page.php");
    exit;
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Register</title>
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
        Sistema de Gestión de Obras Hídricas – REGISTRAR USUARIO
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
            <h3 class="panel-title">Registrar Nuevo Usuario</h3>
        </div>

        <div class="panel-body" >
            <form action="insert_user.php" method="POST">

                <!-- ID_USER (solo se ve)-->
                <div class="form-group">
                    <label for="id_user">ID de Usuario (Auto-Increment):</label>
                    <input type="number" class="form-control" id="id_user" name="id_user" readonly placeholder="ID asignado automáticamente por el sistema">
                </div>

                <!-- EMAIL -->
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="text" class="form-control" id="email" name="email"  placeholder="No se aceptan nombres, solo emails" required>
                </div>

                <!-- PASSWORD -->
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="text" class="form-control" id="password" name="password" placeholder="Recomendamos que sea díficil" required>
                </div>

                <!-- ROLE -->
                <div class="form-group">
                    <label for="role">Rol en el sistema:</label>
                    <select class="form-control" id="role" name="role" required>
                        <option value="user">Usuario</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <!-- DIRECTION -->
                <div class="form-group">
                    <label for="direction">Dirección:</label>
                    <select class="form-control" id="direction" name="direction" placeholder="Seleccionar la dirección a la que pertenece el usuario" required>
                        <option value="DDAS">DDAS</option>
                        <option value="DDC">DDC</option>
                        <option value="DDD">DDD</option>
                        <option value="DDHE">DDHE</option>
                        <option value="DDS">DDS</option>
                        <option value="DGAEI">DGAEI</option>
                        <option value="UPE">UPE</option>
                    </select>
                </div>

                <!-- SUBMIT -->
                <div class="form-group text-center">
                    <button type="submit" class="btn btn-success btn-lg">
                        Registrar Usuario
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>


    <footer class="footer-custom">
    <div class="container text-center">
        <p>&copy; 2025 CEA &amp; Unidad de Planeación Estratégica</p>
    </div>
    </footer>
</body>
</html>