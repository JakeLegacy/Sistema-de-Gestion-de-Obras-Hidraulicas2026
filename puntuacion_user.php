<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'user') {
    header("Location: user_page.php");
    exit;
}

require 'config.php';

// Búsqueda
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

// Paginación
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Query para contar cuántas obras hay
if ($search !== '') {
    $stmtCount = $conn->prepare("
        SELECT COUNT(*)
        FROM works
        WHERE name_project LIKE CONCAT('%', ?, '%')
           OR municipality LIKE CONCAT('%', ?, '%')
           OR program LIKE CONCAT('%', ?, '%')
    ");
    $stmtCount->bind_param("sss", $search, $search, $search);
} else {
    $stmtCount = $conn->prepare("SELECT COUNT(*) FROM works");
}

$stmtCount->execute();
$stmtCount->bind_result($totalRows);
$stmtCount->fetch();
$stmtCount->close();

$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

// Query principal
if ($search !== '') {
    $stmt = $conn->prepare("
        SELECT *
        FROM works
        WHERE name_project LIKE CONCAT('%', ?, '%')
           OR municipality LIKE CONCAT('%', ?, '%')
           OR program LIKE CONCAT('%', ?, '%')
        ORDER BY id_work DESC
        LIMIT ?, ?
    ");
    $stmt->bind_param("sssii", $search, $search, $search, $offset, $perPage);
} else {
    $stmt = $conn->prepare("SELECT * FROM works ORDER BY id_work DESC LIMIT ?, ?");
    $stmt->bind_param("ii", $offset, $perPage);
}

$stmt->execute();
$result = $stmt->get_result();

// Obtener id_user y direction del usuario logueado
$email = $_SESSION['email'];

$stmtU = $conn->prepare("SELECT id_user, direction FROM users WHERE email = ? LIMIT 1");
$stmtU->bind_param("s", $email);
$stmtU->execute();
$stmtU->bind_result($id_user, $user_direction);
$stmtU->fetch();
$stmtU->close();

if (!$id_user || !$user_direction) {
    die("No se pudo obtener id_user o dirección del usuario.");
}

/* =========================================================
   DETERMINAR GRUPO Y OBRAS YA CALIFICADAS (para bloquear botón)
   ========================================================= */
$group = null;

switch ($user_direction) {
    case 'UPE':
        $group = 'socioeconomic';
        break;

    case 'DDHE':
    case 'DDD':
    case 'DGAOT':
    case 'DDAS': // <-- si también aplica
        $group = 'tech_env';
        break;

    case 'DGAEI':
        $group = 'soc_pol';
        break;

    case 'DDC':
        $group = 'legal';
        break;

    default:
        $group = null;
        break;
}

if (!$group) {
    die("Tu dirección no tiene permisos para calificar.");
}

$completedWorks = []; // [id_work => true]

// IMPORTANTE:
// - Para técnico/ambiental: si existe registro en tecnic O environment, ya se considera completado para TODO el grupo.
// - Para social/politic: si existe registro en social O politic, completado para TODO el grupo.
// - Para los demás: solo su tabla.

if ($group === 'tech_env') {
    $sqlDone = "SELECT id_work FROM tecnic UNION SELECT id_work FROM environment";
    $resDone = $conn->query($sqlDone);
    if ($resDone) {
        while ($row = $resDone->fetch_assoc()) {
            $completedWorks[(int)$row['id_work']] = true;
        }
        $resDone->close();
    }
} elseif ($group === 'socioeconomic') {
    $sqlDone = "SELECT id_work FROM socioeconomic";
    $resDone = $conn->query($sqlDone);
    if ($resDone) {
        while ($row = $resDone->fetch_assoc()) {
            $completedWorks[(int)$row['id_work']] = true;
        }
        $resDone->close();
    }
} elseif ($group === 'soc_pol') {
    $sqlDone = "SELECT id_work FROM social UNION SELECT id_work FROM politic";
    $resDone = $conn->query($sqlDone);
    if ($resDone) {
        while ($row = $resDone->fetch_assoc()) {
            $completedWorks[(int)$row['id_work']] = true;
        }
        $resDone->close();
    }
} elseif ($group === 'legal') {
    $sqlDone = "SELECT id_work FROM legal";
    $resDone = $conn->query($sqlDone);
    if ($resDone) {
        while ($row = $resDone->fetch_assoc()) {
            $completedWorks[(int)$row['id_work']] = true;
        }
        $resDone->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Puntuación User</title>

  <!-- Bootstrap 3 -->
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
  <!-- Estilos del dashboard/admin -->
  <link rel="stylesheet" href="stylegeneral.css">
  <link rel="stylesheet" href="stylenavbar.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-default navbar-fixed-top" style="background-color:#58b7ff">
  <div class="container text-center">
    <a href="user_page.php" class="navbar-brand-center">
      <img src="Imagenes/LogoCEA.png" style="width:250px;height:70px" alt="CEA Querétaro">
    </a>

    <h1 class="navbar-title" style="color:#fff">
      Sistema de Gestión de Obras Hídricas – PANEL DE OBRAS USER
    </h1>

    <ul class="nav nav-pills navbar-links">
      <li><a href="logout.php">Cerrar Sesión</a></li>
      <li><a href="user_page.php">Inicio</a></li>
      <li class="active"><a href="puntuacion_user.php">Obras</a></li>
    </ul>
  </div>
</nav>

<div class="container" style="margin-top:130px; width:100%">

  <div class="panel panel-primary panel-custom">

    <div class="panel-heading text-center">
      <h3 class="panel-title">Tablero de Obras</h3>
      <small style="color:#fff;">
        Tu dirección: <strong><?= htmlspecialchars($user_direction) ?></strong>
      </small>
    </div>

    <div class="panel-body">

      <!-- BOTONES SUPERIORES -->
      <div class="text-center" style="margin-bottom:20px;">
        <a href="puntuacion_user.php" class="btn btn-default">Limpiar</a>
        <a href="obras_user_register.php" class="btn btn-success">Registrar Obra</a>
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
              <th>Esquema Hidraulico</th>
              <th style="width:190px; text-align:center;">Acción</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($obra = $result->fetch_assoc()): ?>
              <?php
                $idw  = (int)$obra['id_work'];
                $done = isset($completedWorks[$idw]);

                $requestedDir = strtoupper(trim((string)($obra['user_requires'] ?? '')));

                // LÓGICA DE PERMISOS:
                // - Si la obra fue requerida por una dirección TECH_ENV, SOLO esa dirección puede calificarla
                // - Si la obra fue requerida por otra dirección, CUALQUIER dirección puede calificarla
                $techEnvDirs = ['DDHE', 'DDD', 'DGAOT', 'DDAS'];
                
                if (in_array($requestedDir, $techEnvDirs, true)) {
                    // La obra fue requerida por una dirección técnico-ambiental
                    // Solo esa dirección puede calificarla
                    $canByRequester = (strtoupper($user_direction) === $requestedDir);
                } else {
                    // La obra fue requerida por otra dirección o está vacía
                    // Cualquier dirección puede calificarla
                    $canByRequester = true;
                }

              ?>
              <tr>
                <td><?= $idw ?></td>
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
                <td class="text-center">
                  <?php if (!empty($obra['diameter_tube'])): ?>
                      <a href="view_diameter_pdf.php?id_work=<?= $idw ?>" 
                        class="btn btn-info btn-sm" target="_blank">
                        <span class="glyphicon glyphicon-file"></span> Ver PDF
                      </a>
                  <?php else: ?>
                      <span class="text-muted">Sin PDF</span>
                  <?php endif; ?>
                </td>


                <!-- ACCIONES -->
                <td class="text-center">
                  <?php if (!$canByRequester): ?>
                      <button class="btn btn-default btn-sm" disabled
                              title="Esta obra la debe calificar la dirección que la solicitó (<?= htmlspecialchars($requestedDir) ?>).">
                        <span class="glyphicon glyphicon-ban-circle"></span> No te corresponde
                      </button>

                  <?php elseif ($done): ?>
                      <button class="btn btn-success btn-sm" disabled>
                        <span class="glyphicon glyphicon-ok"></span> Completado
                      </button>

                  <?php else: ?>
                      <a href="obras_mark.php?id=<?= $idw ?>" class="btn btn-warning btn-sm">
                        <span class="glyphicon glyphicon-stats"></span> Calificar
                      </a>
                  <?php endif; ?>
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
            <a href="?page=<?= max(1, $page-1) ?>&q=<?= urlencode($search) ?>">«</a>
          </li>

          <?php for ($i=1; $i <= $totalPages; $i++): ?>
            <li class="<?= $page == $i ? 'active' : '' ?>">
              <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>"><?= $i ?></a>
            </li>
          <?php endfor; ?>

          <li class="<?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a href="?page=<?= min($totalPages, $page+1) ?>&q=<?= urlencode($search) ?>">»</a>
          </li>
        </ul>
      </div>


<!-- FOOTER -->
<footer class="footer-custom">
  <div class="container text-center">
    <p>&copy; 2025 CEA &amp; Unidad de Planeación Estratégica</p>
  </div>
</footer>



<!-- Script overlap navbar -->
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
<?php
$stmt->close();
$conn->close();
?>