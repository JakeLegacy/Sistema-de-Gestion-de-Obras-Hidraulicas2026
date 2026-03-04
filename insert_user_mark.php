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

require 'config.php'; // $conn

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: puntuacion_user.php");
    exit;
}

// 1. Validar id_work
if (!isset($_POST['id_work']) || !ctype_digit($_POST['id_work'])) {
    die("ID de obra inválido.");
}
$id_work = (int)$_POST['id_work'];

// 2. Email de sesión
$email = $_SESSION['email'];

// 3. Obtener id_user y direction (NO confiar en POST)
$stmtUser = $conn->prepare("SELECT id_user, direction FROM users WHERE email = ? LIMIT 1");
$stmtUser->bind_param("s", $email);
$stmtUser->execute();
$stmtUser->bind_result($id_user, $user_direction);
$stmtUser->fetch();
$stmtUser->close();

if (!$id_user || !$user_direction) {
    die("No se pudo obtener id_user o la dirección del usuario.");
}

/* =========================================================
   Cargar ponderaciones desde rubric_weights
   ========================================================= */
$weights = [];

$resW = $conn->query("SELECT section, code, rubric_weight, sub_weight FROM rubric_weights");
if ($resW) {
    while ($row = $resW->fetch_assoc()) {
        $sec  = $row['section'];
        $code = $row['code'];
        $weights[$sec][$code] = [
            'rubric' => (float)$row['rubric_weight'],
            'sub'    => (float)$row['sub_weight']
        ];
    }
    $resW->free();
}

function calcPercentage(int $score, string $section, string $code, array $weights): float {
    if ($score <= 0 || $score > 5) return 0.0;
    if (!isset($weights[$section][$code])) return 0.0;

    $w = $weights[$section][$code];
    return ($score / 5.0) * $w['rubric'] * $w['sub'] * 100.0;
}

/* =========================================================
   work_marks helpers: check + register
   ========================================================= */
function alreadyMarked(mysqli $conn, int $id_work, int $id_user, string $section): bool {
    $stmt = $conn->prepare("SELECT 1 FROM work_marks WHERE id_work = ? AND id_user = ? AND section = ? LIMIT 1");
    if (!$stmt) return true; // si no podemos validar, mejor bloquear
    $stmt->bind_param("iis", $id_work, $id_user, $section);
    $stmt->execute();
    $exists = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $exists;
}

function registerMark(mysqli $conn, int $id_work, int $id_user, string $section): bool {
    $stmt = $conn->prepare("INSERT INTO work_marks (id_work, id_user, section) VALUES (?, ?, ?)");
    if (!$stmt) return false;
    $stmt->bind_param("iis", $id_work, $id_user, $section);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

/* =========================================================
   Mapear dirección → secciones permitidas
   ========================================================= */
$allowedSections = [];

switch ($user_direction) {
    case 'UPE':
        $allowedSections = ['socioeconomic'];
        break;

    case 'DDHE':
    case 'DDD':
    case 'DDAS':
    case 'DDS':
    case 'DGAPRA':
        $allowedSections = ['tecnic', 'environment'];
        break;

    case 'DGAEI':
        $allowedSections = ['social', 'politic'];
        break;

    case 'DDC':
        $allowedSections = ['legal'];
        break;

    default:
        $allowedSections = [];
        break;
}

if (empty($allowedSections)) {
    die("No tienes permisos para calificar esta obra.");
}

$errores = [];

/* =========================================================
   SOCIOECONÓMICO
   ========================================================= */
if (in_array('socioeconomic', $allowedSections)) {

    $section = 'socioeconomic';

    if (alreadyMarked($conn, $id_work, $id_user, $section)) {
        $errores[] = "Ya calificaste esta obra en Socioeconómico. No puedes volver a calificar.";
    } else {

        $poblacionhab = (int)($_POST['poblacionhab'] ?? 0);
        $poblacion    = (int)($_POST['poblacion'] ?? 0);
        $valor        = (int)($_POST['valor'] ?? 0);
        $inversion    = (float)($_POST['inversion'] ?? 0);
        $categoria    = (int)($_POST['categoria'] ?? 0);
        $generacion   = (int)($_POST['generacion'] ?? 0);
        $crecimiento  = (int)($_POST['crecimiento'] ?? 0);

        $percentage_PH_P_V = calcPercentage($poblacion, 'socioeconomic', 'poblation', $weights);
        $percentage_I_C    = calcPercentage((int)round($inversion), 'socioeconomic', 'invertion', $weights);
        $percentage_IG     = calcPercentage($generacion, 'socioeconomic', 'income_generation', $weights);
        $percentage_PG     = calcPercentage($crecimiento, 'socioeconomic', 'poblation_grow', $weights);

        $percentage_TOTAL  = $percentage_PH_P_V + $percentage_I_C + $percentage_IG + $percentage_PG;

        $sql = "INSERT INTO socioeconomic
                (id_work, poblation_hab, poblation, value, invertion, category,
                 income_generation, poblation_grow,
                 percentage_PH_P_V, percentage_I_C, percentage_IG, percentage_PG, percentage_TOTAL)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param(
                "iiiidiiiddddd",
                $id_work,
                $poblacionhab,
                $poblacion,
                $valor,
                $inversion,
                $categoria,
                $generacion,
                $crecimiento,
                $percentage_PH_P_V,
                $percentage_I_C,
                $percentage_IG,
                $percentage_PG,
                $percentage_TOTAL
            );

            if ($stmt->execute()) {
                // registrar marca
                if (!registerMark($conn, $id_work, $id_user, $section)) {
                    $errores[] = "Se guardó la calificación, pero no se pudo registrar el bloqueo (work_marks).";
                }
            } else {
                $errores[] = "Error al guardar socioeconómico: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $errores[] = "Error al preparar socioeconómico: " . $conn->error;
        }
    }
}

/* =========================================================
   TÉCNICO
   ========================================================= */
if (in_array('tecnic', $allowedSections)) {

    $section = 'tecnic';

    if (alreadyMarked($conn, $id_work, $id_user, $section)) {
        $errores[] = "Ya calificaste esta obra en Técnico. No puedes volver a calificar.";
    } else {

        $importancia  = (int)($_POST['importancia'] ?? 0);
        $caudal       = (int)($_POST['caudal'] ?? 0);
        $problematica = (int)($_POST['problematica'] ?? 0);

        $percentage_WI    = calcPercentage($importancia, 'tecnic', 'work_importance', $weights);
        $percentage_CR    = calcPercentage($caudal, 'tecnic', 'caudal_recover', $weights);
        $percentage_AP    = calcPercentage($problematica, 'tecnic', 'actual_problematic', $weights);
        $percentage_TOTAL = $percentage_WI + $percentage_CR + $percentage_AP;

        $sql = "INSERT INTO tecnic
                (id_work, work_importance, caudal_recover, actual_problematic,
                 percentage_WI, percentage_CR, percentage_AP, percentage_TOTAL)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param(
                "iiiidddd",
                $id_work,
                $importancia,
                $caudal,
                $problematica,
                $percentage_WI,
                $percentage_CR,
                $percentage_AP,
                $percentage_TOTAL
            );

            if ($stmt->execute()) {
                if (!registerMark($conn, $id_work, $id_user, $section)) {
                    $errores[] = "Se guardó Técnico, pero no se pudo registrar el bloqueo (work_marks).";
                }
            } else {
                $errores[] = "Error al guardar técnico: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $errores[] = "Error al preparar técnico: " . $conn->error;
        }
    }
}

/* =========================================================
   AMBIENTAL
   ========================================================= */
if (in_array('environment', $allowedSections)) {

    $section = 'environment';

    if (alreadyMarked($conn, $id_work, $id_user, $section)) {
        $errores[] = "Ya calificaste esta obra en Ambiental. No puedes volver a calificar.";
    } else {

        $impactoambiental    = (int)($_POST['impactoambiental'] ?? 0);
        $compromisoambiental = (int)($_POST['compromisoambiental'] ?? 0);

        $percentage_EB    = calcPercentage($impactoambiental, 'environment', 'environment_benefit', $weights);
        $percentage_IR    = calcPercentage($compromisoambiental, 'environment', 'integrity_risk', $weights);
        $percentage_TOTAL = $percentage_EB + $percentage_IR;

        $sql = "INSERT INTO environment
                (id_work, environment_benefit, integrity_risk,
                 percentage_EB, percentage_IR, percentage_TOTAL)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param(
                "iiiddd",
                $id_work,
                $impactoambiental,
                $compromisoambiental,
                $percentage_EB,
                $percentage_IR,
                $percentage_TOTAL
            );

            if ($stmt->execute()) {
                if (!registerMark($conn, $id_work, $id_user, $section)) {
                    $errores[] = "Se guardó Ambiental, pero no se pudo registrar el bloqueo (work_marks).";
                }
            } else {
                $errores[] = "Error al guardar ambiental: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $errores[] = "Error al preparar ambiental: " . $conn->error;
        }
    }
}

/* =========================================================
   SOCIAL
   ========================================================= */
if (in_array('social', $allowedSections)) {

    $section = 'social';

    if (alreadyMarked($conn, $id_work, $id_user, $section)) {
        $errores[] = "Ya calificaste esta obra en Social. No puedes volver a calificar.";
    } else {

        $necesidad = (int)($_POST['necesidad'] ?? 0);
        $riesgo    = (int)($_POST['riesgo'] ?? 0);
        $apoyo     = (int)($_POST['apoyo'] ?? 0);

        $percentage_SN    = calcPercentage($necesidad, 'social', 'service_need', $weights);
        $percentage_SR    = calcPercentage($riesgo, 'social', 'social_risk', $weights);
        $percentage_MS    = calcPercentage($apoyo, 'social', 'marginal_support', $weights);
        $percentage_TOTAL = $percentage_SN + $percentage_SR + $percentage_MS;

        $sql = "INSERT INTO social
                (id_work, service_need, social_risk, marginal_support,
                 percentage_SN, percentage_SR, percentage_MS, percentage_TOTAL)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param(
                "iiiidddd",
                $id_work,
                $necesidad,
                $riesgo,
                $apoyo,
                $percentage_SN,
                $percentage_SR,
                $percentage_MS,
                $percentage_TOTAL
            );

            if ($stmt->execute()) {
                if (!registerMark($conn, $id_work, $id_user, $section)) {
                    $errores[] = "Se guardó Social, pero no se pudo registrar el bloqueo (work_marks).";
                }
            } else {
                $errores[] = "Error al guardar social: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $errores[] = "Error al preparar social: " . $conn->error;
        }
    }
}

/* =========================================================
   POLÍTICO
   ========================================================= */
if (in_array('politic', $allowedSections)) {

    $section = 'politic';

    if (alreadyMarked($conn, $id_work, $id_user, $section)) {
        $errores[] = "Ya calificaste esta obra en Político. No puedes volver a calificar.";
    } else {

        $impactopolitico = (int)($_POST['impactopolitico'] ?? 0);
        $compromiso      = (int)($_POST['compromiso'] ?? 0);

        $percentage_PI    = calcPercentage($impactopolitico, 'politic', 'politic_impact', $weights);
        $percentage_C     = calcPercentage($compromiso, 'politic', 'compromise', $weights);
        $percentage_TOTAL = $percentage_PI + $percentage_C;

        $politiccol = $user_direction;

        $sql = "INSERT INTO politic
                (id_work, politic_impact, compromise,
                 percentage_PI, percentage_C, percentage_TOTAL, politiccol)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param(
                "iiiddds",
                $id_work,
                $impactopolitico,
                $compromiso,
                $percentage_PI,
                $percentage_C,
                $percentage_TOTAL,
                $politiccol
            );

            if ($stmt->execute()) {
                if (!registerMark($conn, $id_work, $id_user, $section)) {
                    $errores[] = "Se guardó Político, pero no se pudo registrar el bloqueo (work_marks).";
                }
            } else {
                $errores[] = "Error al guardar político: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $errores[] = "Error al preparar político: " . $conn->error;
        }
    }
}

/* =========================================================
   JURÍDICO
   ========================================================= */
if (in_array('legal', $allowedSections)) {

    $section = 'legal';

    if (alreadyMarked($conn, $id_work, $id_user, $section)) {
        $errores[] = "Ya calificaste esta obra en Jurídico. No puedes volver a calificar.";
    } else {

        $permisos   = (int)($_POST['permisos'] ?? 0);
        $leg_riesgo = (int)($_POST['leg_riesgo'] ?? 0);

        $percentage_P     = calcPercentage($permisos, 'legal', 'permissions', $weights);
        $percentage_PR    = calcPercentage($leg_riesgo, 'legal', 'pass_rights', $weights);
        $percentage_TOTAL = $percentage_P + $percentage_PR;

        $sql = "INSERT INTO legal
                (id_work, permissions, pass_rights,
                 percentage_P, percentage_PR, percentage_TOTAL)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param(
                "iiiddd",
                $id_work,
                $permisos,
                $leg_riesgo,
                $percentage_P,
                $percentage_PR,
                $percentage_TOTAL
            );

            if ($stmt->execute()) {
                if (!registerMark($conn, $id_work, $id_user, $section)) {
                    $errores[] = "Se guardó Jurídico, pero no se pudo registrar el bloqueo (work_marks).";
                }
            } else {
                $errores[] = "Error al guardar jurídico: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $errores[] = "Error al preparar jurídico: " . $conn->error;
        }
    }
}

/* =========================================================
   ACTUALIZAR work_score_totals PARA ESTA OBRA
   ========================================================= */
if (empty($errores)) {
    require_once __DIR__ . '/recalc_totals.php';
    recalcTotals($conn, $id_work);
}

/* =========================================================
   Resultado final
   ========================================================= */
if (empty($errores)) {
    echo "<script>
        alert('Calificación guardada correctamente.');
        window.location = 'puntuacion_user.php';
    </script>";
} else {
    $msg = implode("\\n", $errores);
    echo "<script>
        alert('Ocurrieron errores al guardar:\\n$msg');
        window.location = 'puntuacion_user.php';
    </script>";
}

$conn->close();
?>
