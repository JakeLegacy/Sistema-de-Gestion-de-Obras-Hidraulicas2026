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

require 'config.php';

// 1) Validar que venga un ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID de obra inválido.");
}

$id_work = intval($_GET['id']);

// 2) Obtener la obra desde la BD
$stmt = $conn->prepare("SELECT * FROM works WHERE id_work = ?");
$stmt->bind_param("i", $id_work);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("La obra no existe.");
}

$obra = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Editar Obra</title>

  <!-- Bootstrap 3 -->
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">

  <link rel="stylesheet" href="stylegeneral.css">
  <link rel="stylesheet" href="stylenavbar.css">

</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-default navbar-fixed-top" style="background-color:#58b7ff">
  <div class="container text-center">

    <a href="admin_page.php" class="navbar-brand-center">
      <img src="Imagenes/LogoCEA.png" style="width:250px;height:70px" alt="CEA Querétaro">
    </a>

    <h1 class="navbar-title" style="color:#fff">
      Sistema de Gestión de Obras Hídricas – EDITAR OBRA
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
            <h3 class="panel-title">Editar Obra #<?= $obra['id_work'] ?></h3>
        </div>

        <div class="panel-body">

            <form action="update_work.php" method="POST">

                <!-- ID oculto -->
                <input type="hidden" name="id_work" value="<?= $obra['id_work'] ?>">

                <!-- ID_WORK visible (readonly) -->
                <div class="form-group">
                    <label>ID de Obra:</label>
                    <input type="number" class="form-control" readonly value="<?= $obra['id_work'] ?>">
                </div>

                <div class="form-group">
                    <label>Programa:</label>
                    <input type="text" class="form-control" name="program" value="<?= htmlspecialchars($obra['program']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Requiere Usuario:</label>
                    <input type="text" class="form-control" name="user_requires" value="<?= htmlspecialchars($obra['user_requires']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Referencia de Memo:</label>
                    <input type="text" class="form-control" name="memo_reference" value="<?= htmlspecialchars($obra['memo_reference']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Cuenta con Proyecto:</label>
                    <select class="form-control" name="counts_project" required>
                        <option value="si" <?= $obra['counts_project']=="si"?"selected":"" ?>>Sí</option>
                        <option value="no" <?= $obra['counts_project']=="no"?"selected":"" ?>>No</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Número de Expediente:</label>
                    <input type="text" class="form-control" name="expedient_no" value="<?= htmlspecialchars($obra['expedient_no']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Folio:</label>
                    <input type="number" class="form-control" name="folio" value="<?= $obra['folio'] ?>" required>
                </div>

                <div class="form-group">
                    <label>Nombre del Proyecto:</label>
                    <input type="text" class="form-control" name="name_project" value="<?= htmlspecialchars($obra['name_project']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Municipio:</label>
                    <select class="form-control" name="municipality" required>
                        <?php
                        $municipios = [
                            "Amealco","Arroyo Seco","Cadereyta","Corregidora","El Marqués","Ezequiel Montes","Huimilpan",
                            "Jalpan de Serra","Landa de Matamoros","Pedro Escobedo","Peñamiller","Pinal de Amoles",
                            "Querétaro","San Joaquín","Tequisquiapan","Tolimán"
                        ];
                        foreach ($municipios as $m) {
                            $sel = ($m == $obra['municipality']) ? "selected" : "";
                            echo "<option $sel>$m</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Habitantes Beneficiados:</label>
                    <input type="text" class="form-control" name="benefited_inhabitants" value="<?= htmlspecialchars($obra['benefited_inhabitants']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Bloque:</label>
                    <input type="text" class="form-control" name="block" value="<?= htmlspecialchars($obra['block']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Sub-bloque:</label>
                    <input type="text" class="form-control" name="sub_block" value="<?= htmlspecialchars($obra['sub_block']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Costo Indice en MDP:</label>
                    <input type="number" step="0.01" class="form-control" name="cost_MDP" value="<?= $obra['cost_MDP'] ?>" required>
                </div>

                <div class="form-group">
                    <label>Presupuesto Base en MDP:</label>
                    <input type="number" step="0.01" class="form-control" name="budget_MDP" value="<?= $obra['budget_MDP'] ?>" required>
                </div>

                <div class="form-group">
                    <label>Impacto:</label>
                    <input type="text" class="form-control" name="impact" value="<?= htmlspecialchars($obra['impact']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Diámetro de Tubería (Pulgadas):</label>
                    <input type="number" step="0.01" class="form-control" name="diameter_tube" value="<?= $obra['diameter_tube'] ?>" required>
                </div>

                <div class="form-group text-center">
                    <button type="submit" class="btn btn-warning btn-lg">Modificar Obra</button>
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

</body>
</html>
