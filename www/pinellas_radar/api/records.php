<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

set_time_limit(30);
ini_set('memory_limit', '128M');

$minScore = (int)($_GET['min_score'] ?? 40);
$ownType  = trim($_GET['own_type'] ?? '');
$tier     = trim($_GET['tier'] ?? '');
$yrBought = trim($_GET['yr_bought'] ?? '');
$city     = trim($_GET['city'] ?? '');
$mode     = trim($_GET['mode'] ?? 'list');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = min(50, max(5, (int)($_GET['per_page'] ?? 15)));
$offset   = ($page - 1) * $perPage;

try {
    $pdo = getDBConnection();

    if ($mode === 'summary') {
        $stmt = $pdo->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN score>=80 THEN 1 ELSE 0 END) AS hot,
                SUM(CASE WHEN score>=60 AND score<80 THEN 1 ELSE 0 END) AS warm,
                ROUND(AVG(Price)) AS avg_price,
                ROUND(AVG(days_held)/365.0,1) AS avg_hold_yrs,
                ROUND(AVG(CASE WHEN JustValue > 10000 AND PremiumPaid BETWEEN -100 AND 500 THEN PremiumPaid END),1) AS avg_premium
            FROM pinellis_motivated_sellers WHERE score>=40
        ");
        echo json_encode(['success' => true, 'summary' => $stmt->fetch()]);
        exit;
    }

    $cond = ['score >= :minScore', 'JustValue > 10000', 'PremiumPaid BETWEEN -100 AND 500'];
    $params = [':minScore' => $minScore];

    if ($ownType === 'llc')       $cond[] = 'is_llc_owner = 1';
    if ($ownType === 'homestead') $cond[] = "Homestead = 'Y'";
    if ($tier !== '') {
        $cond[] = 'price_tier LIKE :tier';
        $params[':tier'] = '%' . $tier . '%';
    }
    if ($yrBought !== '') {
        $cond[] = 'yr_bought = :yrBought';
        $params[':yrBought'] = (int)$yrBought;
    }
    if ($city !== '') {
        $cond[] = '(SiteCity LIKE :city OR SiteAddress LIKE :city2)';
        $params[':city']  = '%' . $city . '%';
        $params[':city2'] = '%' . $city . '%';
    }

    $where = 'WHERE ' . implode(' AND ', $cond);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM pinellis_motivated_sellers $where");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $dataStmt = $pdo->prepare("
        SELECT
            Grantee, SiteAddress, SiteCity, SiteZip,
            Price, JustValue, PremiumPaid, days_held,
            score, score_reasons, Homestead, is_llc_owner,
            price_tier, MailState, yr_bought, YearBuilt, LivingSqft, WaterfrontYN
        FROM pinellis_motivated_sellers
        $where
        ORDER BY score DESC, Price DESC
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
