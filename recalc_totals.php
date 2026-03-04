<?php
function recalcTotals(mysqli $conn, int $id_work): void {

    
    $sql = "
        SELECT
            COALESCE(t.percentage_TOTAL, 0)  AS pct_tecnic,
            COALESCE(s.percentage_TOTAL, 0)  AS pct_social,
            COALESCE(e.percentage_TOTAL, 0)  AS pct_environment,
            COALESCE(p.percentage_TOTAL, 0)  AS pct_politic,
            COALESCE(l.percentage_TOTAL, 0)  AS pct_legal,
            COALESCE(se.percentage_TOTAL, 0) AS pct_socio
        FROM works w
        LEFT JOIN tecnic        t  ON t.id_work  = w.id_work
        LEFT JOIN social        s  ON s.id_work  = w.id_work
        LEFT JOIN environment   e  ON e.id_work  = w.id_work
        LEFT JOIN politic       p  ON p.id_work  = w.id_work
        LEFT JOIN legal         l  ON l.id_work  = w.id_work
        LEFT JOIN socioeconomic se ON se.id_work = w.id_work
        WHERE w.id_work = ?
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Error recalcTotals SELECT: " . $conn->error);
    }
    $stmt->bind_param("i", $id_work);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return; 
    }

    $pct_tecnic      = (float)$row['pct_tecnic'];
    $pct_social      = (float)$row['pct_social'];
    $pct_environment = (float)$row['pct_environment'];
    $pct_politic     = (float)$row['pct_politic'];
    $pct_legal       = (float)$row['pct_legal'];
    $pct_socio       = (float)$row['pct_socio'];

    $pct_sum = $pct_tecnic + $pct_social + $pct_environment + $pct_politic + $pct_legal + $pct_socio;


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

    $stmt2 = $conn->prepare($sqlUpsert);
    if (!$stmt2) {
        die("Error recalcTotals UPSERT: " . $conn->error);
    }

    $stmt2->bind_param(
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

    $stmt2->execute();
    $stmt2->close();
}
