<?php
header('Content-Type: application/json');

$cacheFile = sys_get_temp_dir() . '/pinellas_report_cache.json';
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

    // 1. Quarterly price + volume trend
    $quarterly = $pdo->query("
        SELECT
            YEAR(SaleDate) AS yr,
            QUARTER(SaleDate) AS qtr,
            CONCAT(YEAR(SaleDate), ' Q', QUARTER(SaleDate)) AS label,
            COUNT(*) AS transactions,
            ROUND(AVG(CASE WHEN Price > 10000 AND Price < 50000000 THEN Price END), 0) AS avg_price,
            SUM(CASE WHEN QualifiedFlg = 'Q' THEN 1 ELSE 0 END) AS qualified,
            SUM(CASE WHEN QualifiedFlg = 'U' THEN 1 ELSE 0 END) AS unqualified,
            SUM(CASE WHEN QualifiedFlg = 'M' THEN 1 ELSE 0 END) AS multi_parcel,
            ROUND(SUM(CASE WHEN QualifiedFlg != 'Q' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) AS stress_index
        FROM pinellis_sales
        WHERE SaleDate IS NOT NULL AND YEAR(SaleDate) BETWEEN 2021 AND 2026
        GROUP BY YEAR(SaleDate), QUARTER(SaleDate)
        ORDER BY yr, qtr
    ")->fetchAll();

    // 2. Annual summary
    $annual = $pdo->query("
        SELECT
            YEAR(SaleDate) AS yr,
            COUNT(*) AS transactions,
            ROUND(AVG(CASE WHEN Price > 10000 AND Price < 50000000 THEN Price END), 0) AS avg_price,
            ROUND(MAX(CASE WHEN Price < 50000000 THEN Price END), 0) AS max_price,
            ROUND(MIN(CASE WHEN Price > 10000 THEN Price END), 0) AS min_price,
            COUNT(DISTINCT STRAP) AS unique_parcels,
            SUM(CASE WHEN QualifiedFlg = 'Q' THEN 1 ELSE 0 END) AS qualified,
            ROUND(SUM(CASE WHEN QualifiedFlg != 'Q' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) AS stress_index
        FROM pinellis_sales
        WHERE SaleDate IS NOT NULL AND YEAR(SaleDate) BETWEEN 2021 AND 2025
        GROUP BY YEAR(SaleDate)
        ORDER BY yr
    ")->fetchAll();

    // 3. Price tier distribution by year
    $tierShift = $pdo->query("
        SELECT
            YEAR(SaleDate) AS yr,
            SUM(CASE WHEN Price BETWEEN 10000 AND 300000 THEN 1 ELSE 0 END) AS under_300k,
            SUM(CASE WHEN Price BETWEEN 300001 AND 500000 THEN 1 ELSE 0 END) AS t300_500k,
            SUM(CASE WHEN Price BETWEEN 500001 AND 750000 THEN 1 ELSE 0 END) AS t500_750k,
            SUM(CASE WHEN Price BETWEEN 750001 AND 1000000 THEN 1 ELSE 0 END) AS t750k_1m,
            SUM(CASE WHEN Price BETWEEN 1000001 AND 3000000 THEN 1 ELSE 0 END) AS t1m_3m,
            SUM(CASE WHEN Price > 3000000 AND Price < 50000000 THEN 1 ELSE 0 END) AS over_3m,
            COUNT(CASE WHEN Price > 10000 AND Price < 50000000 AND QualifiedFlg='Q' THEN 1 END) AS total
        FROM pinellis_sales
        WHERE SaleDate IS NOT NULL AND YEAR(SaleDate) BETWEEN 2021 AND 2025
        AND QualifiedFlg = 'Q'
        GROUP BY YEAR(SaleDate)
        ORDER BY yr
    ")->fetchAll();

    // 4. Top cities by volume and avg price
    $cityData = $pdo->query("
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
        GROUP BY pp.SiteCity
        HAVING sales >= 100
        ORDER BY sales DESC
        LIMIT 15
    ")->fetchAll();

    // 5. Waterfront premium
    $waterfront = $pdo->query("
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
        GROUP BY pp.WaterfrontYN, YEAR(ps.SaleDate)
        ORDER BY yr, waterfront
    ")->fetchAll();

    // 6. Homestead vs investor (non-homestead) breakdown
    $homestead = $pdo->query("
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
        GROUP BY YEAR(ps.SaleDate)
        ORDER BY yr
    ")->fetchAll();

    // 7. Monthly volume for 2024-2025 (granular recent trend)
    $monthly = $pdo->query("
        SELECT
            DATE_FORMAT(SaleDate, '%Y-%m') AS month,
            COUNT(*) AS transactions,
            ROUND(AVG(CASE WHEN Price > 10000 AND Price < 50000000 THEN Price END), 0) AS avg_price
        FROM pinellis_sales
        WHERE QualifiedFlg = 'Q'
        AND SaleDate >= '2023-01-01'
        GROUP BY DATE_FORMAT(SaleDate, '%Y-%m')
        ORDER BY month
    ")->fetchAll();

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
        'unique_parcels'     => 118901,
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
