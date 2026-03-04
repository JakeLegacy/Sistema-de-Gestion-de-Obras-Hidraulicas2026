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

require 'config.php'; // Conexión $conn

/* ============================================
   BÚSQUEDA
============================================ */
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

/* ============================================
   PAGINACIÓN
============================================ */
$perPage = 10;
$page    = max(1, intval($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

/* ============================================
   CONTAR OBRAS
============================================ */
if ($search !== "") {
    $sqlCount = $conn->prepare("
        SELECT COUNT(*) 
        FROM works
        WHERE name_project LIKE CONCAT('%', ?, '%')
           OR municipality LIKE CONCAT('%', ?, '%')
           OR program LIKE CONCAT('%', ?, '%')
    ");
    $sqlCount->bind_param('sss', $search, $search, $search);
    $sqlCount->execute();
    $sqlCount->bind_result($totalRows);
    $sqlCount->fetch();
    $sqlCount->close();

    $stmt = $conn->prepare("
        SELECT * 
        FROM works
        WHERE name_project LIKE CONCAT('%', ?, '%')
           OR municipality LIKE CONCAT('%', ?, '%')
           OR program LIKE CONCAT('%', ?, '%')
        ORDER BY id_work DESC
        LIMIT ?, ?
    ");
    $stmt->bind_param('sssii', $search, $search, $search, $offset, $perPage);

} else {
    $totalRows = $conn->query("SELECT COUNT(*) FROM works")->fetch_row()[0];

    $stmt = $conn->prepare("
        SELECT * 
        FROM works
        ORDER BY id_work DESC
        LIMIT ?, ?
    ");
    $stmt->bind_param('ii', $offset, $perPage);
}

$stmt->execute();
$result = $stmt->get_result();

$totalPages = ceil($totalRows / $perPage);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Obras Registradas</title>

  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">

  <link rel="stylesheet" href="stylegeneral.css">
  <link rel="stylesheet" href="stylenavbar.css">

  <style>
    .panel-custom {
        max-width: 1200px;
        margin: auto;
    }
    .table-scroll {
        max-height: 500px;
        overflow-y: auto;
    }
    th {
        background: #337ab7;
        color: white;
        position: sticky;
        top: 0;
    }
  </style>

</head>
<body>

<nav class="navbar navbar-default navbar-fixed-top" style="background-color:#58b7ff">
  <div class="container text-center">

    <a href="admin_page.php" class="navbar-brand-center">
      <img src="Imagenes/LogoCEA.png" style="width:250px;height:70px" alt="CEA Querétaro">
    </a>

    <h1 class="navbar-title" style="color:#fff">
      Sistema de Gestión de Obras Hídricas – OBRAS ADMINISTRADAS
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


<div class="container" style="margin-top:130px;">
    
    <div class="panel panel-primary panel-custom">

        <div class="panel-heading text-center">
            <h3 class="panel-title">Administración de Obras</h3>
        </div>

        <div class="panel-body">

            <!-- BOTONES SUPERIORES -->
            <div class="text-center" style="margin-bottom:20px;">
                <a href="obras_admin.php" class="btn btn-default">Limpiar</a>
                <a href="obras_register.php" class="btn btn-success">Registrar Obra</a>
            </div>

            <!-- BUSCADOR -->
            <form method="get" class="input-group input-group-lg" style="margin-bottom:20px;">
                <input type="text" name="q" class="form-control" 
                       placeholder="Buscar obra por nombre, municipio o programa"
                       value="<?= htmlspecialchars($search) ?>">
                <span class="input-group-btn">
                    <button class="btn btn-primary" type="submit">
                        <span class="glyphicon glyphicon-search"></span> Buscar
                    </button>
                </span>
            </form>

            <!-- TABLA -->
            <div class="table-scroll">
                <table class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Proyecto</th>
                            <th>Municipio</th>
                            <th>Programa</th>
                            <th>Usuario que Requiere</th>
                            <th>Memo Referencia</th>
                            <th>¿Cuenta con Proyecto?</th>
                            <th>Número de Expediente</th>
                            <th>Folio</th>
                            <th>Habitantes Beneficiados</th>
                            <th>Bloque</th>
                            <th>Subbloque</th>
                            <th>Costo (MDP)</th>
                            <th>Presupuesto (MDP)</th>
                            <th>Impacto</th>
                            <th>Diametro Tubería (pulgadas)</th>
                            <th style="width:180px; text-align:center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
<?php while ($obra = $result->fetch_assoc()): ?>
    <tr>
        <td><?= $obra['id_work'] ?></td>
        <td><?= htmlspecialchars($obra['name_project']) ?></td>
        <td><?= htmlspecialchars($obra['municipality']) ?></td>
        <td><?= htmlspecialchars($obra['program']) ?></td>
        <td><?= htmlspecialchars($obra['user_requires']) ?></td>
        <td><?= htmlspecialchars($obra['memo_reference']) ?></td>
        <td><?= htmlspecialchars($obra['counts_project']) ?></td>
        <td><?= htmlspecialchars($obra['expedient_no']) ?></td>
        <td><?= htmlspecialchars($obra['folio']) ?></td>
        <td><?= htmlspecialchars($obra['benefited_inhabitants']) ?></td>
        <td><?= htmlspecialchars($obra['block']) ?></td>
        <td><?= htmlspecialchars($obra['sub_block']) ?></td>
        <td><?= htmlspecialchars($obra['cost_MDP']) ?></td>
        <td><?= htmlspecialchars($obra['budget_MDP']) ?></td>
        <td><?= htmlspecialchars($obra['impact']) ?></td>
        <td class="text-center">
            <?php if (!empty($obra['diameter_tube'])): ?>
                <a href="view_diameter_pdf.php?id_work=<?= $obra['id_work'] ?>" 
                class="btn btn-info btn-sm" target="_blank">
                <span class="glyphicon glyphicon-file"></span> Ver PDF
                </a>
            <?php else: ?>
                <span class="text-muted">Sin PDF</span>
            <?php endif; ?>
        </td>


        <!-- ACCIONES -->
        <td class="text-center">

            <!-- Botón modificar -->
            <a href="obras_edit.php?id=<?= $obra['id_work'] ?>" 
               class="btn btn-warning btn-sm"
               style="margin-right:5px;">
               <span class="glyphicon glyphicon-pencil"></span> Editar
            </a>

            <!-- Botón eliminar -->
            <form action="delete_work.php" method="POST" 
                  style="display:inline;"
                  onsubmit="return confirm('¿Seguro que deseas eliminar esta obra?');">

                <input type="hidden" name="id" value="<?= $obra['id_work'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">
                    <span class="glyphicon glyphicon-trash"></span> Eliminar
                </button>

            </form>

        </td>
    </tr>
<?php endwhile; ?>
</tbody>

                </table>
            </div>

            <!-- PAGINACIÓN -->
            <div class="text-center">
                <ul class="pagination">
                    <li class="<?= $page <= 1 ? 'disabled' : '' ?>">
                        <a href="?page=<?= $page-1 ?>&q=<?= urlencode($search) ?>">«</a>
                    </li>

                    <?php for ($i=1; $i <= $totalPages; $i++): ?>
                        <li class="<?= $page == $i ? 'active' : '' ?>">
                            <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>

                    <li class="<?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a href="?page=<?= $page+1 ?>&q=<?= urlencode($search) ?>">»</a>
                    </li>
                </ul>
            </div>

        </div>
    </div>

</div>

<!-- FOOTER -->
<footer class="footer-custom">
  <div class="container text-center">
    <p>&copy; 2025 CEA &amp; Unidad de Planeación Estratégica</p>
  </div>
</footer>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>
