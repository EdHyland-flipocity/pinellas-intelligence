<?php
// ─────────────────────────────────────────────
//  API: Get distinct LLC names
//  GET /api/names.php?q=searchterm
// ─────────────────────────────────────────────

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../includes/db.php';

$q = trim($_GET['q'] ?? '');

try {
    $pdo = getDBConnection();

    if ($q !== '') {
        $stmt = $pdo->prepare(
            "SELECT DISTINCT `Name`
             FROM `llc_pinellis`
             WHERE `Name` LIKE :q
             ORDER BY `Name`
             LIMIT 50"
        );
        $stmt->execute([':q' => '%' . $q . '%']);
    } else {
        $stmt = $pdo->query(
            "SELECT DISTINCT `Name`
             FROM `llc_pinellis`
             ORDER BY `Name`
             LIMIT 200"
        );
    }

    $names = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode(['success' => true, 'names' => $names]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Query failed.']);
}
