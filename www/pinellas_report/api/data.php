<?php
header('Content-Type: application/json');

$landUse   = trim($_GET['land_use'] ?? '');
$cacheKey  = 'pinellas_report_cache_' . ($landUse !== '' ? md5($landUse) : 'all') . '.json';
$cacheFile = sys_get_temp_dir() . '/' . $cacheKey;
$cacheTTL  = 86400;

if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTTL) {
    echo file_get_contents($cacheFile);
    exit;
}

require_once __DIR__ . '/../includes/db.php';
set_time_limit(120);
ini_set('memory_limit', '256M');

try {
    $pdo = getDBConnection();
    $pdo->exec("SET SESSION sql_mode=''");

    $landUseJoin  = 'JOIN pinellis_parcels pp ON ps.STRAP = pp.STRAP';
    $landUseCond  = $landUse !== '' ? 'AND pp.LandUseCd = :landUse' : '';
    $bindLandUse  = function($stmt) use ($landUse) {
        if ($landUse !== '') $stmt->bindValue(':landUse', $landUse);
    };

    // 1. Quarterly price + volume trend
    $stmt = $pdo->prepare("
        SELECT
            YEAR(ps.SaleDate) AS yr,
            QUARTER(ps.SaleDate) AS qtr,
            CONCAT(YEAR(ps.SaleDate), ' Q', QUARTER(ps.SaleDate)) AS label,
            COUNT(*) AS transactions,
            ROUND(AVG(CASE WHEN ps.Price > 10000 AND ps.Price < 50000000 THEN ps.Price END), 0) AS avg_price,
            SUM(CASE WHEN ps.QualifiedFlg = 'Q' THEN 1 ELSE 0 END) AS qualified,
            SUM(CASE WHEN ps.QualifiedFlg = 'U' THEN 1 ELSE 0 END) AS unqualified,
            SUM(CASE WHEN ps.QualifiedFlg = 'M' THEN 1 ELSE 0 END) AS multi_parcel,
            ROUND(SUM(CASE WHEN ps.QualifiedFlg != 'Q' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) AS stress_index
        FROM pinellis_sales ps
        $landUseJoin
        WHERE ps.SaleDate IS NOT NULL AND YEAR(ps.SaleDate) BETWEEN 2021 AND 2026
        $landUseCond
        GROUP BY YEAR(ps.SaleDate), QUARTER(ps.SaleDate)
        ORDER BY yr, qtr
    ");
    $bindLandUse($stmt);
    $stmt->execute();
    $quarterly = $stmt->fetchAll();

    // 2. Annual summary
    $stmt = $pdo->prepare("
        SELECT
            YEAR(ps.SaleDate) AS yr,
            COUNT(*) AS transactions,
            ROUND(AVG(CASE WHEN ps.Price > 10000 AND ps.Price < 50000000 THEN ps.Price END), 0) AS avg_price,
            ROUND(MAX(CASE WHEN ps.Price < 50000000 THEN ps.Price END), 0) AS max_price,
            ROUND(MIN(CASE WHEN ps.Price > 10000 THEN ps.Price END), 0) AS min_price,
            COUNT(DISTINCT ps.STRAP) AS unique_parcels,
            SUM(CASE WHEN ps.QualifiedFlg = 'Q' THEN 1 ELSE 0 END) AS qualified,
            ROUND(SUM(CASE WHEN ps.QualifiedFlg != 'Q' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) AS stress_index
        FROM pinellis_sales ps
        $landUseJoin
        WHERE ps.SaleDate IS NOT NULL AND YEAR(ps.SaleDate) BETWEEN 2021 AND 2025
        $landUseCond
        GROUP BY YEAR(ps.SaleDate)
        ORDER BY yr
    ");
    $bindLandUse($stmt);
    $stmt->execute();
    $annual = $stmt->fetchAll();

    // 3. Price tier distribution by year
    $stmt = $pdo->prepare("
        SELECT
            YEAR(ps.SaleDate) AS yr,
            SUM(CASE WHEN ps.Price BETWEEN 10000 AND 300000 THEN 1 ELSE 0 END) AS under_300k,
            SUM(CASE WHEN ps.Price BETWEEN 300001 AND 500000 THEN 1 ELSE 0 END) AS t300_500k,
            SUM(CASE WHEN ps.Price BETWEEN 500001 AND 750000 THEN 1 ELSE 0 END) AS t500_750k,
            SUM(CASE WHEN ps.Price BETWEEN 750001 AND 1000000 THEN 1 ELSE 0 END) AS t750k_1m,
            SUM(CASE WHEN ps.Price BETWEEN 1000001 AND 3000000 THEN 1 ELSE 0 END) AS t1m_3m,
            SUM(CASE WHEN ps.Price > 3000000 AND ps.Price < 50000000 THEN 1 ELSE 0 END) AS over_3m,
            COUNT(CASE WHEN ps.Price > 10000 AND ps.Price < 50000000 AND ps.QualifiedFlg='Q' THEN 1 END) AS total
        FROM pinellis_sales ps
        $landUseJoin
        WHERE ps.SaleDate IS NOT NULL AND YEAR(ps.SaleDate) BETWEEN 2021 AND 2025
        AND ps.QualifiedFlg = 'Q'
        $landUseCond
        GROUP BY YEAR(ps.SaleDate)
        ORDER BY yr
    ");
    $bindLandUse($stmt);
    $stmt->execute();
    $tierShift = $stmt->fetchAll();

    // 4. Top cities by volume and avg price
    $stmt = $pdo->prepare("
        SELECT
            pp.SiteCity AS city,
            COUNT(*) AS sales,
            ROUND(AVG(CASE WHEN ps.Price > 10000 AND ps.Price < 50000000 THEN ps.Price END), 0) AS avg_price,
            ROUND(MIN(CASE WHEN ps.Price > 10000 THEN ps.Price END), 0) AS min_price,
            ROUND(MAX(CASE WHEN ps.Price < 50000000 THEN ps.Price END), 0) AS max_price
        FROM pinellis_sales ps
        JOIN pinellis_parcels pp ON ps.STRAP = pp.STRAP
        WHERE ps.QualifiedFlg = 'Q'
        AND ps.Price > 10000 AND ps.Price < 50000000
        AND pp.SiteCity IS NOT NULL AND pp.SiteCity != ''
        AND YEAR(ps.SaleDate) BETWEEN 2021 AND 2025
        $landUseCond
        GROUP BY pp.SiteCity
        HAVING sales >= 100
        ORDER BY sales DESC
        LIMIT 15
    ");
    $bindLandUse($stmt);
    $stmt->execute();
    $cityData = $stmt->fetchAll();

    // 5. Waterfront premium
    $stmt = $pdo->prepare("
        SELECT
            pp.WaterfrontYN AS waterfront,
            COUNT(*) AS sales,
            ROUND(AVG(CASE WHEN ps.Price > 10000 AND ps.Price < 50000000 THEN ps.Price END), 0) AS avg_price,
            YEAR(ps.SaleDate) AS yr
        FROM pinellis_sales ps
        JOIN pinellis_parcels pp ON ps.STRAP = pp.STRAP
        WHERE ps.QualifiedFlg = 'Q'
        AND ps.Price > 10000 AND ps.Price < 50000000
        AND YEAR(ps.SaleDate) BETWEEN 2021 AND 2025
        AND pp.WaterfrontYN IS NOT NULL
        $landUseCond
        GROUP BY pp.WaterfrontYN, YEAR(ps.SaleDate)
        ORDER BY yr, waterfront
    ");
    $bindLandUse($stmt);
    $stmt->execute();
    $waterfront = $stmt->fetchAll();

    // 6. Homestead vs investor (non-homestead) breakdown
    $stmt = $pdo->prepare("
        SELECT
            YEAR(ps.SaleDate) AS yr,
            SUM(CASE WHEN pp.Homestead = 'Y' THEN 1 ELSE 0 END) AS homestead_sales,
            SUM(CASE WHEN pp.Homestead != 'Y' OR pp.Homestead IS NULL THEN 1 ELSE 0 END) AS investor_sales,
            ROUND(AVG(CASE WHEN pp.Homestead = 'Y' AND ps.Price > 10000 AND ps.Price < 50000000 THEN ps.Price END), 0) AS homestead_avg,
            ROUND(AVG(CASE WHEN (pp.Homestead != 'Y' OR pp.Homestead IS NULL) AND ps.Price > 10000 AND ps.Price < 50000000 THEN ps.Price END), 0) AS investor_avg
        FROM pinellis_sales ps
        JOIN pinellis_parcels pp ON ps.STRAP = pp.STRAP
        WHERE ps.QualifiedFlg = 'Q'
        AND ps.Price > 10000 AND ps.Price < 50000000
        AND YEAR(ps.SaleDate) BETWEEN 2021 AND 2025
        $landUseCond
        GROUP BY YEAR(ps.SaleDate)
        ORDER BY yr
    ");
    $bindLandUse($stmt);
    $stmt->execute();
    $homestead = $stmt->fetchAll();

    // 7. Monthly volume for 2023-2026 (granular recent trend)
    $stmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(ps.SaleDate, '%Y-%m') AS month,
            COUNT(*) AS transactions,
            ROUND(AVG(CASE WHEN ps.Price > 10000 AND ps.Price < 50000000 THEN ps.Price END), 0) AS avg_price
        FROM pinellis_sales ps
        $landUseJoin
        WHERE ps.QualifiedFlg = 'Q'
        AND ps.SaleDate >= '2023-01-01'
        $landUseCond
        GROUP BY DATE_FORMAT(ps.SaleDate, '%Y-%m')
        ORDER BY month
    ");
    $bindLandUse($stmt);
    $stmt->execute();
    $monthly = $stmt->fetchAll();

    // 8. Key metrics
    $peakQtr  = '2021 Q2';
    $peakPrice = 0;
    $latestPrice = 0;
    foreach ($quarterly as $q) {
        if ($q['avg_price'] > $peakPrice) {
            $peakPrice = $q['avg_price'];
            $peakQtr = $q['label'];
        }
        $latestPrice = $q['avg_price'];
    }
    $correctionPct = $peakPrice > 0 ? round(($latestPrice - $peakPrice) / $peakPrice * 100, 1) : 0;

    $summary = [
        'total_transactions' => array_sum(array_column($annual, 'transactions')),
        'unique_parcels'     => $annual ? array_sum(array_column($annual, 'unique_parcels')) : 0,
        'years_covered'      => 6,
        'peak_quarter'       => $peakQtr,
        'peak_price'         => $peakPrice,
        'latest_price'       => $latestPrice,
        'correction_pct'     => $correctionPct,
        'avg_stress_2025'    => end($annual)['stress_index'] ?? 0,
        'waterfront_premium' => 'calculated',
    ];

    $result = json_encode([
        'success'    => true,
        'quarterly'  => $quarterly,
        'annual'     => $annual,
        'tierShift'  => $tierShift,
        'cityData'   => $cityData,
        'waterfront' => $waterfront,
        'homestead'  => $homestead,
        'monthly'    => $monthly,
        'summary'    => $summary,
    ]);

    file_put_contents($cacheFile, $result);
    echo $result;

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
