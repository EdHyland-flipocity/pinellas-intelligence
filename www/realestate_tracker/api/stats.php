<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../includes/db.php';

$name    = trim($_GET['name']     ?? '');
$propUse = trim($_GET['prop_use'] ?? '');

try {
    $pdo = getDBConnection();
    $conditions = []; $params = [];
    if ($name    !== '') { $conditions[] = '`Name` = :name';             $params[':name']    = $name; }
    if ($propUse !== '') { $conditions[] = '`Property Use` = :prop_use'; $params[':prop_use'] = $propUse; }
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $stmt = $pdo->prepare("SELECT
        COUNT(*)                             AS total_records,
        COUNT(DISTINCT `Name`)               AS unique_owners,
        COUNT(DISTINCT `Tax Dist`)           AS tax_districts,
        COUNT(DISTINCT `Property Use`)       AS property_types,
        SUM(source_table = 'a_pinellis')     AS a_count,
        SUM(source_table = 'j_pinellis')     AS j_count,
        SUM(source_table = 'g_pinellis')     AS g_count,
        SUM(source_table = 'p_pinellis')     AS p_count
      FROM `llc_pinellis` $where");
    $stmt->execute($params);
    $stats = $stmt->fetch();

    $ptSql = "SELECT `Property Use`, COUNT(*) AS cnt
              FROM `llc_pinellis` $where
              GROUP BY `Property Use`
              ORDER BY cnt DESC LIMIT 5";
    $ptStmt = $pdo->prepare($ptSql);
    $ptStmt->execute($params);
    $topTypes = $ptStmt->fetchAll();

    echo json_encode(['success' => true, 'stats' => $stats, 'top_types' => $topTypes]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Query failed.']);
}
