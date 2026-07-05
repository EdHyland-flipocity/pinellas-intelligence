<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

set_time_limit(20);

try {
    $pdo = getDBConnection();

    $thisYear = (int)date('Y');
    $lastYear = $thisYear - 1;

    $stmt = $pdo->prepare("
        SELECT
            e.canonical_name,
            e.display_name,
            e.total_vol_m,
            SUM(CASE WHEN t.yr = :thisYear THEN t.total_vol_m ELSE 0 END) AS vol_recent,
            SUM(CASE WHEN t.yr = :lastYear THEN t.total_vol_m ELSE 0 END) AS vol_prior
        FROM entity_intelligence e
        LEFT JOIN entity_timeline t ON t.canonical_name = e.canonical_name
        GROUP BY e.canonical_name, e.display_name, e.total_vol_m
        ORDER BY e.total_vol_m DESC
        LIMIT 25
    ");
    $stmt->execute([':thisYear' => $thisYear, ':lastYear' => $lastYear]);
    $rows = $stmt->fetchAll();

    echo json_encode(['success' => true, 'entities' => $rows]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
