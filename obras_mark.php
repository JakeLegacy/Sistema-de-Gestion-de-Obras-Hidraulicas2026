<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: user_page.php");
    exit;
}

require 'config.php'; // aquí tienes tu $conn

// 1. Validar id de obra
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    die("ID de obra inválido.");
}
$id_work = (int) $_GET['id'];

// 2. Obtener dirección del usuario logueado
$email = $_SESSION['email'];

$stmtUser = $conn->prepare("SELECT direction FROM users WHERE email = ?");
$stmtUser->bind_param("s", $email);
$stmtUser->execute();
$stmtUser->bind_result($user_direction);
$stmtUser->fetch();
$stmtUser->close();

if (!$user_direction) {
    die("No se pudo obtener la dirección del usuario.");
}

// 3. Obtener datos básicos de la obra
$stmtWork = $conn->prepare("SELECT * FROM works WHERE id_work = ?");
$stmtWork->bind_param("i", $id_work);
$stmtWork->execute();
$resultWork = $stmtWork->get_result();
$obra = $resultWork->fetch_assoc();
$stmtWork->close();

// ==============================
// VALIDACIÓN DIRECCIÓN SOLICITANTE
// ==============================

// Dirección que solicitó la obra
$requestedDir = strtoupper(trim((string)($obra['user_requires'] ?? '')));

// Direcciones del bloque técnico/ambiental
$techEnv = ['DDHE','DDD','DGAOT','DDAS'];

// VALIDACIÓN DE PERMISOS:
// - Si la obra fue requerida por una dirección TECH_ENV, SOLO esa dirección puede calificarla
// - Si la obra fue requerida por otra dirección, CUALQUIER dirección puede calificarla
if (in_array($requestedDir, $techEnv, true)) {
    // La obra fue requerida por una dirección técnico-ambiental
    // Solo esa dirección puede calificarla
    if (strtoupper($user_direction) !== $requestedDir) {
        die("No tienes permiso para calificar esta obra. Solo " . htmlspecialchars($requestedDir) . " puede calificarla (fue requerida por ellos).");
    }
}
// Si no es una dirección tech_env la que requirió, cualquier dirección puede calificar


if (!$obra) {
    die("La obra no existe.");
}

// 4. Mapear dirección → secciones que puede calificar
// Claves de sección alineadas a tus tablas: tecnic, environment, social, politic, legal, socioeconomic

$allowedSections = [];

switch ($user_direction) {
    case 'UPE':
        // Solo SOCIOECONÓMICO
        $allowedSections = ['socioeconomic'];
        break;

    case 'DDHE':
    case 'DDD':
    case 'DDS':
    case 'DGAPRA':
    case 'DDAS':
        // Técnico y Ambiental
        $allowedSections = ['tecnic', 'environment'];
        break;

    case 'DGAEI':
        // Social y Político
        $allowedSections = ['social', 'politic'];
        break;

    case 'DDC':
        // Jurídico
        $allowedSections = ['legal'];
        break;

    default:
        $allowedSections = [];
        break;
}

// 5) Detectar qué secciones YA fueron calificadas para esta obra (por quien sea)
$rated = [];

$checks = [
    'tecnic'        => "SELECT 1 FROM tecnic WHERE id_work = ? LIMIT 1",
    'environment'   => "SELECT 1 FROM environment WHERE id_work = ? LIMIT 1",
    'social'        => "SELECT 1 FROM social WHERE id_work = ? LIMIT 1",
    'politic'       => "SELECT 1 FROM politic WHERE id_work = ? LIMIT 1",
    'legal'         => "SELECT 1 FROM legal WHERE id_work = ? LIMIT 1",
    'socioeconomic' => "SELECT 1 FROM socioeconomic WHERE id_work = ? LIMIT 1",
];

foreach ($allowedSections as $sec) {
    if (!isset($checks[$sec])) continue;

    $stmtChk = $conn->prepare($checks[$sec]);
    $stmtChk->bind_param("i", $id_work);
    $stmtChk->execute();
    $stmtChk->store_result();

    if ($stmtChk->num_rows > 0) {
        $rated[] = $sec;
    }
    $stmtChk->close();
}

// Solo dejamos como “permitidas” las secciones que todavía NO están calificadas
$allowedSections = array_values(array_diff($allowedSections, $rated));
$puedeCalificar = !empty($allowedSections);


$puedeCalificar = !empty($allowedSections);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Calificar Obra</title>

  <!-- Bootstrap 3 -->
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
  <!-- Estilos -->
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
      Sistema de Gestión de Obras Hídricas – CALIFICAR OBRA
    </h1>

    <ul class="nav nav-pills navbar-links">
      <li><a href="logout.php">Cerrar Sesión</a></li>
      <li><a href="user_page.php">Inicio</a></li>
      <li><a href="puntuacion_user.php">Obras</a></li>
    </ul>
  </div>
</nav>

<div class="container" style="margin-top:130px; max-width:900px;">

  <!-- Info de la obra -->
  <div class="panel panel-info">
    <div class="panel-heading">
      <h3 class="panel-title">
        Obra #<?= (int)$obra['id_work'] ?> – <?= htmlspecialchars($obra['name_project']) ?>
      </h3>
    </div>
    <div class="panel-body">
      <p><strong>Municipio:</strong> <?= htmlspecialchars($obra['municipality']) ?></p>
      <p><strong>Programa:</strong> <?= htmlspecialchars($obra['program']) ?></p>
      <p><strong>Usuario que Requiere:</strong> <?= htmlspecialchars($obra['user_requires']) ?></p>
      <p><strong>Memo Referencia:</strong> <?= htmlspecialchars($obra['memo_reference']) ?></p>
      <p><strong>¿Cuenta con proyecto?:</strong> <?= $obra['counts_project'] ?></p>
      <p><strong>Número de expediente:</strong> <?= htmlspecialchars($obra['expedient_no']) ?></p>
      <p><strong>Folio:</strong> <?= $obra['folio'] ?></p>
      <p><strong>Habitantes Beneficiados:</strong> <?= htmlspecialchars($obra['benefited_inhabitants']) ?></p>
      <p><strong>Bloque:</strong> <?= htmlspecialchars($obra['block']) ?></p>
      <p><strong>Sub-Bloque:</strong> <?= htmlspecialchars($obra['sub_block']) ?></p>
      <p><strong>Costo (en MDP):</strong> <?= $obra['cost_MDP'] ?></p>
      <p><strong>Tu dirección:</strong> <?= htmlspecialchars($user_direction) ?></p>
    </div>
  </div>

  <?php if (!$puedeCalificar): ?>
    <div class="alert alert-warning text-center">
      Esta obra ya fue calificada en tu(s) rubro(s) por otra cuenta de tu misma área.
    </div>
  <?php else: ?>



    <!-- FORMULARIO PRINCIPAL -->
    <form method="post" action="insert_user_mark.php" class="panel panel-primary">
      <div class="panel-heading">
        <h3 class="panel-title">Calificación de la obra</h3>
      </div>
      <div class="panel-body">
        <input type="hidden" name="id_work" value="<?= (int)$obra['id_work'] ?>">
        <input type="hidden" name="direction" value="<?= htmlspecialchars($user_direction) ?>">

        <?php if (in_array('socioeconomic', $allowedSections)): ?>
          <!-- ========== BLOQUE SOCIOECONÓMICO (UPE) ========== -->
          <h4>Socioeconómico (UPE)</h4>

        <div class="form-group">
            <label> Población (Habitantes) (Número entero) </label>
            <input type="text" name="poblacionhab" class="form-control" required>
        </div>

          <div class="form-group">
            <label>Población (1–5)</label>
            <select name="poblacion" class="form-control" required>
              <option value="">Selecciona...</option>
              <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="form-group">
            <label>Valor (1–5)</label>
            <select name="valor" class="form-control" required>
              <option value="">Selecciona...</option>
              <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="form-group">
            <label>Inversión per Cápita ($/hab)</label>
            <input type="text" name="inversion" class="form-control" required>
          </div>

        <div class="form-group">
            <label>Categoria (1-5)</label>
            <select name="categoria" class="form-control" required>
            <option value="">Selecciona...</option>
            <?php for ($i=1; $i<=5; $i++): ?>
            <option value="<?= $i ?>"><?= $i ?></option>
            <?php endfor; ?>
        </select>
        </div>

        <div class="form-group">
            <label>Generación de ingresos o ahorros (1-5)</label>
            <select name="generacion" class="form-control" required>
            <option value="">Selecciona...</option>
            <?php for ($i=1; $i<=5; $i++): ?>
            <option value="<?= $i ?>"><?= $i ?></option>
            <?php endfor; ?>
        </select>    

        
        <div class="form-group">
            <label>Crecimiento poblacional (1-5)</label>
            <select name="crecimiento" class="form-control" required>
            <option value="">Selecciona...</option>
            <?php for ($i=1; $i<=5; $i++): ?>
            <option value="<?= $i ?>"><?= $i ?></option>
            <?php endfor; ?>
        </select>    

          <hr>
        <?php endif; ?>

        <?php if (in_array('tecnic', $allowedSections)): ?>
          <!-- ========== BLOQUE TÉCNICO ========== -->
          <h4>Técnico</h4>

          <div class="form-group">
            <label>Importancia de la obra (1–5)</label>
            <select name="importancia" class="form-control" required>
              <option value="">Selecciona...</option>
              <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="form-group">
            <label>Caudal recuperado (1–5)</label>
            <select name="caudal" class="form-control" required>
              <option value="">Selecciona...</option>
              <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="form-group">
            <label>Problematica actual (1-5)</label>
            <select name="problematica" class="form-control" required>
              <option value="">Selecciona...</option>
              <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <hr>
        <?php endif; ?>

        <?php if (in_array('environment', $allowedSections)): ?>
          <!-- ========== BLOQUE AMBIENTAL ========== -->
          <h4>Ambiental</h4>

          <div class="form-group">
            <label>Impacto ambiental (1–5)</label>
            <select name="impactoambiental" class="form-control" required>
              <option value="">Selecciona...</option>
              <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="form-group">
            <label>Compromiso (1–5)</label>
            <select name="compromisoambiental" class="form-control" required>
              <option value="">Selecciona...</option>
              <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <hr>
        <?php endif; ?>

        <?php if (in_array('social', $allowedSections)): ?>
          <!-- ========== BLOQUE SOCIAL ========== -->
          <h4>Social</h4>

        <div class="form-group">
            <label>Necesidad del servicio (1-5)</label>
            <select name="necesidad" class="form-control" required>
              <option value="">Selecciona...</option>
            <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

        <div class="form-group">
            <label>Riesgo social (1-5)</label>
            <select name="riesgo" class="form-control" required>
              <option value="">Selecciona...</option>
              <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

        <div class="form-group">
        <label>Apoyo a la marginación (1-5)</label>
        <select name="apoyo" class="form-control" required>
            <option value="">Selecciona...</option>
            <?php for ($i=1; $i<=5; $i++): ?>
            <option value="<?= $i ?>"><?= $i ?></option>
            <?php endfor; ?>
        </select>
        </div>    

          <hr>
        <?php endif; ?>

        <?php if (in_array('politic', $allowedSections)): ?>
          <!-- ========== BLOQUE POLÍTICO ========== -->
          <h4>Político</h4>

          <div class="form-group">
            <label>Impacto político (1–5)</label>
            <select name="impactopolitico" class="form-control" required>
              <option value="">Selecciona...</option>
              <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

            <div class="form-group">
            <label>Compromiso (1–5)</label>
            <select name="compromiso" class="form-control" required>
              <option value="">Selecciona...</option>
              <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <hr>
        <?php endif; ?>

        <?php if (in_array('legal', $allowedSections)): ?>
          <!-- ========== BLOQUE JURÍDICO ========== -->
          <h4>Jurídico</h4>

          <div class="form-group">
            <label>Permisos (1–5)</label>
            <select name="permisos" class="form-control" required>
              <option value="">Selecciona...</option>
              <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="form-group">
            <label>Derechos de paso (1–5)</label>
            <select name="leg_riesgo" class="form-control" required>
              <option value="">Selecciona...</option>
              <?php for ($i=1; $i<=5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <hr>
        <?php endif; ?>

        <div class="text-center">
          <button type="submit" class="btn btn-primary btn-lg">
            Guardar calificación
          </button>
          <a href="puntuacion_user.php" class="btn btn-default btn-lg">
            Cancelar
          </a>
        </div>

      </div>
    </form>

  <?php endif; ?>

</div>

<div>
    <!-- FOOTER -->
    <footer class="footer-custom">
    <div class="container text-center">
    <p>&copy; 2025 CEA &amp; Unidad de Planeación Estratégica</p>
    </div>
    </footer>
</div>

<script>
  // Efecto overlap del navbar
  (function(){
    var activated = false;
    var threshold = 40;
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
    onScroll();
  })();
</script>

<!-- JS Bootstrap -->
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
</body>
</html>
