<?php 
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    header("Location: user_page.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Page</title>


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
      Sistema de Gestión de Obras Hídricas – INICIO ADMIN
    </h1>

    <ul class="nav nav-pills navbar-links">
      <li><a href="logout.php">Cerrar Sesión</a></li>
      <li class="active"><a href="admin_page.php">Inicio</a></li>
      <li><a href="obras_admin.php">Obras</a></li>
      <li><a href="puntuacion.php">Puntuación de Obras</a></li>
      <li><a href="admin_panel.php">Admin-Panel</a></li>
    </ul>
  </div>
</nav>


<div class="container-narrow">

  <div class="panel panel-default" style="margin-top:20px;">
    <div class="panel-heading"><strong>Bienvenido(a)</strong></div>
    <div class="panel-body">
      <p class="lead" style="margin-bottom:15px;">
        Selecciona una opción para gestionar el sistema.
      </p>
      <div class="row">
        <div class="col-sm-6">
          <a href="obras_register.php" class="btn btn-primary btn-lg btn-block">Registrar Obras</a>
        </div>
        <div class="col-sm-6">
          <a href="admin_panel.php" class="btn btn-info btn-lg btn-block">Gestión de Usuarios</a>
        </div>
        <div class="col-sm-6">
          <a href="users_register.php" class="btn btn-success btn-lg btn-block">Registrar Usuario</a>
        </div>
        <div class="col-sm-6">
          <a href="puntuacion.php" class="btn btn-warning btn-lg btn-block">Puntuación de Obras</a>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="container welcome-container text-center">

<div class="row text-center">
    <div class="col-sm-12">
        <img src="Imagenes/Gotin.png"
            class="img-responsive center-block"
            style="max-width:200px;">
    </div>
</div>

<h1 style="
    font-size: 42px;
    font-weight: 800;
    text-align: center;
    background: linear-gradient(90deg, #003366, #005fa3);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    letter-spacing: 1.5px;
    margin-bottom: 20px;
    text-shadow: 2px 2px 8px rgba(0,0,0,0.15);
">
    ¡Bienvenido al Sistema de Gestión de Obras Hídricas!
</h1>

<p style="
    font-size: 20px;
    text-align: center;
    color: #444;
    max-width: 800px;
    margin: 0 auto;
    line-height: 1.6;
">
    Gestiona y califica obras hídricas de manera eficiente,
    estratégica y transparente.
</p>


</div>


<footer class="footer-custom">
  <div class="container text-center">
    <p>&copy; 2025 CEA &amp; Unidad de Planeación Estratégica</p>
  </div>
</footer>

<!-- Script de “overlap” al scrollear (mismo comportamiento) -->
<script>
(function(){
  var activated = false;
  var threshold = 40;
  function onScroll(){
    if (window.pageYOffset > threshold) {
      if (!activated){ document.body.classList.add('overlap'); activated = true; }
    } else {
      if (activated){ document.body.classList.remove('overlap'); activated = false; }
    }
  }
  window.addEventListener('scroll', onScroll);
  onScroll();
})();
</script>

<!-- JS Bootstrap -->
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
</body>
</html>
