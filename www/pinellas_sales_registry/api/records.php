<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

set_time_limit(30);
ini_set('memory_limit', '128M');

$street  = trim($_GET['street'] ?? '');
$city    = trim($_GET['city'] ?? '');
$landUse = trim($_GET['land_use'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(100, max(10, (int)($_GET['per_page'] ?? 25)));
$offset  = ($page - 1) * $perPage;

try {
    $pdo = getDBConnection();

    $cond = ['ps.Price > 0'];
    $params = [];

    if ($street !== '') {
        $cond[] = 'pp.SiteAddress LIKE :street';
        $params[':street'] = '%' . $street . '%';
    }
    if ($city !== '') {
        $cond[] = 'pp.SiteCity LIKE :city';
        $params[':city'] = '%' . $city . '%';
    }
    if ($landUse !== '') {
        $cond[] = 'pp.LandUseCd = :landUse';
        $params[':landUse'] = $landUse;
    }

    $where = 'WHERE ' . implode(' AND ', $cond);

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM pinellis_sales ps
        JOIN pinellis_parcels pp ON ps.STRAP = pp.STRAP
        $where
    ");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $dataStmt = $pdo->prepare("
        SELECT
            ps.Grantor,
            ps.Grantee,
            pp.SiteAddress,
            pp.SiteCity,
            pp.SiteZip,
            ps.Price,
            ps.SaleDate,
            ps.QualifiedFlg,
            pp.LandUseCd,
            pp.PropertyUse
        FROM pinellis_sales ps
        JOIN pinellis_parcels pp ON ps.STRAP = pp.STRAP
        $where
        ORDER BY ps.SaleDate DESC
        LIMIT $perPage OFFSET $offset
    ");
    $dataStmt->execute($params);
    $records = $dataStmt->fetchAll();

    echo json_encode([
        'success'  => true,
        'total'    => $total,
        'page'     => $page,
        'per_page' => $perPage,
        'pages'    => (int)ceil($total / $perPage),
        'records'  => $records,
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
