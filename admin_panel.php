<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit;
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: obras.php");
    exit;
}
require 'config.php';

// Búsqueda + paginación
$search  = isset($_GET['q']) ? trim($_GET['q']) : '';
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

if ($search !== '') {
  $stmtCount = $conn->prepare("SELECT COUNT(*) FROM users WHERE email LIKE CONCAT('%', ?, '%') OR role LIKE CONCAT('%', ?, '%')");
  $stmtCount->bind_param('ss', $search, $search);
  $stmtCount->execute(); $stmtCount->bind_result($totalRows); $stmtCount->fetch(); $stmtCount->close();

  $stmt = $conn->prepare("SELECT id_user, email, direction, role FROM users 
                          WHERE email LIKE CONCAT('%', ?, '%') OR role LIKE CONCAT('%', ?, '%')
                          ORDER BY id_user DESC LIMIT ?, ?");
  $stmt->bind_param('ssii', $search, $search, $offset, $perPage);
} else {
  $totalRows = (int)$conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
  $stmt = $conn->prepare("SELECT id_user, email, direction, role FROM users ORDER BY id_user DESC LIMIT ?, ?");
  $stmt->bind_param('ii', $offset, $perPage);
}
$stmt->execute();
$result = $stmt->get_result();
$totalPages = (int)ceil($totalRows / $perPage);

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Panel</title>

  <!-- Bootstrap 3 -->
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
  <!-- Tus estilos -->
  <link rel="stylesheet" href="stylegeneral.css">
  <link rel="stylesheet" href="stylenavbar.css">
  <link rel="stylesheet" href="styletable.css">
</head>
<body>


<nav class="navbar navbar-default navbar-fixed-top" style="background-color:#58b7ff">
  <div class="container text-center">

    <a href="admin_page.php" class="navbar-brand-center">

      <img src="Imagenes/LogoCEA.png" style="width:250px;height:70px" alt="CEA Querétaro">
    </a>


    <h1 class="navbar-title" style="color:#fff">
      Sistema de Gestión de Obras Hídricas – ADMIN PANEL
    </h1>

    <ul class="nav nav-pills navbar-links">
      <li><a href="logout.php">Cerrar Sesión</a></li>
      <li><a href="admin_page.php">Inicio</a></li>
      <li><a href="obras_admin.php">Obras</a></li>
      <li><a href="puntuacion.php">Puntuación de Obras</a></li>
      <li class="active"><a href="admin_panel.php">Admin-Panel</a></li>
    </ul>

  </div>
</nav>

<div class="container-narrow">

  <?php if ($flash): ?>
    <div class="alert alert-success">
      <?= htmlspecialchars($flash) ?>
    </div>
  <?php endif; ?>

  <!-- TOOLBAR -->
  <form method="get" class="toolbar">
    <div class="row">
      <div class="col-sm-7">
        <div class="input-group input-group-lg">
          <input type="text" name="q" class="form-control" placeholder="Buscar por email o rol"
                 value="<?= htmlspecialchars($search) ?>">
          <span class="input-group-btn">
            <button type="submit" class="btn btn-primary">
              <span class="glyphicon glyphicon-search" aria-hidden="true"></span> Buscar
            </button>
          </span>
        </div>
      </div>
      <div class="col-sm-5 text-right" style="margin-top:8px;">
        <a href="admin_panel.php" class="btn btn-default btn-lg">Limpiar</a>
        <a href="users_register.php" class="btn btn-success btn-lg">Registrar</a>
      </div>
    </div>
  </form>

  <!-- PANEL + TABLA -->
  <div class="panel panel-default">
    <div class="panel-heading">
      <strong>Usuarios</strong>
      <span class="pull-right">Página <?= (int)$page ?> de <?= max(1,(int)$totalPages) ?></span>
    </div>

    <!-- Contenedor con scroll y header sticky -->
    <div class="table-scroll">
      <table class="table table-striped table-hover">
        <thead>
          <tr>
            <th style="width:80px;">ID de Usuario</th>
            <th>Email</th>
            <th style="width:140px;">Rol</th>
            <th>Dirección</th>
            <th style="width:210px;">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr>
                <td><?= (int)$row['id_user'] ?></td>
                <td><?= htmlspecialchars($row['email'] ?? '') ?></td>
                <td>
                  <?php
                    $role = htmlspecialchars($row['role'] ?? '');
                    $label = ($role === 'admin') ? 'label-primary' : 'label-info';
                  ?>
                  <span class="label <?= $label ?>"><?= $role ?></span>
                </td>
                <td><?= htmlspecialchars($row['direction'] ?? '') ?></td>
                <td class="table-actions">
                  <a href="users_edit.php?id=<?= (int)$row['id_user'] ?>" class="btn btn-warning btn-xs">
                    <span class="glyphicon glyphicon-pencil"></span> Editar
                  </a>
                  <form method="post" action="delete_user.php" onsubmit="return confirm('¿Eliminar usuario?');" style="display:inline;">
                    <input type="hidden" name="id_user" value="<?= (int)$row['id_user'] ?>">
                    <button type="submit" class="btn btn-danger btn-xs">
                      <span class="glyphicon glyphicon-trash"></span> Eliminar
                    </button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="4" class="text-muted text-center">Sin resultados.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- PAGINACIÓN -->
  <?php if ($totalPages > 1): ?>
    <nav aria-label="Paginación">
      <ul class="pagination">
        <?php
          $qsBase = ($search !== '') ? '&q='.urlencode($search) : '';
          $prev = max(1, $page-1); $next = min($totalPages, $page+1);
        ?>
        <li class="<?= $page<=1?'disabled':''; ?>">
          <a href="admin_panel.php?page=<?= $prev . $qsBase ?>" aria-label="Anterior">
            <span aria-hidden="true">&laquo;</span>
          </a>
        </li>

        <?php for ($i=1; $i<=$totalPages; $i++): ?>
          <li class="<?= $i===$page?'active':''; ?>">
            <a href="admin_panel.php?page=<?= $i . $qsBase ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>

        <li class="<?= $page>=$totalPages?'disabled':''; ?>">
          <a href="admin_panel.php?page=<?= $next . $qsBase ?>" aria-label="Siguiente">
            <span aria-hidden="true">&raquo;</span>
          </a>
        </li>
      </ul>
    </nav>
  <?php endif; ?>

</div> <!-- /container-narrow -->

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
