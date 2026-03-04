<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: admin_page.php");
    exit;
}

require_once __DIR__ . '/config.php'; // expone $conn (mysqli)

$flash   = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

/**
 * Helper para escapar HTML
 */
function e($v) {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Helper para porcentajes
 */
function formatPct($val) {
    if ($val === null || $val === '') {
        return '—';
    }
    if (!is_numeric($val)) {
        return e((string)$val);
    }
    $float     = (float)$val;
    $formatted = (floor($float) == $float) ? number_format($float, 0) : number_format($float, 1);
    return $formatted . '%';
}

/**
 * Helper para ejecutar COUNT + SELECT de un sector
 * Devuelve ['rows' => [...], 'total' => N]
 *
 * $table      = nombre de la tabla (tecnic, social, etc)
 * $alias      = alias (t, s, p, e, l, se)
 * $idField    = campo PK de la tabla del sector (id_tecnic, id_social, ...)
 * $orderField = campo por el que se ordena (normalmente igual a PK)
 */
function fetchSector(mysqli $conn, string $table, string $alias, string $idField, string $orderField,
                     string $search, int $perPage, int $offset, bool $needCount = false): array {

    $data = ['rows' => [], 'total' => 0];

    // Construimos WHERE sobre works (id_work o name_project)
    $where  = '';
    $types  = '';
    $params = [];

    if ($search !== '') {
        if (ctype_digit($search)) {
            // Si es número, buscar por id_work exacto o por nombre
            $where  = "WHERE w.id_work = ? OR w.name_project LIKE ?";
            $types  = "is";
            $params = [(int)$search, "%{$search}%"];
        } else {
            $where  = "WHERE w.name_project LIKE ?";
            $types  = "s";
            $params = ["%{$search}%"];
        }
    }

    // COUNT opcional (solo lo usaremos en el primero, técnico)
    if ($needCount) {
        $sqlCount = "
            SELECT COUNT(*)
            FROM {$table} {$alias}
            INNER JOIN works w ON {$alias}.id_work = w.id_work
            {$where}
        ";
        $stmt = $conn->prepare($sqlCount);
        if ($stmt === false) {
            die("Error al preparar COUNT de {$table}: " . $conn->error);
        }
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $stmt->bind_result($total);
        $stmt->fetch();
        $stmt->close();
        $data['total'] = (int)$total;
    }

    // SELECT con JOIN a works para traer name_project
    $sql = "
        SELECT {$alias}.*, w.name_project
        FROM {$table} {$alias}
        INNER JOIN works w ON {$alias}.id_work = w.id_work
        {$where}
        ORDER BY {$alias}.{$orderField} DESC
        LIMIT ? OFFSET ?
    ";

    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        die("Error al preparar SELECT de {$table}: " . $conn->error);
    }

    $bindTypes  = $types . "ii";
    $bindParams = $params;
    $bindParams[] = $perPage;
    $bindParams[] = $offset;

    if ($bindTypes !== "ii") { // hay parámetros de búsqueda
        $stmt->bind_param($bindTypes, ...$bindParams);
    } else {
        // Solo límite y offset
        $stmt->bind_param("ii", $perPage, $offset);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $data['rows'] = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    return $data;
}

/* ========================
   OBTENER DATOS POR SECTOR
   ======================== */

// Técnico – aquí también calculamos el total de filas para paginación
$tecData   = fetchSector($conn, 'tecnic', 't', 'id_tecnic', 'id_tecnic', $search, $perPage, $offset, true);
$rowsTec   = $tecData['rows'];
$totalRows = $tecData['total'];
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page   = $totalPages;
    $offset = ($page - 1) * $perPage;
}

// Social
$socData  = fetchSector($conn, 'social', 's', 'id_social', 'id_social', $search, $perPage, $offset);
$rowsSoc  = $socData['rows'];

// Político
$polData  = fetchSector($conn, 'politic', 'p', 'id_politic', 'id_politic', $search, $perPage, $offset);
$rowsPol  = $polData['rows'];

// Ambiental
$envData  = fetchSector($conn, 'environment', 'e', 'id_environment', 'id_environment', $search, $perPage, $offset);
$rowsEnv  = $envData['rows'];

// Legal
$legData  = fetchSector($conn, 'legal', 'l', 'id_legal', 'id_legal', $search, $perPage, $offset);
$rowsLeg  = $legData['rows'];

// Socioeconómico
$seData   = fetchSector($conn, 'socioeconomic', 'se', 'id_socioeconomic', 'id_socioeconomic', $search, $perPage, $offset);
$rowsSe   = $seData['rows'];

/* ========================
   TABLA TOTAL POR OBRA
   Suma de percentage_TOTAL de cada sector
   ======================== */

// Construimos el mismo WHERE que en los sectores (sobre works)
$whereTotal  = '';
$typesTotal  = '';
$paramsTotal = [];

if ($search !== '') {
    if (ctype_digit($search)) {
        // Buscar por id_work exacto o por nombre de obra
        $whereTotal  = "WHERE w.id_work = ? OR w.name_project LIKE ?";
        $typesTotal  = "is";
        $paramsTotal = [(int)$search, "%{$search}%"];
    } else {
        $whereTotal  = "WHERE w.name_project LIKE ?";
        $typesTotal  = "s";
        $paramsTotal = ["%{$search}%"];
    }
}

$sqlTotal = "
    SELECT
      w.id_work,
      w.name_project,
      COALESCE(tot.pct_tecnic, 0) AS pct_tecnic,
      COALESCE(tot.pct_social, 0) AS pct_social,
      COALESCE(tot.pct_environment, 0) AS pct_environment,
      COALESCE(tot.pct_politic, 0) AS pct_politic,
      COALESCE(tot.pct_legal, 0) AS pct_legal,
      COALESCE(tot.pct_socio, 0) AS pct_socio,
      COALESCE(tot.pct_sum, 0) AS pct_sum
    FROM works w
    LEFT JOIN work_score_totals tot ON tot.id_work = w.id_work
    {$whereTotal}
    ORDER BY COALESCE(tot.pct_sum, 0) DESC, w.id_work DESC
    LIMIT ? OFFSET ?
";

$stmtTotal = $conn->prepare($sqlTotal);
if ($stmtTotal === false) {
    die("Error al preparar SELECT TOTAL: " . $conn->error);
}

$bindTypesTotal  = $typesTotal . "ii";
$bindParamsTotal = $paramsTotal;
$bindParamsTotal[] = $perPage;
$bindParamsTotal[] = $offset;

if ($typesTotal !== '') {
    $stmtTotal->bind_param($bindTypesTotal, ...$bindParamsTotal);
} else {
    $stmtTotal->bind_param("ii", $perPage, $offset);
}

$stmtTotal->execute();
$resTotal   = $stmtTotal->get_result();
$rowsTotal  = $resTotal ? $resTotal->fetch_all(MYSQLI_ASSOC) : [];
$stmtTotal->close();

// ========================
// GUARDAR TOTALES EN work_score_totals (UPSERT)
// ========================
if (!empty($rowsTotal)) {

    $sqlUpsert = "
      INSERT INTO work_score_totals
        (id_work, pct_tecnic, pct_social, pct_environment, pct_politic, pct_legal, pct_socio, pct_sum)
      VALUES
        (?, ?, ?, ?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE
        pct_tecnic = VALUES(pct_tecnic),
        pct_social = VALUES(pct_social),
        pct_environment = VALUES(pct_environment),
        pct_politic = VALUES(pct_politic),
        pct_legal = VALUES(pct_legal),
        pct_socio = VALUES(pct_socio),
        pct_sum = VALUES(pct_sum),
        updated_at = CURRENT_TIMESTAMP
    ";

    $stmtUpsert = $conn->prepare($sqlUpsert);
    if ($stmtUpsert === false) {
        die("Error al preparar UPSERT work_score_totals: " . $conn->error);
    }

    foreach ($rowsTotal as $r) {
        $id_work = (int)($r['id_work'] ?? 0);

        $pct_tecnic      = (float)($r['pct_tecnic'] ?? 0);
        $pct_social      = (float)($r['pct_social'] ?? 0);
        $pct_environment = (float)($r['pct_environment'] ?? 0);
        $pct_politic     = (float)($r['pct_politic'] ?? 0);
        $pct_legal       = (float)($r['pct_legal'] ?? 0);
        $pct_socio       = (float)($r['pct_socio'] ?? 0);
        $pct_sum         = (float)($r['pct_sum'] ?? 0);

        $stmtUpsert->bind_param(
            "iddddddd",
            $id_work,
            $pct_tecnic,
            $pct_social,
            $pct_environment,
            $pct_politic,
            $pct_legal,
            $pct_socio,
            $pct_sum
        );

        $stmtUpsert->execute();
    }

    $stmtUpsert->close();
}



// Para el TOTAL podrías hacer otra tabla o calcular sumas aquí; de momento
// lo dejamos para que tú definas la lógica de agregación.
$qsBase = ($search !== '') ? '&q=' . urlencode($search) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Puntuación de Obras</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="stylenavbar.css">
    <link rel="stylesheet" href="styleobrasadmin.css">
</head>
<body class="obras-admin">
<nav class="navbar navbar-default navbar-fixed-top" style="background-color:#58b7ff">
    <div class="container text-center">
        <a href="admin_page.php" class="navbar-brand-center">
            <img src="Imagenes/LogoCEA.png" style="width:250px;height:70px" alt="CEA Querétaro">
        </a>
        <h1 class="navbar-title" style="color:#fff">
            Sistema de Gestión de Obras Hídricas – PUNTUACIÓN OBRAS
        </h1>
        <ul class="nav nav-pills navbar-links">
            <li><a href="logout.php">Cerrar Sesión</a></li>
            <li><a href="admin_page.php">Inicio</a></li>
            <li><a href="obras_admin.php">Obras</a></li>
            <li class="active"><a href="puntuacion.php">Puntuación de Obras</a></li>
            <li><a href="admin_panel.php">Admin-Panel</a></li>
        </ul>
    </div>
</nav>

<div class="container-narrow">

    <?php if ($flash !== ''): ?>
        <div class="alert alert-success"><?= e($flash) ?></div>
    <?php endif; ?>

    <!-- TOOLBAR -->
    <form method="get" class="toolbar">
        <div class="row">
            <div class="col-sm-7">
                <div class="input-group input-group-lg">
                    <input type="text" name="q" class="form-control"
                          placeholder="Buscar por ID de obra o nombre de obra"
                          value="<?= e($search) ?>">
                    <span class="input-group-btn">
                        <button type="submit" class="btn btn-primary">
                            <span class="glyphicon glyphicon-search" aria-hidden="true"></span> Buscar
                        </button>
                    </span>
                </div>
            </div>
            <div class="col-sm-5 text-right" style="margin-top:8px;">
                <a href="ponderacion.php" class="btn btn-default btn-lg">Ponderación</a>
                <a href="editar_calificacion.php" class="btn btn-default btn-lg">Editar Calificaciones</a>
                <a href="puntuacion.php" class="btn btn-default btn-lg">Limpiar</a>
            </div>
        </div>
    </form>

    <!-- =========================
        TABLA TOTAL
        ========================= -->

      <div class="row">
    <div class="col-xs-12 col-md-12 col-lg-12">
      <div class="panel panel-default">
        <div class="panel-heading" style="background-color: #aeaeaeff">
          <strong>Puntuación de Obras TOTAL (por obra)</strong>
          <span class="pull-right">Página <?= (int)$page ?> de <?= (int)$totalPages ?></span>
        </div>

        <div class="table-scroll">
          <table class="table table-striped table-hover table-compact table-fixed" style="min-width:1000px;">
            <thead>
              <tr>
                <th class="wrap">ID Obra</th>
                <th class="wrap">Nombre de Obra</th>
                <th class="wrap">Técnico %</th>
                <th class="wrap">Social %</th>
                <th class="wrap">Ambiental %</th>
                <th class="wrap">Político %</th>
                <th class="wrap">Jurídico %</th>
                <th class="wrap">Socioeconómico %</th>
                <th class="wrap">Total (suma) %</th>
              </tr>
            </thead>

            <tbody>
            <?php if (!empty($rowsTotal)): ?>
              <?php foreach ($rowsTotal as $r): ?>
                <tr>
                  <td><?= (int)($r['id_work'] ?? 0) ?></td>
                  <td class="wrap"><?= e($r['name_project'] ?? '') ?></td>
                  <td><?= formatPct($r['pct_tecnic']       ?? null) ?></td>
                  <td><?= formatPct($r['pct_social']       ?? null) ?></td>
                  <td><?= formatPct($r['pct_environment']  ?? null) ?></td>
                  <td><?= formatPct($r['pct_politic']      ?? null) ?></td>
                  <td><?= formatPct($r['pct_legal']        ?? null) ?></td>
                  <td><?= formatPct($r['pct_socio']        ?? null) ?></td>
                  <td><?= formatPct($r['pct_sum']          ?? null) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="9" class="text-muted text-center">Sin resultados.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

    <!-- =========================
        TABLA TÉCNICO
        ========================= -->
    <div class="row">
      <div class="col-xs-12 col-md-12 col-lg-12">
        <div class="panel panel-default">
          <div class="panel-heading" style="background-color:#58b7ff">
            <strong>Puntuación de Obras Técnico</strong>
            <span class="pull-right">Página <?= (int)$page ?> de <?= (int)$totalPages ?></span>
          </div>

          <div class="table-scroll">
            <table class="table table-striped table-hover table-compact table-fixed" style="min-width:1000px;">
              <thead>
                <tr>
                  <th class="wrap">ID Puntuación</th>
                  <th class="wrap">ID Obra</th>
                  <th class="wrap">Nombre de Obra</th>
                  <th class="wrap">Importancia de la Obra</th>
                  <th class="wrap">Caudal Recuperado</th>
                  <th class="wrap">Problemática Actual</th>
                  <th class="wrap">Importancia de la Obra %</th>
                  <th class="wrap">Caudal Recuperado %</th>
                  <th class="wrap">Problemática Actual %</th>
                  <th class="wrap">Total %</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!empty($rowsTec)): ?>
                <?php foreach ($rowsTec as $r): ?>
                  <tr>
                    <td><?= (int)($r['id_tecnic'] ?? 0) ?></td>
                    <td><?= (int)($r['id_work'] ?? 0) ?></td>
                    <td class="wrap"><?= e($r['name_project'] ?? '') ?></td>
                    <td><?= e($r['work_importance'] ?? '') ?></td>
                    <td><?= e($r['caudal_recover'] ?? '') ?></td>
                    <td><?= e($r['actual_problematic'] ?? '') ?></td>
                    <td><?= formatPct($r['percentage_WI'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_CR'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_AP'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_TOTAL'] ?? null) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                  <tr><td colspan="10" class="text-muted text-center">Sin resultados.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- =========================
        TABLA SOCIAL
        ========================= -->
    <div class="row">
      <div class="col-xs-12 col-md-12 col-lg-12">
        <div class="panel panel-default">
          <div class="panel-heading" style="background-color:#fd95ff">
            <strong>Puntuación de Obras Social</strong>
          </div>

          <div class="table-scroll">
            <table class="table table-striped table-hover table-compact table-fixed" style="min-width:1000px;">
              <thead>
                <tr>
                  <th class="wrap">ID Puntuación</th>
                  <th class="wrap">ID Obra</th>
                  <th class="wrap">Nombre de Obra</th>
                  <th class="wrap">Necesidad del Servicio</th>
                  <th class="wrap">Riesgo Social</th>
                  <th class="wrap">Apoyo a la Marginación</th>
                  <th class="wrap">Necesidad del Servicio %</th>
                  <th class="wrap">Riesgo Social %</th>
                  <th class="wrap">Apoyo a la Marginación %</th>
                  <th class="wrap">Total %</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!empty($rowsSoc)): ?>
                <?php foreach ($rowsSoc as $r): ?>
                  <tr>
                    <td><?= (int)($r['id_social'] ?? 0) ?></td>
                    <td><?= (int)($r['id_work'] ?? 0) ?></td>
                    <td class="wrap"><?= e($r['name_project'] ?? '') ?></td>
                    <td><?= e($r['service_need'] ?? '') ?></td>
                    <td><?= e($r['social_risk'] ?? '') ?></td>
                    <td><?= e($r['marginal_support'] ?? '') ?></td>
                    <td><?= formatPct($r['percentage_SN'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_SR'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_MS'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_TOTAL'] ?? null) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                  <tr><td colspan="10" class="text-muted text-center">Sin resultados.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- =========================
        TABLA POLÍTICO
        ========================= -->
    <div class="row">
      <div class="col-xs-12 col-md-12 col-lg-12">
        <div class="panel panel-default">
          <div class="panel-heading" style="background-color:#ffbe75">
            <strong>Puntuación de Obras Político</strong>
          </div>

          <div class="table-scroll">
            <table class="table table-striped table-hover table-compact table-fixed" style="min-width:1000px;">
              <thead>
                <tr>
                  <th class="wrap">ID Puntuación</th>
                  <th class="wrap">ID Obra</th>
                  <th class="wrap">Nombre de Obra</th>
                  <th class="wrap">Impacto Político</th>
                  <th class="wrap">Compromiso</th>
                  <th class="wrap">Impacto Político %</th>
                  <th class="wrap">Compromiso %</th>
                  <th class="wrap">Total %</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!empty($rowsPol)): ?>
                <?php foreach ($rowsPol as $r): ?>
                  <tr>
                    <td><?= (int)($r['id_politic'] ?? 0) ?></td>
                    <td><?= (int)($r['id_work'] ?? 0) ?></td>
                    <td class="wrap"><?= e($r['name_project'] ?? '') ?></td>
                    <td><?= e($r['politic_impact'] ?? '') ?></td>
                    <td><?= e($r['compromise'] ?? '') ?></td>
                    <td><?= formatPct($r['percentage_PI'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_C'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_TOTAL'] ?? null) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                  <tr><td colspan="8" class="text-muted text-center">Sin resultados.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- =========================
        TABLA AMBIENTAL
        ========================= -->
    <div class="row">
      <div class="col-xs-12 col-md-12 col-lg-12">
        <div class="panel panel-default">
          <div class="panel-heading" style="background-color:#a1ff98">
            <strong>Puntuación de Obras Ambiental</strong>
          </div>

          <div class="table-scroll">
            <table class="table table-striped table-hover table-compact table-fixed" style="min-width:1000px;">
              <thead>
                <tr>
                  <th class="wrap">ID Puntuación</th>
                  <th class="wrap">ID Obra</th>
                  <th class="wrap">Nombre de Obra</th>
                  <th class="wrap">Beneficio Ambiental</th>
                  <th class="wrap">Riesgo a la Integridad a Corto Plazo</th>
                  <th class="wrap">Beneficio Ambiental %</th>
                  <th class="wrap">Riesgo a la Integridad a Corto Plazo %</th>
                  <th class="wrap">Total %</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!empty($rowsEnv)): ?>
                <?php foreach ($rowsEnv as $r): ?>
                  <tr>
                    <td><?= (int)($r['id_environment'] ?? 0) ?></td>
                    <td><?= (int)($r['id_work'] ?? 0) ?></td>
                    <td class="wrap"><?= e($r['name_project'] ?? '') ?></td>
                    <td><?= e($r['environment_benefit'] ?? '') ?></td>
                    <td><?= e($r['integrity_risk'] ?? '') ?></td>
                    <td><?= formatPct($r['percentage_EB'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_IR'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_TOTAL'] ?? null) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                  <tr><td colspan="8" class="text-muted text-center">Sin resultados.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- =========================
        TABLA JURÍDICO
        ========================= -->
    <div class="row">
      <div class="col-xs-12 col-md-12 col-lg-12">
        <div class="panel panel-default">
          <div class="panel-heading" style="background-color:#fc8e75">
            <strong>Puntuación de Obras Jurídico</strong>
          </div>

          <div class="table-scroll">
            <table class="table table-striped table-hover table-compact table-fixed" style="min-width:1000px;">
              <thead>
                <tr>
                  <th class="wrap">ID Puntuación</th>
                  <th class="wrap">ID Obra</th>
                  <th class="wrap">Nombre de Obra</th>
                  <th class="wrap">Permisos</th>
                  <th class="wrap">Derechos de Paso</th>
                  <th class="wrap">Permisos %</th>
                  <th class="wrap">Derechos de Paso %</th>
                  <th class="wrap">Total %</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!empty($rowsLeg)): ?>
                <?php foreach ($rowsLeg as $r): ?>
                  <tr>
                    <td><?= (int)($r['id_legal'] ?? 0) ?></td>
                    <td><?= (int)($r['id_work'] ?? 0) ?></td>
                    <td class="wrap"><?= e($r['name_project'] ?? '') ?></td>
                    <td><?= e($r['permissions'] ?? '') ?></td>
                    <td><?= e($r['pass_rights'] ?? '') ?></td>
                    <td><?= formatPct($r['percentage_P'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_PR'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_TOTAL'] ?? null) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                  <tr><td colspan="8" class="text-muted text-center">Sin resultados.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- =========================
        TABLA SOCIOECONÓMICO
        ========================= -->
    <div class="row">
      <div class="col-xs-12 col-md-12 col-lg-12">
        <div class="panel panel-default">
          <div class="panel-heading" style="background-color:#ebfc2d">
            <strong>Puntuación de Obras Socioeconómico</strong>
          </div>

          <div class="table-scroll">
            <table class="table table-striped table-hover table-compact table-fixed" style="min-width:1000px;">
              <thead>
                <tr>
                  <th class="wrap">ID Puntuación</th>
                  <th class="wrap">ID Obra</th>
                  <th class="wrap">Nombre de Obra</th>
                  <th class="wrap">Población (Habitantes)</th>
                  <th class="wrap">Población (Nivel 1–5)</th>
                  <th class="wrap">Valor (1–5)</th>
                  <th class="wrap">Inversión Per Cápita ($/hab)</th>
                  <th class="wrap">Categoría (1–5)</th>
                  <th class="wrap">Generación de Ingresos o Ahorros (1–5)</th>
                  <th class="wrap">Crecimiento Poblacional (1–5)</th>
                  <th class="wrap">PH + Población + Valor %</th>
                  <th class="wrap">Inversión + Categoría %</th>
                  <th class="wrap">Generación de Ingresos %</th>
                  <th class="wrap">Crecimiento Poblacional %</th>
                  <th class="wrap">Total %</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!empty($rowsSe)): ?>
                <?php foreach ($rowsSe as $r): ?>
                  <tr>
                    <td><?= (int)($r['id_socioeconomic'] ?? 0) ?></td>
                    <td><?= (int)($r['id_work'] ?? 0) ?></td>
                    <td class="wrap"><?= e($r['name_project'] ?? '') ?></td>
                    <td><?= e($r['poblation_hab'] ?? '') ?></td>
                    <td><?= e($r['poblation'] ?? '') ?></td>
                    <td><?= e($r['value'] ?? '') ?></td>
                    <td><?= e($r['invertion'] ?? '') ?></td>
                    <td><?= e($r['category'] ?? '') ?></td>
                    <td><?= e($r['income_generation'] ?? '') ?></td>
                    <td><?= e($r['poblation_grow'] ?? '') ?></td>
                    <td><?= formatPct($r['percentage_PH_P_V'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_I_C'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_IG'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_PG'] ?? null) ?></td>
                    <td><?= formatPct($r['percentage_TOTAL'] ?? null) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                  <tr><td colspan="15" class="text-muted text-center">Sin resultados.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Paginación (basada en el sector técnico) -->
    <?php if ($totalPages > 1): ?>
        <nav aria-label="Paginación">
            <ul class="pagination">
                <?php
                $prev = max(1, $page - 1);
                $next = min($totalPages, $page + 1);
                ?>
                <li class="<?= $page <= 1 ? 'disabled' : '' ?>">
                    <a href="puntuacion.php?page=<?= $prev . $qsBase ?>" aria-label="Anterior">
                        <span aria-hidden="true">&laquo;</span>
                    </a>
                </li>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="<?= $i === $page ? 'active' : '' ?>">
                        <a href="puntuacion.php?page=<?= $i . $qsBase ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <li class="<?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a href="puntuacion.php?page=<?= $next . $qsBase ?>" aria-label="Siguiente">
                        <span aria-hidden="true">&raquo;</span>
                    </a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>

</div>

<!-- FOOTER -->
<footer class="footer-custom">
  <div class="container text-center">
    <p>&copy; 2025 CEA &amp; Unidad de Planeación Estratégica</p>
  </div>
</footer>

<script>
(function(){
    var activated = false, threshold = 40;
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
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
</body>
</html>
