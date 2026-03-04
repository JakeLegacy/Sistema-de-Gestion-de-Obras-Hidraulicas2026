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

  <!-- Bootstrap 3 -->
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
  <!-- Estilos del dashboard/admin (el mismo que usas en admin_panel.php) -->
  <link rel="stylesheet" href="stylegeneral.css">
  <link rel="stylesheet" href="stylenavbar.css">
  
</head>
<body>

<!-- NAVBAR idéntica a admin_panel.php (NO se cambian tamaño de logo ni título) -->
<nav class="navbar navbar-default navbar-fixed-top" style="background-color:#58b7ff">
  <div class="container text-center">
    <a href="admin_page.php" class="navbar-brand-center">
      <img src="Imagenes/LogoCEA.png" style="width:250px;height:70px" alt="CEA Querétaro">
    </a>

    <h1 class="navbar-title" style="color:#fff">
      Sistema de Gestión de Obras Hídricas – REGISTRAR OBRA
    </h1>

    <ul class="nav nav-pills navbar-links">
      <li><a href="logout.php">Cerrar Sesión</a></li>
      <li><a href="admin_page.php">Inicio</a></li>
      <li class="active"><a href="obras_admin.php">Obras</a></li>
      <li><a href="puntuacion.php">Puntuación de Obras</a></li>
      <li><a href="admin_panel.php">Admin-Panel</a></li>
    </ul>
  </div>
</nav>

<div class="container" style="margin-top:120px; max-width:900px;">

    <div class="panel panel-primary">
        <div class="panel-heading text-center">
            <h3 class="panel-title">Registrar Nueva Obra</h3>
        </div>

        <div class="panel-body">
            <form action="insert_work.php" method="POST" enctype="multipart/form-data">

                <!-- ID_WORK (solo lectura) -->
                <div class="form-group">
                    <label for="id_work">ID de Obra (Auto-Increment):</label>
                    <input type="number" class="form-control" id="id_work" name="id_work" readonly 
                           placeholder="ID asignado automáticamente por el sistema">
                </div>

                <!-- PROGRAM -->
                <div class="form-group">
                    <label for="program">Programa:</label>
                    <input type="text" class="form-control" id="program" name="program"  placeholder="Ejemplo: Cartera de Obra" required>
                </div>

                <!-- USER REQUIRES -->
                <div class="form-group">
                    <label for="user_requires">Requiere Usuario:</label>
                    <input type="text" class="form-control" id="user_requires" name="user_requires" placeholder="Ejemplo: UPE, DDHE, DDAS, etc." required>
                </div>

                <!-- MEMO REFERENCE -->
                <div class="form-group">
                    <label for="memo_reference">Referencia de Memo:</label>
                    <input type="text" class="form-control" id="memo_reference" name="memo_reference" placeholder="Si no hay, ingresar 's/n'" required>
                </div>

                <!-- COUNTS_PROJECT -->
                <div class="form-group">
                    <label for="counts_project">Cuenta con Proyecto:</label>
                    <select class="form-control" id="counts_project" name="counts_project" required>
                        <option value="si">Sí</option>
                        <option value="no">No</option>
                    </select>
                </div>

                <!-- EXPEDIENT NO -->
                <div class="form-group">
                    <label for="expedient_no">Número de Expediente:</label>
                    <input type="text" class="form-control" id="expedient_no" name="expedient_no" placeholder="Si no hay, ingresar 's/n'" required>
                </div>

                <!-- FOLIO -->
                <div class="form-group">
                    <label for="folio">Folio:</label>
                    <input type="number" class="form-control" id="folio" name="folio" placeholder="Ejemplo: 153, 04, INGRESAR SOLO NÚMEROS ENTEROS" required>
                </div>

                <!-- NAME PROJECT -->
                <div class="form-group">
                    <label for="name_project">Nombre del Proyecto:</label>
                    <input type="text" class="form-control" id="name_project" placeholder="Ejemplo: Reposición de pozo Agua Azul, municipio El Marqués." name="name_project" required>
                </div>

                <!-- MUNICIPALITY -->
                <div class="form-group">
                    <label for="municipality">Municipio:</label>
                    <select class="form-control" id="municipality" name="municipality" required>
                        <option>Amealco</option>
                        <option>Arroyo Seco</option>
                        <option>Cadereyta</option>
                        <option>Corregidora</option>
                        <option>El Marqués</option>
                        <option>Ezequiel Montes</option>
                        <option>Huimilpan</option>
                        <option>Jalpan de Serra</option>
                        <option>Landa de Matamoros</option>
                        <option>Pedro Escobedo</option>
                        <option>Peñamiller</option>
                        <option>Pinal de Amoles</option>
                        <option>Querétaro</option>
                        <option>San Joaquín</option>
                        <option>Tequisquiapan</option>
                        <option>Tolimán</option>
                    </select>
                </div>

                <!-- BENEFITED INHABITANTS -->
                <div class="form-group">
                    <label for="benefited_inhabitants">Habitantes Beneficiados:</label>
                    <input type="text" class="form-control" id="benefited_inhabitants" name="benefited_inhabitants" placeholder="Ejemplo: 2500 (NO PONER COMAS)" required>
                </div>

                <!-- BLOCK -->
                <div class="form-group">
                    <label for="block">Bloque:</label>
                    <input type="text" class="form-control" id="block" name="block" placeholder="Ejemplo: Fuentes de Abastecimiento, Agua Potable, etc." required>
                </div>

                <!-- SUB BLOCK -->
                <div class="form-group">
                    <label for="sub_block">Sub-bloque:</label>
                    <input type="text" class="form-control" id="sub_block" name="sub_block" placeholder="Ejemplo: Fuentes de Abastecimiento, Rehabilitación, etc." required>
                </div>

                <!-- COST MDP -->
                <div class="form-group">
                    <label for="cost_MDP">Costo Indice en MDP:</label>
                    <input type="number" step="0.01" class="form-control" id="cost_MDP" name="cost_MDP" placeholder="Ejemplo: 4.50, 3.25, etc." required>
                </div>

                <!-- BUDGET MDP -->
                <div class="form-group">
                    <label for="budget_MDP">Presupuesto Base en MDP:</label>
                    <input type="number" step="0.01" class="form-control" id="budget_MDP" name="budget_MDP" placeholder="Ejemplo: 0.58, 3.20, etc." required>
                </div>

                <!-- IMPACT -->
                <div class="form-group">
                    <label for="impact">Impacto:</label>
                    <input type="text" class="form-control" id="impact" name="impact" placeholder="Ejemplo: Atender el abatimiento de la fuente actual, etc." required>
                </div>

                <!-- DIAMETER TUBE (PDF) -->
                <div class="form-group">
                    <label for="diameter_tube">Diámetro de Tubería (PDF):</label>
                    <input type="file" class="form-control" id="diameter_tube" name="diameter_tube" accept="application/pdf" required>
                    <p class="help-block">Solo PDF (máx 10MB).</p>
                </div>

                <!-- SUBMIT -->
                <div class="form-group text-center">
                    <button type="submit" class="btn btn-success btn-lg">
                        Registrar Obra
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>





<!-- FOOTER -->
<footer class="footer-custom">
  <div class="container text-center">
    <p>&copy; 2025 CEA &amp; Unidad de Planeación Estratégica</p>
  </div>
</footer>

<script>
  // Efecto: al scrollear, la navbar puede superponerse (overlap) al contenido.
  (function(){
    var activated = false;
    var threshold = 40; // px: a partir de aquí activamos el overlap

    function onScroll(){
      if (window.pageYOffset > threshold) {
        if (!activated){
          document.body.classList.add('overlap');
          activated = true;
        }
      } else {
        if (activated){
          document.body.classList.remove('overlap');
          activated = false;
        }
      }
    }
    window.addEventListener('scroll', onScroll);
    onScroll(); // disparo inicial
  })();
</script>

<!-- JS Bootstrap -->
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
</body>
</html>