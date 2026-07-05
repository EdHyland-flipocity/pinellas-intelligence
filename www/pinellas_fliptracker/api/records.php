<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

set_time_limit(30);
ini_set('memory_limit', '128M');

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

    $cond = [
        "YEAR(buy_date) >= :yearFrom",
        "YEAR(sell_date) <= :yearTo",
        "hold_days >= :minHold",
        "hold_days <= :maxHold",
        "gain_pct >= :minGain",
    ];
    $params = [
        ':yearFrom' => $yearFrom,
        ':yearTo'   => $yearTo,
        ':minHold'  => $minHold,
        ':maxHold'  => $maxHold,
        ':minGain'  => $minGain,
    ];

    if ($grantor !== '') {
        $cond[] = "seller LIKE :grantor";
        $params[':grantor'] = '%' . $grantor . '%';
    }

    $where = 'WHERE ' . implode(' AND ', $cond);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM pinellis_flip_pairs $where");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $sortMap = [
        'gain_pct'    => 'gain_pct',
        'dollar_gain' => 'dollar_gain',
        'hold_days'   => 'hold_days',
        'buy_price'   => 'buy_price',
        'sell_price'  => 'sell_price',
    ];
    $orderBy = $sortMap[$sort] ?? $sortMap['gain_pct'];

    $dataStmt = $pdo->prepare("
        SELECT
            STRAP,
            seller,
            buyer,
            buy_date,
            sell_date,
            buy_price,
            sell_price,
            dollar_gain,
            gain_pct,
            hold_days
        FROM pinellis_flip_pairs
        $where
        ORDER BY $orderBy $dir
        LIMIT $perPage OFFSET $offset
    ");
    $dataStmt->execute($params);
    $records = $dataStmt->fetchAll();

    echo json_encode([
        'success' => true,
        'total'   => $total,
        'page'    => $page,
        'perPage' => $perPage,
        'records' => $records,
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
