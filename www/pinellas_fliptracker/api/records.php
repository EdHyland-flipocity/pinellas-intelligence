<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

set_time_limit(60);
ini_set('memory_limit', '256M');

$yearFrom = (int)($_GET['year_from'] ?? 2021);
$yearTo   = (int)($_GET['year_to']   ?? 2026);
$minGain  = (float)($_GET['min_gain'] ?? -999);
$minHold  = (int)($_GET['min_hold']  ?? 0);
$maxHold  = (int)($_GET['max_hold']  ?? 99999);
$grantor  = trim($_GET['grantor'] ?? '');
$sort     = in_array($_GET['sort'] ?? '', ['gain_pct','dollar_gain','hold_days','buy_price','sell_price']) ? $_GET['sort'] : 'gain_pct';
$dir      = ($_GET['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = min(100, max(10, (int)($_GET['per_page'] ?? 25)));
$offset   = ($page - 1) * $perPage;

try {
    $pdo = getDBConnection();
    $pdo->exec("SET SESSION sql_mode=''");

    $baseWhere = "
        FROM pinellis_sales s1
        JOIN pinellis_sales s2
            ON s1.STRAP = s2.STRAP
            AND s2.SaleDate > s1.SaleDate
            AND s2.Price > 10000
            AND s2.QualifiedFlg = 'Q'
        WHERE s1.Price > 10000
        AND s1.QualifiedFlg = 'Q'
        AND s1.Price < 50000000
        AND s2.Price < 50000000
        AND YEAR(s1.SaleDate) >= $yearFrom
        AND YEAR(s2.SaleDate) <= $yearTo
        AND DATEDIFF(s2.SaleDate, s1.SaleDate) >= $minHold
        AND DATEDIFF(s2.SaleDate, s1.SaleDate) <= $maxHold
        AND (s2.Price - s1.Price) / s1.Price * 100 >= $minGain
        AND NOT EXISTS (
            SELECT 1 FROM pinellis_sales s3
            WHERE s3.STRAP = s1.STRAP
            AND s3.SaleDate > s1.SaleDate AND s3.SaleDate < s2.SaleDate
            AND s3.QualifiedFlg = 'Q'
        )
    ";

    if ($grantor !== '') {
        $safe = $pdo->quote('%' . $grantor . '%');
        $baseWhere .= " AND s1.Grantor LIKE $safe";
    }

    $total = $pdo->query("SELECT COUNT(*) $baseWhere")->fetchColumn();

    $sortMap = [
        'gain_pct'    => '(s2.Price-s1.Price)/s1.Price*100',
        'dollar_gain' => 's2.Price-s1.Price',
        'hold_days'   => 'DATEDIFF(s2.SaleDate,s1.SaleDate)',
        'buy_price'   => 's1.Price',
        'sell_price'  => 's2.Price',
    ];
    $orderBy = $sortMap[$sort] ?? $sortMap['gain_pct'];

    $records = $pdo->query("
        SELECT
            s1.STRAP,
            s1.Grantor AS seller,
            s2.Grantee AS buyer,
            s1.SaleDate AS buy_date,
            s2.SaleDate AS sell_date,
            s1.Price AS buy_price,
            s2.Price AS sell_price,
            ROUND(s2.Price - s1.Price, 0) AS dollar_gain,
            ROUND((s2.Price - s1.Price) / s1.Price * 100, 1) AS gain_pct,
            DATEDIFF(s2.SaleDate, s1.SaleDate) AS hold_days
        $baseWhere
        ORDER BY $orderBy $dir
        LIMIT $perPage OFFSET $offset
    ")->fetchAll();

    echo json_encode([
        'success' => true,
        'total'   => (int)$total,
        'page'    => $page,
        'perPage' => $perPage,
        'records' => $records,
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
