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

/* ============================================
   1. Validar que venga un ID
============================================ */
if (!isset($_POST['id_work']) || !is_numeric($_POST['id_work'])) {
    die("ID inválido.");
}

$id_work = intval($_POST['id_work']);

/* ============================================
   2. Recibir todos los datos del formulario
============================================ */
$program               = $_POST['program'];
$user_requires         = $_POST['user_requires'];
$memo_reference        = $_POST['memo_reference'];
$counts_project        = $_POST['counts_project'];
$expedient_no          = $_POST['expedient_no'];
$folio                 = $_POST['folio'];
$name_project          = $_POST['name_project'];
$municipality          = $_POST['municipality'];
$benefited_inhabitants = $_POST['benefited_inhabitants'];
$block                 = $_POST['block'];
$sub_block             = $_POST['sub_block'];
$cost_MDP              = $_POST['cost_MDP'];
$budget_MDP            = $_POST['budget_MDP'];
$impact                = $_POST['impact'];
$diameter_tube         = $_POST['diameter_tube'];

/* ============================================
   3. Construir el UPDATE
============================================ */
$sql = "UPDATE works SET 
            program = ?, 
            user_requires = ?, 
            memo_reference = ?, 
            counts_project = ?, 
            expedient_no = ?, 
            folio = ?, 
            name_project = ?, 
            municipality = ?, 
            benefited_inhabitants = ?, 
            block = ?, 
            sub_block = ?, 
            cost_MDP = ?, 
            budget_MDP = ?, 
            impact = ?, 
            diameter_tube = ?
        WHERE id_work = ?";

$stmt = $conn->prepare($sql);

/*
    Tipos:

    s -> texto
    i -> entero
    d -> decimal

    TOTAL: 16 parámetros
*/
$stmt->bind_param(
    "sssssisssssddsdi",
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
    $diameter_tube,
    $id_work
);

/* ============================================
   4. Ejecutar
============================================ */
if (!$stmt->execute()) {
    die("Error al actualizar: " . $stmt->error);
}

/* ============================================
   5. Redirigir con mensaje de éxito
============================================ */
echo "<script>
        alert('La obra se actualizó correctamente');
        window.location.href = 'obras_admin.php';
      </script>";

$stmt->close();
$conn->close();
?>
