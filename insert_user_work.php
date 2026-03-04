<?php
session_start();

if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'user') {
    header("Location: index.php");
    exit;
}

// Conexión
$host = "localhost";
$user = "cea_user";
$password = "CEA$!2025";
$database = "users_db";

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$email = $_SESSION['email'];

// Obtener direction del usuario
$sqlUser = "SELECT direction FROM users WHERE email = ? LIMIT 1";
$stmtUser = $conn->prepare($sqlUser);
$stmtUser->bind_param("s", $email);
$stmtUser->execute();
$stmtUser->bind_result($user_direction);
$stmtUser->fetch();
$stmtUser->close();

if (!$user_direction) {
    die("Error: No se pudo obtener la dirección del usuario.");
}

// ====== Recibir datos del formulario ======
$program               = $_POST['program'] ?? '';
$memo_reference        = $_POST['memo_reference'] ?? '';
$counts_project        = $_POST['counts_project'] ?? '';
$expedient_no          = $_POST['expedient_no'] ?? '';
$folio                 = (int)($_POST['folio'] ?? 0);
$name_project          = $_POST['name_project'] ?? '';
$municipality          = $_POST['municipality'] ?? '';
$benefited_inhabitants = $_POST['benefited_inhabitants'] ?? '';
$block                 = $_POST['block'] ?? '';
$sub_block             = $_POST['sub_block'] ?? '';
$cost_MDP              = (float)($_POST['cost_MDP'] ?? 0);
$impact                = $_POST['impact'] ?? '';

// ====== PDF (diameter_tube BLOB) ======
if (!isset($_FILES["diameter_tube"])) {
    die("Error: No llegó el archivo. Revisa enctype y name='diameter_tube'.");
}

if ($_FILES["diameter_tube"]["error"] !== UPLOAD_ERR_OK) {
    die("Error de subida: código " . $_FILES["diameter_tube"]["error"]);
}

$tmpPath = $_FILES["diameter_tube"]["tmp_name"];

// Validación MIME real
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($tmpPath);
if ($mime !== "application/pdf") {
    die("Error: El archivo no es PDF. MIME detectado: " . $mime);
}

// Tamaño (10MB)
$maxBytes = 10 * 1024 * 1024;
$size = (int)$_FILES["diameter_tube"]["size"];
if ($size <= 0) {
    die("Error: El archivo llegó vacío (0 bytes).");
}
if ($size > $maxBytes) {
    die("Error: PDF demasiado grande. Tamaño: {$size} bytes (máx 10MB).");
}

$pdfData = file_get_contents($tmpPath);
if ($pdfData === false) {
    die("Error: No se pudo leer el PDF.");
}

// ====== INSERT ======
$sql = "INSERT INTO works (
    program, user_requires, memo_reference, counts_project, expedient_no, folio,
    name_project, municipality, benefited_inhabitants, block, sub_block,
    cost_MDP, impact, diameter_tube
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Error prepare: " . $conn->error);
}

$null = NULL;

// 14 parámetros:
$stmt->bind_param(
    "sssssisssssdsb",
    $program,
    $user_direction,
    $memo_reference,
    $counts_project,
    $expedient_no,
    $folio,
    $name_project,
    $municipality,
    $benefited_inhabitants,
    $block,
    $sub_block,
    $cost_MDP,
    $impact,
    $null
);


// El BLOB es el parámetro 14 → índice 13 (0-based)
$stmt->send_long_data(13, $pdfData);

if ($stmt->execute()) {
    echo "<script>alert('Obra registrada exitosamente.'); window.location='obras_user_register.php';</script>";
} else {
    echo "Error al insertar: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
