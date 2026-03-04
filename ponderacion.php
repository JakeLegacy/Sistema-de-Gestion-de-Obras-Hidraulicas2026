<?php
session_start();

if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit;
}

require 'config.php';

/* =========================================================
   HELPERS
   ========================================================= */
function e($v) {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

// 0.3000 -> 0.3 | 1.0000 -> 1 | 0.0500 -> 0.05
function fmtWeight($val): string {
    if ($val === null || $val === '') return '';
    $s = number_format((float)$val, 4, '.', '');
    $s = rtrim($s, '0');
    $s = rtrim($s, '.');
    return $s;
}

/* =========================================================
   GUARDAR CAMBIOS + VALIDACIÓN + RECALCULO GLOBAL
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['weights']) && is_array($_POST['weights'])) {

        // VALIDACIÓN: Verificar que los valores sean coherentes
        $groupSums = [];  // section => total sub_weight
        $rubricSums = []; // section => max rubric_weight
        $errors = [];

        foreach ($_POST['weights'] as $id => $row) {
            $sub = isset($row['sub']) ? (float)$row['sub'] : 0.0;
            $rubric = isset($row['rubric']) ? (float)$row['rubric'] : 0.0;

            // Validar que no supere 1.0
            if ($sub > 1.0 || $sub < 0) {
                $errors[] = "Subrubro ID $id: peso debe estar entre 0 y 1.0, tiene " . round($sub, 4);
            }
            if ($rubric > 1.0 || $rubric < 0) {
                $errors[] = "Rubro ID $id: peso debe estar entre 0 y 1.0, tiene " . round($rubric, 4);
            }
        }

        // Si hay errores de validación, mostrar
        if (!empty($errors)) {
            $_SESSION['flash_error'] = implode('<br>', $errors);
            header("Location: ponderacion.php");
            exit;
        }

        // 1) Guardar pesos
        $stmt = $conn->prepare("
            UPDATE rubric_weights
            SET rubric_weight = ?, sub_weight = ?
            WHERE id_weight = ?
        ");

        if (!$stmt) {
            die("Error prepare UPDATE rubric_weights: " . $conn->error);
        }

        foreach ($_POST['weights'] as $id => $row) {
            $id     = (int)$id;
            $rubric = isset($row['rubric']) ? (float)$row['rubric'] : 0.0;
            $sub    = isset($row['sub'])    ? (float)$row['sub']    : 0.0;

            $stmt->bind_param("ddi", $rubric, $sub, $id);
            $stmt->execute();
        }
        $stmt->close();

        // 2) Recalcular % de TODAS las tablas sector
        require_once __DIR__ . '/recalculate_scores.php';
        recalculateScores($conn);

        // 3) Recalcular totales por obra (work_score_totals)
        require_once __DIR__ . '/recalc_totals.php';

        $res = $conn->query("SELECT id_work FROM works");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                recalcTotals($conn, (int)$r['id_work']);
            }
            $res->close();
        }

        $_SESSION['flash'] = "Ponderaciones actualizadas y recalculadas correctamente.";
    } else {
        $_SESSION['flash'] = "No se recibieron ponderaciones para guardar.";
    }

    header("Location: ponderacion.php");
    exit;
}

/* =========================================================
   OBTENER LAS PONDERACIONES Y AGRUPAR POR SECCIÓN
   ========================================================= */
$flash = $_SESSION['flash'] ?? '';
$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash']);
unset($_SESSION['flash_error']);

$res = $conn->query("
    SELECT id_weight, section, code, label, rubric_weight, sub_weight
    FROM rubric_weights
    ORDER BY section, code
");
if (!$res) {
    die("Error SELECT rubric_weights: " . $conn->error);
}
$allWeights = $res->fetch_all(MYSQLI_ASSOC);
$res->close();

// Agrupar por sección
$weightsBySection = [];
foreach ($allWeights as $w) {
    $section = $w['section'];
    if (!isset($weightsBySection[$section])) {
        $weightsBySection[$section] = [];
    }
    $weightsBySection[$section][] = $w;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ponderación de Rubros</title>

    <!-- Bootstrap -->
    <link rel="stylesheet"
          href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">

    <!-- Estilos globales de tu sistema -->
    <link rel="stylesheet" href="stylenavbar.css">
    <link rel="stylesheet" href="styleobrasadmin.css">

    <style>
        body { background-color:#f5f5f5; padding-top:80px; }
        .container-narrow { max-width:1200px; margin:0 auto; }
        .panel-heading { font-size:18px; font-weight:bold; }
        .table > tbody > tr > td { vertical-align: middle; }
        .hint { font-size:12px; color:#666; }
        
        /* Validación visual */
        .section-group { margin-bottom: 30px; border: 2px solid #ddd; border-radius: 5px; }
        .section-group-header { 
            background-color: #f0f0f0; 
            padding: 10px 15px; 
            font-weight: bold; 
            font-size: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .section-group-body { padding: 15px; }
        .subtotal-row { 
            background-color: #f9f9f9; 
            font-weight: bold; 
            border-top: 2px solid #ddd;
        }
        .subtotal-cell {
            padding: 10px 15px;
            text-align: right;
        }
        
        /* Indicadores de suma correcta */
        .sum-ok { color: #27ae60; font-weight: bold; }
        .sum-warn { color: #e74c3c; font-weight: bold; }
        
        /* Inputs */
        .weight-input { font-size: 14px; font-weight: bold; }
        .input-error { border-color: #e74c3c !important; background-color: #ffe6e6; }
        
        /* Total general */
        .total-row {
            background-color: #3793ff;
            color: white;
            font-weight: bold;
            font-size: 16px;
            padding: 15px !important;
            text-align: right;
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-default navbar-fixed-top" style="background-color:#58b7ff">
    <div class="container text-center">
        <a href="admin_page.php" class="navbar-brand-center">
            <img src="Imagenes/LogoCEA.png" style="width:250px;height:70px" alt="CEA Querétaro">
        </a>
        <h1 class="navbar-title" style="color:#fff">Sistema de Gestión de Obras Hídricas – Ponderación</h1>

        <ul class="nav nav-pills navbar-links">
            <li><a href="logout.php">Cerrar Sesión</a></li>
            <li><a href="admin_page.php">Inicio</a></li>
            <li><a href="obras_admin.php">Obras</a></li>
            <li><a href="puntuacion.php">Puntuación de Obras</a></li>
            <li><a href="admin_panel.php">Admin-Panel</a></li>
        </ul>
    </div>
</nav>

<div class="container-narrow">

    <div class="panel panel-default">
        <div class="panel-heading" style="background-color:#3793ff; color:white;">
            Ponderación de Rubros y Subrubros
        </div>

        <div class="panel-body">
            <p><strong>Modifica los pesos que afectan el cálculo final de cada obra.</strong></p>
            <p class="hint">
                ⚠️ <strong>Importante:</strong>
                <ul>
                    <li>Los subrubros dentro de una sección deben sumar <strong>1.00</strong></li>
                    <li>Los rubros principales (Técnico, Social, Ambiental, etc.) deben tener pesos entre 0 y 1.0</li>
                    <li>Al guardar, el sistema validará que todo sea coherente</li>
                    <li>Usa decimales: 0.17 (no 17%)</li>
                </ul>
            </p>

            <?php if ($flash !== ''): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    ✓ <?= e($flash) ?>
                </div>
            <?php endif; ?>

            <?php if ($flash_error !== ''): ?>
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    ✗ Errores de validación:<br><?= $flash_error ?>
                </div>
            <?php endif; ?>
        </div>

        <form method="post" id="pondForm">
            
            <?php foreach ($weightsBySection as $section => $items): ?>
                <?php
                    // Calcular suma actual de subrubros
                    $totalSub = 0;
                    foreach ($items as $item) {
                        $totalSub += (float)($item['sub_weight'] ?? 0);
                    }
                    $isSubValid = abs($totalSub - 1.0) < 0.001;
                    $subStatusClass = $isSubValid ? 'sum-ok' : 'sum-warn';
                    $subStatusIcon = $isSubValid ? '✓' : '✗';
                ?>
                
                <div class="section-group">
                    <div class="section-group-header" style="background-color: #e3f2fd;">
                        <span><?= e($section) ?></span>
                        <span class="<?= $subStatusClass ?>">
                            <?= $subStatusIcon ?> Suma: <?= number_format($totalSub, 4) ?>
                        </span>
                    </div>

                    <div class="section-group-body">
                        <table class="table table-bordered table-striped table-hover" style="margin-bottom: 0;">
                            <thead style="background:#f5f5f5;">
                                <tr>
                                    <th style="width: 30%;">Subrubro</th>
                                    <th style="width: 35%;">Peso del Rubro</th>
                                    <th style="width: 35%;">Peso del Subrubro</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($items as $w): ?>
                                <tr>
                                    <td><?= e($w['label'] ?: $w['code']) ?></td>

                                    <td>
                                        <input
                                            type="number"
                                            step="0.0001"
                                            min="0"
                                            max="1"
                                            class="form-control weight-input rubric-input"
                                            name="weights[<?= (int)$w['id_weight'] ?>][rubric]"
                                            value="<?= e(fmtWeight($w['rubric_weight'])) ?>"
                                            data-section="<?= e($section) ?>"
                                            data-type="rubric">
                                    </td>

                                    <td>
                                        <input
                                            type="number"
                                            step="0.0001"
                                            min="0"
                                            max="1"
                                            class="form-control weight-input sub-input"
                                            name="weights[<?= (int)$w['id_weight'] ?>][sub]"
                                            value="<?= e(fmtWeight($w['sub_weight'])) ?>"
                                            data-section="<?= e($section) ?>"
                                            data-type="sub">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                            
                            <!-- Subtotal por sección -->
                            <tfoot>
                                <tr class="subtotal-row">
                                    <td colspan="2" class="subtotal-cell"><strong>Suma de Subrubros:</strong></td>
                                    <td class="subtotal-cell">
                                        <span class="section-sum <?= $subStatusClass ?>" data-section="<?= e($section) ?>">
                                            <?= number_format($totalSub, 4) ?>
                                        </span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Total General -->
            <div style="margin-top: 30px; padding: 20px; background-color: #e3f2fd; border-radius: 5px; text-align: right;">
                <h4>Rubros Principales</h4>
                <p style="margin: 10px 0;"><strong>Suma Total de Rubros:</strong> <span class="total-sum sum-ok" id="totalRubricSum">1.0000</span></p>
                <p class="hint" style="text-align: right; margin-top: 10px;">
                    Los pesos de rubros principales (Tech, Social, Ambiental, etc.) <strong>no necesitan sumar 1.0</strong>, 
                    pero deben estar entre 0 y 1.0 cada uno.
                </p>
            </div>

            <div class="panel-footer text-right" style="margin-top: 20px;">
                <button type="submit" class="btn btn-success btn-lg">
                    <span class="glyphicon glyphicon-floppy-disk"></span> Guardar Cambios
                </button>
                <a href="puntuacion.php" class="btn btn-default btn-lg">
                    <span class="glyphicon glyphicon-arrow-left"></span> Regresar
                </a>
            </div>
        </form>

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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const allInputs = document.querySelectorAll('.weight-input');
    
    // Función para recalcular sumas
    function updateSums() {
        // Agrupar inputs por sección
        const sections = {};
        
        allInputs.forEach(input => {
            const section = input.getAttribute('data-section');
            const type = input.getAttribute('data-type');
            
            if (!sections[section]) {
                sections[section] = { sub: 0, rubric: 0 };
            }
            
            const value = parseFloat(input.value) || 0;
            
            if (type === 'sub') {
                sections[section].sub += value;
            } else if (type === 'rubric') {
                sections[section].rubric += Math.max(sections[section].rubric, value);
            }
        });
        
        // Actualizar visualización de cada sección
        Object.keys(sections).forEach(section => {
            const span = document.querySelector(`.section-sum[data-section="${section}"]`);
            if (span) {
                const sum = sections[section].sub;
                span.textContent = Number(sum.toFixed(4));
                
                // Cambiar color si suma a 1.00
                const isValid = Math.abs(sum - 1.0) < 0.001;
                span.className = 'section-sum ' + (isValid ? 'sum-ok' : 'sum-warn');
                span.textContent = (isValid ? '✓ ' : '✗ ') + Number(sum.toFixed(4));
            }
        });
        
        // Calcular suma total de rubros
        let totalRubric = 0;
        allInputs.forEach(input => {
            if (input.getAttribute('data-type') === 'rubric') {
                totalRubric += parseFloat(input.value) || 0;
            }
        });
        
        const totalSpan = document.getElementById('totalRubricSum');
        if (totalSpan) {
            totalSpan.textContent = Number(totalRubric.toFixed(4));
        }
    }
    
    // Validación en tiempo real
    allInputs.forEach(input => {
        input.addEventListener('input', function() {
            const value = parseFloat(this.value);
            
            // Validar rango
            if (value < 0 || value > 1) {
                this.classList.add('input-error');
                this.title = 'El valor debe estar entre 0 y 1.0';
            } else {
                this.classList.remove('input-error');
                this.title = '';
            }
            
            updateSums();
        });
    });
    
    // Validación antes de enviar
    const form = document.getElementById('pondForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            let hasErrors = false;
            let errorMsg = '';
            
            // Validar que ningún input esté fuera de rango
            allInputs.forEach(input => {
                const value = parseFloat(input.value);
                if (isNaN(value) || value < 0 || value > 1) {
                    hasErrors = true;
                    errorMsg += '\n- ' + input.getAttribute('data-section') + ': valor debe estar entre 0 y 1.0';
                }
            });
            
            if (hasErrors) {
                e.preventDefault();
                alert('Errores encontrados:' + errorMsg);
                return false;
            }
        });
    }
    
    // Inicializar sumas al cargar
    updateSums();
});
</script>

</body>
</html>
