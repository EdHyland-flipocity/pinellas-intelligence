<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../includes/db.php';

$name    = trim($_GET['name']     ?? '');
$propUse = trim($_GET['prop_use'] ?? '');
$page    = max(1, (int)($_GET['page']     ?? 1));
$perPage = min(100, max(10, (int)($_GET['per_page'] ?? 25)));
$offset  = ($page - 1) * $perPage;

$allowedSort = ['Name', 'Address', 'Property Use', 'Tax Dist', 'Last Deed', 'Parcel Number', 'source_table'];
$sort = in_array($_GET['sort'] ?? '', $allowedSort) ? ($_GET['sort'] ?? 'Name') : 'Name';
$dir  = strtoupper($_GET['dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

try {
    $pdo = getDBConnection();
    $conditions = []; $params = [];
    if ($name    !== '') { $conditions[] = '`Name` = :name';           $params[':name']    = $name; }
    if ($propUse !== '') { $conditions[] = '`Property Use` = :prop_use'; $params[':prop_use'] = $propUse; }
    $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `llc_pinellis` $whereSql");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $dataSql = "SELECT `id`, `source_table`, `Name`, `Parcel Number`, `Address`,
        `Tax Dist`, `Property Use`, `Short Legal`, `Last Deed`, `Parcel URL`, `Deed URL`
        FROM `llc_pinellis` $whereSql
        ORDER BY `$sort` $dir
        LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($dataSql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();
    $records = $stmt->fetchAll();

    echo json_encode([
        'success'  => true, 'total' => $total, 'page' => $page,
        'per_page' => $perPage, 'pages' => (int)ceil($total/$perPage),
        'records'  => $records,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Query failed.']);
}
