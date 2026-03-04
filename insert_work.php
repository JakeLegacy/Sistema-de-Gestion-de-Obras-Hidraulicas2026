<?php
session_start();

// Solo admin puede insertar
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit;
}

// Conexión a la BD users_db
$host = "localhost";
$user = "cea_user";
$password = "CEA$!2025";
$database = "users_db";

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// ====== Recibir datos del formulario ======
$program               = $_POST['program'] ?? '';
$user_requires         = $_POST['user_requires'] ?? '';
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
$budget_MDP            = (float)($_POST['budget_MDP'] ?? 0);
$impact                = $_POST['impact'] ?? '';

// ====== PDF (diameter_tube como BLOB) ======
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

// Límite 10MB
$maxBytes = 10 * 1024 * 1024;
$size = (int)$_FILES["diameter_tube"]["size"];
if ($size <= 0) {
    die("Error: El archivo llegó vacío (0 bytes).");
}
if ($size > $maxBytes) {
    die("Error: PDF demasiado grande (máx 10MB). Tamaño: {$size} bytes.");
}

$pdfData = file_get_contents($tmpPath);
if ($pdfData === false) {
    die("Error: No se pudo leer el PDF.");
}

// ====== Query de inserción ======
$sql = "INSERT INTO works (
    program,
    user_requires,
    memo_reference,
    counts_project,
    expedient_no,
    folio,
    name_project,
    municipality,
    benefited_inhabitants,
    block,
    sub_block,
    cost_MDP,
    budget_MDP,
    impact,
    diameter_tube
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Error en prepare: " . $conn->error);
}

$null = NULL;

// 15 parámetros: el último es BLOB -> b
$stmt->bind_param(
    "sssssisssssddsb",
    $program,
    $user_requires,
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
    $budget_MDP,
    $impact,
    $null
);

// BLOB = parámetro #15 -> índice 14
$stmt->send_long_data(14, $pdfData);

if ($stmt->execute()) {
    echo "<script>alert('Obra registrada exitosamente.'); window.location='obras_admin.php';</script>";
} else {
    echo "Error al insertar: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
