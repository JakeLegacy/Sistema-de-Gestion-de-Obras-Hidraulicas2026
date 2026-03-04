<?php
require 'config.php';


function loadWeights(mysqli $conn): array {
    $weights = [];
    $res = $conn->query("SELECT section, code, rubric_weight, sub_weight FROM rubric_weights");
    while ($r = $res->fetch_assoc()) {
        $weights[$r['section']][$r['code']] = [
            'rubric' => (float)$r['rubric_weight'],
            'sub'    => (float)$r['sub_weight']
        ];
    }
    $res->close();
    return $weights;
}

function calcPercentage(int $score, string $section, string $code, array $weights): float {
    if ($score < 1 || $score > 5) return 0.0;
    if (!isset($weights[$section][$code])) return 0.0;

    $w = $weights[$section][$code];
    return ($score / 5.0) * $w['rubric'] * $w['sub'] * 100.0;
}


function recalcSection(mysqli $conn, string $table, string $section, array $items, array $weights): void {
    $res = $conn->query("SELECT * FROM {$table}");
    while ($r = $res->fetch_assoc()) {

        $tot = 0.0;
        $upd = [];

        foreach ($items as $it) {
            $field   = $it['field'];
            $code    = $it['code'];
            $pct_col = $it['pct_col'];

            $score = (int)($r[$field] ?? 0);
            $pct   = calcPercentage($score, $section, $code, $weights);

            $upd[$pct_col] = $pct;
            $tot += $pct;
        }

        $upd['percentage_TOTAL'] = $tot;


        $setParts = [];
        $values   = [];
        $types    = '';

        foreach ($upd as $col => $val) {
            $setParts[] = "{$col} = ?";
            $values[]   = $val;
            $types     .= 'd';
        }

        $sql = "UPDATE {$table} SET " . implode(", ", $setParts) . " WHERE id_work = ?";
        $values[] = (int)$r['id_work'];
        $types   .= 'i';

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die("Error prepare UPDATE {$table}: " . $conn->error);
        }
        $stmt->bind_param($types, ...$values);
        $stmt->execute();
        $stmt->close();
    }
    $res->close();
}


function recalculateScores(mysqli $conn): void {
    $weights = loadWeights($conn);

    // TECNIC: percentage_WI, percentage_CR, percentage_AP
    recalcSection($conn, 'tecnic', 'tecnic', [
        ['field' => 'work_importance',     'code' => 'work_importance',     'pct_col' => 'percentage_WI'],
        ['field' => 'caudal_recover',      'code' => 'caudal_recover',      'pct_col' => 'percentage_CR'],
        ['field' => 'actual_problematic',  'code' => 'actual_problematic',  'pct_col' => 'percentage_AP'],
    ], $weights);

    // SOCIAL: percentage_SN, percentage_SR, percentage_MS
    recalcSection($conn, 'social', 'social', [
        ['field' => 'service_need',      'code' => 'service_need',      'pct_col' => 'percentage_SN'],
        ['field' => 'social_risk',       'code' => 'social_risk',       'pct_col' => 'percentage_SR'],
        ['field' => 'marginal_support',  'code' => 'marginal_support',  'pct_col' => 'percentage_MS'],
    ], $weights);

    // ENVIRONMENT: percentage_EB, percentage_IR
    recalcSection($conn, 'environment', 'environment', [
        ['field' => 'environment_benefit', 'code' => 'environment_benefit', 'pct_col' => 'percentage_EB'],
        ['field' => 'integrity_risk',      'code' => 'integrity_risk',      'pct_col' => 'percentage_IR'],
    ], $weights);

    // LEGAL: percentage_P, percentage_PR
    recalcSection($conn, 'legal', 'legal', [
        ['field' => 'permissions',  'code' => 'permissions',  'pct_col' => 'percentage_P'],
        ['field' => 'pass_rights',  'code' => 'pass_rights',  'pct_col' => 'percentage_PR'],
    ], $weights);

    // POLITIC: percentage_PI, percentage_C
    recalcSection($conn, 'politic', 'politic', [
        ['field' => 'politic_impact', 'code' => 'politic_impact', 'pct_col' => 'percentage_PI'],
        ['field' => 'compromise',     'code' => 'compromise',     'pct_col' => 'percentage_C'],
    ], $weights);

    // SOCIOECONOMIC: percentage_PH_P_V, percentage_I_C, percentage_IG, percentage_PG
    recalcSection($conn, 'socioeconomic', 'socioeconomic', [
        ['field' => 'poblation',          'code' => 'poblation',          'pct_col' => 'percentage_PH_P_V'],
        ['field' => 'invertion',          'code' => 'invertion',          'pct_col' => 'percentage_I_C'],
        ['field' => 'income_generation',  'code' => 'income_generation',  'pct_col' => 'percentage_IG'],
        ['field' => 'poblation_grow',     'code' => 'poblation_grow',     'pct_col' => 'percentage_PG'],
    ], $weights);
}


if (php_sapi_name() !== 'cli' && basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'])) {
    recalculateScores($conn);
    echo "Recalculo completado.";
}
