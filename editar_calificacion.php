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

/**
 * Helper para escapar HTML
 */
function e($v) {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Obtener lista de obras
 */
function getWorks(mysqli $conn): array {
    $sql = "SELECT id_work, name_project FROM works ORDER BY name_project ASC";
    $res = $conn->query($sql);
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

/**
 * Obtener todas las calificaciones de una obra
 */
function getScoresForWork(mysqli $conn, int $id_work): array {
    $scores = [
        'tecnic'        => null,
        'social'        => null,
        'politic'       => null,
        'environment'   => null,
        'legal'         => null,
        'socioeconomic' => null,
    ];

    // Técnico
    $stmt = $conn->prepare("SELECT * FROM tecnic WHERE id_work = ?");
    $stmt->bind_param("i", $id_work);
    $stmt->execute();
    $res = $stmt->get_result();
    $scores['tecnic'] = $res->fetch_assoc();
    $stmt->close();

    // Social
    $stmt = $conn->prepare("SELECT * FROM social WHERE id_work = ?");
    $stmt->bind_param("i", $id_work);
    $stmt->execute();
    $res = $stmt->get_result();
    $scores['social'] = $res->fetch_assoc();
    $stmt->close();

    // Político
    $stmt = $conn->prepare("SELECT * FROM politic WHERE id_work = ?");
    $stmt->bind_param("i", $id_work);
    $stmt->execute();
    $res = $stmt->get_result();
    $scores['politic'] = $res->fetch_assoc();
    $stmt->close();

    // Ambiental
    $stmt = $conn->prepare("SELECT * FROM environment WHERE id_work = ?");
    $stmt->bind_param("i", $id_work);
    $stmt->execute();
    $res = $stmt->get_result();
    $scores['environment'] = $res->fetch_assoc();
    $stmt->close();

    // Legal
    $stmt = $conn->prepare("SELECT * FROM legal WHERE id_work = ?");
    $stmt->bind_param("i", $id_work);
    $stmt->execute();
    $res = $stmt->get_result();
    $scores['legal'] = $res->fetch_assoc();
    $stmt->close();

    // Socioeconómico
    $stmt = $conn->prepare("SELECT * FROM socioeconomic WHERE id_work = ?");
    $stmt->bind_param("i", $id_work);
    $stmt->execute();
    $res = $stmt->get_result();
    $scores['socioeconomic'] = $res->fetch_assoc();
    $stmt->close();

    return $scores;
}

/**
 * Obtener nombre de une obra
 */
function getWorkName(mysqli $conn, int $id_work): string {
    $stmt = $conn->prepare("SELECT name_project FROM works WHERE id_work = ?");
    $stmt->bind_param("i", $id_work);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row['name_project'] ?? 'Obra desconocida';
}

// Variables iniciales
$works      = getWorks($conn);
$id_work    = (int)($_GET['id_work'] ?? 0);
$work_name  = '';
$scores     = [];

if ($id_work > 0) {
    $work_name = getWorkName($conn, $id_work);
    $scores = getScoresForWork($conn, $id_work);
}

// Procesar actualización del formulario
$error_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id_work > 0) {
    
    // Actualizar TÉCNICO
    if (!empty($_POST['tecnic_update'])) {
        $id_tecnic = (int)($_POST['id_tecnic'] ?? 0);
        if ($id_tecnic > 0) {
            $stmt = $conn->prepare("
                UPDATE tecnic 
                SET work_importance = ?, 
                    caudal_recover = ?, 
                    actual_problematic = ?,
                    percentage_WI = ?,
                    percentage_CR = ?,
                    percentage_AP = ?,
                    percentage_TOTAL = ?
                WHERE id_tecnic = ? AND id_work = ?
            ");
            $wi_pct  = round((float)($_POST['percentage_WI'] ?? 0), 2);
            $cr_pct  = round((float)($_POST['percentage_CR'] ?? 0), 2);
            $ap_pct  = round((float)($_POST['percentage_AP'] ?? 0), 2);
            $total   = round($wi_pct + $cr_pct + $ap_pct, 2);
            
            $stmt->bind_param(
                "sssddddii",
                $_POST['work_importance'],
                $_POST['caudal_recover'],
                $_POST['actual_problematic'],
                $wi_pct,
                $cr_pct,
                $ap_pct,
                $total,
                $id_tecnic,
                $id_work
            );
            $stmt->execute();
            $stmt->close();
        }
    }

    // Actualizar SOCIAL
    if (!empty($_POST['social_update'])) {
        $id_social = (int)($_POST['id_social'] ?? 0);
        if ($id_social > 0) {
            $stmt = $conn->prepare("
                UPDATE social 
                SET service_need = ?, 
                    social_risk = ?, 
                    marginal_support = ?,
                    percentage_SN = ?,
                    percentage_SR = ?,
                    percentage_MS = ?,
                    percentage_TOTAL = ?
                WHERE id_social = ? AND id_work = ?
            ");
            $sn_pct  = round((float)($_POST['percentage_SN'] ?? 0), 2);
            $sr_pct  = round((float)($_POST['percentage_SR'] ?? 0), 2);
            $ms_pct  = round((float)($_POST['percentage_MS'] ?? 0), 2);
            $total   = round($sn_pct + $sr_pct + $ms_pct, 2);
            
            $stmt->bind_param(
                "sssddddii",
                $_POST['service_need'],
                $_POST['social_risk'],
                $_POST['marginal_support'],
                $sn_pct,
                $sr_pct,
                $ms_pct,
                $total,
                $id_social,
                $id_work
            );
            $stmt->execute();
            $stmt->close();
        }
    }

    // Actualizar POLÍTICO
    if (!empty($_POST['politic_update'])) {
        $id_politic = (int)($_POST['id_politic'] ?? 0);
        if ($id_politic > 0) {
            $stmt = $conn->prepare("
                UPDATE politic 
                SET politic_impact = ?, 
                    compromise = ?,
                    percentage_PI = ?,
                    percentage_C = ?,
                    percentage_TOTAL = ?
                WHERE id_politic = ? AND id_work = ?
            ");
            $pi_pct  = round((float)($_POST['percentage_PI'] ?? 0), 2);
            $c_pct   = round((float)($_POST['percentage_C'] ?? 0), 2);
            $total   = round($pi_pct + $c_pct, 2);
            
            $stmt->bind_param(
                "ssdddii",
                $_POST['politic_impact'],
                $_POST['compromise'],
                $pi_pct,
                $c_pct,
                $total,
                $id_politic,
                $id_work
            );
            $stmt->execute();
            $stmt->close();
        }
    }

    // Actualizar AMBIENTAL
    if (!empty($_POST['environment_update'])) {
        $id_environment = (int)($_POST['id_environment'] ?? 0);
        if ($id_environment > 0) {
            $stmt = $conn->prepare("
                UPDATE environment 
                SET environment_benefit = ?, 
                    integrity_risk = ?,
                    percentage_EB = ?,
                    percentage_IR = ?,
                    percentage_TOTAL = ?
                WHERE id_environment = ? AND id_work = ?
            ");
            $eb_pct  = round((float)($_POST['percentage_EB'] ?? 0), 2);
            $ir_pct  = round((float)($_POST['percentage_IR'] ?? 0), 2);
            $total   = round($eb_pct + $ir_pct, 2);
            
            $stmt->bind_param(
                "ssdddii",
                $_POST['environment_benefit'],
                $_POST['integrity_risk'],
                $eb_pct,
                $ir_pct,
                $total,
                $id_environment,
                $id_work
            );
            $stmt->execute();
            $stmt->close();
        }
    }

    // Actualizar LEGAL
    if (!empty($_POST['legal_update'])) {
        $id_legal = (int)($_POST['id_legal'] ?? 0);
        if ($id_legal > 0) {
            $stmt = $conn->prepare("
                UPDATE legal 
                SET permissions = ?, 
                    pass_rights = ?,
                    percentage_P = ?,
                    percentage_PR = ?,
                    percentage_TOTAL = ?
                WHERE id_legal = ? AND id_work = ?
            ");
            $p_pct   = round((float)($_POST['percentage_P'] ?? 0), 2);
            $pr_pct  = round((float)($_POST['percentage_PR'] ?? 0), 2);
            $total   = round($p_pct + $pr_pct, 2);
            
            $stmt->bind_param(
                "ssdddii",
                $_POST['permissions'],
                $_POST['pass_rights'],
                $p_pct,
                $pr_pct,
                $total,
                $id_legal,
                $id_work
            );
            $stmt->execute();
            $stmt->close();
        }
    }

    // Actualizar SOCIOECONÓMICO
    if (!empty($_POST['socioeconomic_update'])) {
        $id_socioeconomic = (int)($_POST['id_socioeconomic'] ?? 0);
        if ($id_socioeconomic > 0) {
            $stmt = $conn->prepare("
                UPDATE socioeconomic 
                SET poblation_hab = ?, 
                    poblation = ?, 
                    value = ?,
                    invertion = ?,
                    category = ?,
                    income_generation = ?,
                    poblation_grow = ?,
                    percentage_PH_P_V = ?,
                    percentage_I_C = ?,
                    percentage_IG = ?,
                    percentage_PG = ?,
                    percentage_TOTAL = ?
                WHERE id_socioeconomic = ? AND id_work = ?
            ");
            $pv_pct  = round((float)($_POST['percentage_PH_P_V'] ?? 0), 2);
            $ic_pct  = round((float)($_POST['percentage_I_C'] ?? 0), 2);
            $ig_pct  = round((float)($_POST['percentage_IG'] ?? 0), 2);
            $pg_pct  = round((float)($_POST['percentage_PG'] ?? 0), 2);
            $total   = round($pv_pct + $ic_pct + $ig_pct + $pg_pct, 2);
            
            $stmt->bind_param(
                "sssssssdddddii",
                $_POST['poblation_hab'],
                $_POST['poblation'],
                $_POST['value'],
                $_POST['invertion'],
                $_POST['category'],
                $_POST['income_generation'],
                $_POST['poblation_grow'],
                $pv_pct,
                $ic_pct,
                $ig_pct,
                $pg_pct,
                $total,
                $id_socioeconomic,
                $id_work
            );
            $stmt->execute();
            $stmt->close();
        }
    }

    // Recargar datos después de actualizar
    $scores = getScoresForWork($conn, $id_work);
    $_SESSION['flash'] = 'Calificaciones actualizadas correctamente.';
    header("Location: editar_calificacion.php?id_work=" . $id_work);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Calificaciones</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="stylenavbar.css">
    <link rel="stylesheet" href="styleobrasadmin.css">
    <style>
        .form-section {
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .form-section h3 {
            margin-top: 0;
            border-bottom: 3px solid;
            padding-bottom: 10px;
        }
        .tecnic-header { border-color: #58b7ff; color: #58b7ff; }
        .social-header { border-color: #fd95ff; color: #fd95ff; }
        .politic-header { border-color: #ffbe75; color: #ffbe75; }
        .environment-header { border-color: #a1ff98; color: #a1ff98; }
        .legal-header { border-color: #fc8e75; color: #fc8e75; }
        .socioeconomic-header { border-color: #ebfc2d; color: #ebfc2d; }
        .input-group-addon { background-color: #f0f0f0; }
        .btn-group-vertical { width: 100%; margin-top: 10px; }
        .alert-danger { margin-top: 20px; }
    </style>
</head>
<body class="obras-admin">
<nav class="navbar navbar-default navbar-fixed-top" style="background-color:#58b7ff">
    <div class="container text-center">
        <a href="admin_page.php" class="navbar-brand-center">
            <img src="Imagenes/LogoCEA.png" style="width:250px;height:70px" alt="CEA Querétaro">
        </a>
        <h1 class="navbar-title" style="color:#fff">
            Sistema de Gestión de Obras Hídricas – EDITAR CALIFICACIONES
        </h1>
        <ul class="nav nav-pills navbar-links">
            <li><a href="logout.php">Cerrar Sesión</a></li>
            <li><a href="admin_page.php">Inicio</a></li>
            <li><a href="obras_admin.php">Obras</a></li>
            <li><a href="puntuacion.php">Puntuación de Obras</a></li>
            <li class="active"><a href="editar_calificacion.php">Editar Calificaciones</a></li>
        </ul>
    </div>
</nav>

<div class="container-narrow" style="margin-top: 120px;">

    <?php if ($flash !== ''): ?>
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= e($flash) ?>
        </div>
    <?php endif; ?>

    <!-- Selector de Obra -->
    <div class="panel panel-default" style="margin-bottom: 25px;">
        <div class="panel-heading" style="background-color: #58b7ff; color: white;">
            <strong>Seleccionar Obra para Editar</strong>
        </div>
        <div class="panel-body">
            <form method="get" id="workForm">
                <div class="form-group" style="width: 100%; margin-bottom: 15px;">
                    <label for="search_work" style="margin-right: 10px;">Buscar Obra:</label>
                    <div class="input-group input-group-lg">
                        <input type="text" id="search_work" class="form-control" placeholder="Buscar por ID o nombre de obra..." value="<?= e($_GET['q'] ?? '') ?>">
                        <span class="input-group-btn">
                            <button type="button" class="btn btn-primary" id="btnSearch">
                                <span class="glyphicon glyphicon-search"></span> Buscar
                            </button>
                        </span>
                    </div>
                </div>

                <div class="form-group" style="width: 100%; margin-bottom: 0;">
                    <label for="id_work" style="margin-right: 10px;">Seleccionar Obra:</label>
                    <select name="id_work" id="id_work" class="form-control" style="width: 100%; height: auto; min-height: 40px;">
                        <option value="">-- Selecciona una obra --</option>
                        <?php foreach ($works as $w): ?>
                            <option value="<?= (int)$w['id_work'] ?>" <?= $id_work === (int)$w['id_work'] ? 'selected' : '' ?> data-name="<?= e($w['name_project']) ?>">
                                ID <?= (int)$w['id_work'] ?> – <?= e($w['name_project']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <?php if ($id_work > 0 && !empty($work_name)): ?>
        <div class="alert alert-info">
            <strong>Editando calificaciones para:</strong> <?= e($work_name) ?> (ID: <?= (int)$id_work ?>)
        </div>

        <form method="post" id="editForm">

            <!-- ========================
                 TÉCNICO
                 ======================== -->
            <?php if (!empty($scores['tecnic'])): ?>
            <div class="form-section">
                <h3 class="tecnic-header">Calificación Técnica</h3>
                <input type="hidden" name="tecnic_update" value="1">
                <input type="hidden" name="id_tecnic" value="<?= (int)$scores['tecnic']['id_tecnic'] ?>">
                
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Importancia de la Obra</label>
                            <input type="text" name="work_importance" class="form-control" value="<?= e($scores['tecnic']['work_importance'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Importancia de la Obra %</label>
                            <input type="number" name="percentage_WI" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['tecnic']['percentage_WI'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Caudal Recuperado</label>
                            <input type="text" name="caudal_recover" class="form-control" value="<?= e($scores['tecnic']['caudal_recover'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Caudal Recuperado %</label>
                            <input type="number" name="percentage_CR" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['tecnic']['percentage_CR'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Problemática Actual</label>
                            <input type="text" name="actual_problematic" class="form-control" value="<?= e($scores['tecnic']['actual_problematic'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Problemática Actual %</label>
                            <input type="number" name="percentage_AP" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['tecnic']['percentage_AP'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="background-color: #58b7ff; border-color: #2c9bdb;">
                    <span class="glyphicon glyphicon-floppy-disk"></span> Guardar Técnico
                </button>
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                <strong>Sin calificación técnica.</strong> Crea una primero en el sistema de puntuación.
            </div>
            <?php endif; ?>

            <!-- ========================
                 SOCIAL
                 ======================== -->
            <?php if (!empty($scores['social'])): ?>
            <div class="form-section">
                <h3 class="social-header">Calificación Social</h3>
                <input type="hidden" name="social_update" value="1">
                <input type="hidden" name="id_social" value="<?= (int)$scores['social']['id_social'] ?>">
                
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Necesidad del Servicio</label>
                            <input type="text" name="service_need" class="form-control" value="<?= e($scores['social']['service_need'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Necesidad del Servicio %</label>
                            <input type="number" name="percentage_SN" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['social']['percentage_SN'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Riesgo Social</label>
                            <input type="text" name="social_risk" class="form-control" value="<?= e($scores['social']['social_risk'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Riesgo Social %</label>
                            <input type="number" name="percentage_SR" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['social']['percentage_SR'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Apoyo a la Marginación</label>
                            <input type="text" name="marginal_support" class="form-control" value="<?= e($scores['social']['marginal_support'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Apoyo a la Marginación %</label>
                            <input type="number" name="percentage_MS" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['social']['percentage_MS'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-lg" style="background-color: #fd95ff; border-color: #ff6bd9; color: white;">
                    <span class="glyphicon glyphicon-floppy-disk"></span> Guardar Social
                </button>
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                <strong>Sin calificación social.</strong> Crea una primero en el sistema de puntuación.
            </div>
            <?php endif; ?>

            <!-- ========================
                 POLÍTICO
                 ======================== -->
            <?php if (!empty($scores['politic'])): ?>
            <div class="form-section">
                <h3 class="politic-header">Calificación Política</h3>
                <input type="hidden" name="politic_update" value="1">
                <input type="hidden" name="id_politic" value="<?= (int)$scores['politic']['id_politic'] ?>">
                
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Impacto Político</label>
                            <input type="text" name="politic_impact" class="form-control" value="<?= e($scores['politic']['politic_impact'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Impacto Político %</label>
                            <input type="number" name="percentage_PI" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['politic']['percentage_PI'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Compromiso</label>
                            <input type="text" name="compromise" class="form-control" value="<?= e($scores['politic']['compromise'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Compromiso %</label>
                            <input type="number" name="percentage_C" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['politic']['percentage_C'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-lg" style="background-color: #ffbe75; border-color: #ffa940; color: white;">
                    <span class="glyphicon glyphicon-floppy-disk"></span> Guardar Político
                </button>
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                <strong>Sin calificación política.</strong> Crea una primero en el sistema de puntuación.
            </div>
            <?php endif; ?>

            <!-- ========================
                 AMBIENTAL
                 ======================== -->
            <?php if (!empty($scores['environment'])): ?>
            <div class="form-section">
                <h3 class="environment-header">Calificación Ambiental</h3>
                <input type="hidden" name="environment_update" value="1">
                <input type="hidden" name="id_environment" value="<?= (int)$scores['environment']['id_environment'] ?>">
                
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Beneficio Ambiental</label>
                            <input type="text" name="environment_benefit" class="form-control" value="<?= e($scores['environment']['environment_benefit'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Beneficio Ambiental %</label>
                            <input type="number" name="percentage_EB" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['environment']['percentage_EB'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Riesgo a la Integridad a Corto Plazo</label>
                            <input type="text" name="integrity_risk" class="form-control" value="<?= e($scores['environment']['integrity_risk'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Riesgo a la Integridad %</label>
                            <input type="number" name="percentage_IR" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['environment']['percentage_IR'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-lg" style="background-color: #a1ff98; border-color: #7ad971; color: white;">
                    <span class="glyphicon glyphicon-floppy-disk"></span> Guardar Ambiental
                </button>
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                <strong>Sin calificación ambiental.</strong> Crea una primero en el sistema de puntuación.
            </div>
            <?php endif; ?>

            <!-- ========================
                 LEGAL
                 ======================== -->
            <?php if (!empty($scores['legal'])): ?>
            <div class="form-section">
                <h3 class="legal-header">Calificación Jurídica</h3>
                <input type="hidden" name="legal_update" value="1">
                <input type="hidden" name="id_legal" value="<?= (int)$scores['legal']['id_legal'] ?>">
                
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Permisos</label>
                            <input type="text" name="permissions" class="form-control" value="<?= e($scores['legal']['permissions'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Permisos %</label>
                            <input type="number" name="percentage_P" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['legal']['percentage_P'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Derechos de Paso</label>
                            <input type="text" name="pass_rights" class="form-control" value="<?= e($scores['legal']['pass_rights'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Derechos de Paso %</label>
                            <input type="number" name="percentage_PR" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['legal']['percentage_PR'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-lg" style="background-color: #fc8e75; border-color: #ff6b49; color: white;">
                    <span class="glyphicon glyphicon-floppy-disk"></span> Guardar Jurídico
                </button>
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                <strong>Sin calificación jurídica.</strong> Crea una primero en el sistema de puntuación.
            </div>
            <?php endif; ?>

            <!-- ========================
                 SOCIOECONÓMICO
                 ======================== -->
            <?php if (!empty($scores['socioeconomic'])): ?>
            <div class="form-section">
                <h3 class="socioeconomic-header">Calificación Socioeconómica</h3>
                <input type="hidden" name="socioeconomic_update" value="1">
                <input type="hidden" name="id_socioeconomic" value="<?= (int)$scores['socioeconomic']['id_socioeconomic'] ?>">
                
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Población (Habitantes)</label>
                            <input type="text" name="poblation_hab" class="form-control" value="<?= e($scores['socioeconomic']['poblation_hab'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Población (Nivel 1–5)</label>
                            <input type="text" name="poblation" class="form-control" value="<?= e($scores['socioeconomic']['poblation'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Valor (1–5)</label>
                            <input type="text" name="value" class="form-control" value="<?= e($scores['socioeconomic']['value'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Inversión Per Cápita ($/hab)</label>
                            <input type="text" name="invertion" class="form-control" value="<?= e($scores['socioeconomic']['invertion'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Categoría (1–5)</label>
                            <input type="text" name="category" class="form-control" value="<?= e($scores['socioeconomic']['category'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Generación de Ingresos o Ahorros (1–5)</label>
                            <input type="text" name="income_generation" class="form-control" value="<?= e($scores['socioeconomic']['income_generation'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Crecimiento Poblacional (1–5)</label>
                            <input type="text" name="poblation_grow" class="form-control" value="<?= e($scores['socioeconomic']['poblation_grow'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <h4 style="margin-top: 20px; border-top: 1px solid #ddd; padding-top: 15px;">Porcentajes</h4>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>PH + Población + Valor %</label>
                            <input type="number" name="percentage_PH_P_V" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['socioeconomic']['percentage_PH_P_V'] ?? 0), 2) ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Inversión + Categoría %</label>
                            <input type="number" name="percentage_I_C" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['socioeconomic']['percentage_I_C'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Generación de Ingresos %</label>
                            <input type="number" name="percentage_IG" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['socioeconomic']['percentage_IG'] ?? 0), 2) ?>">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Crecimiento Poblacional %</label>
                            <input type="number" name="percentage_PG" class="form-control" step="0.01" min="0" max="100" value="<?= round((float)($scores['socioeconomic']['percentage_PG'] ?? 0), 2) ?>">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-lg" style="background-color: #ebfc2d; border-color: #d4e809; color: #333;">
                    <span class="glyphicon glyphicon-floppy-disk"></span> Guardar Socioeconómico
                </button>
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                <strong>Sin calificación socioeconómica.</strong> Crea una primero en el sistema de puntuación.
            </div>
            <?php endif; ?>

        </form>

        <div style="text-align: center; margin-top: 30px;">
            <a href="puntuacion.php" class="btn btn-default btn-lg">
                <span class="glyphicon glyphicon-arrow-left"></span> Volver a Puntuación
            </a>
        </div>

    <?php else: ?>
        <div class="alert alert-info text-center" style="margin-top: 30px;">
            <p><strong>Selecciona una obra arriba para comenzar a editar sus calificaciones.</strong></p>
        </div>
    <?php endif; ?>

</div>

<!-- FOOTER -->
<footer class="footer-custom">
  <div class="container text-center">
    <p>&copy; 2025 CEA &amp; Unidad de Planeación Estratégica</p>
  </div>
</footer>

<script>
// Filtrado de obras por búsqueda
document.addEventListener('DOMContentLoaded', function() {
    var searchInput = document.getElementById('search_work');
    var btnSearch = document.getElementById('btnSearch');
    var selectWork = document.getElementById('id_work');
    var allOptions = Array.from(selectWork.options).slice(1); // Todas las opciones excepto la primera

    if (searchInput && btnSearch) {
        // Evento para el botón de búsqueda
        btnSearch.addEventListener('click', function(e) {
            e.preventDefault();
            var query = searchInput.value.toLowerCase().trim();
            
            // Limpiar el select
            while (selectWork.options.length > 1) {
                selectWork.remove(1);
            }

            if (query === '') {
                // Si no hay búsqueda, mostrar todas las opciones
                allOptions.forEach(function(opt) {
                    selectWork.appendChild(opt.cloneNode(true));
                });
            } else {
                // Filtrar opciones
                var filtered = allOptions.filter(function(opt) {
                    var id = opt.value;
                    var name = opt.dataset.name.toLowerCase();
                    return id.includes(query) || name.includes(query);
                });

                if (filtered.length === 0) {
                    var noResult = document.createElement('option');
                    noResult.textContent = '-- No hay resultados --';
                    selectWork.appendChild(noResult);
                } else {
                    filtered.forEach(function(opt) {
                        selectWork.appendChild(opt.cloneNode(true));
                    });
                }
            }
        });

        // Evento para Enter en el input de búsqueda
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                btnSearch.click();
            }
        });

        // Evento para cambio en el select: ir a la obra
        selectWork.addEventListener('change', function() {
            if (this.value) {
                document.getElementById('workForm').submit();
            }
        });
    }
});

// Scroll effect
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
