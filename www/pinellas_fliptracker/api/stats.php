<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

set_time_limit(120);
ini_set('memory_limit', '256M');

$yearFrom = (int)($_GET['year_from'] ?? 2021);
$yearTo   = (int)($_GET['year_to']   ?? 2026);
$minGain  = (float)($_GET['min_gain'] ?? -999);
$minHold  = (int)($_GET['min_hold']  ?? 0);
$maxHold  = (int)($_GET['max_hold']  ?? 99999);
$grantor  = trim($_GET['grantor'] ?? '');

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

    // Stats
    $stats = $pdo->query("
        SELECT
            COUNT(*) AS total_flips,
            COUNT(DISTINCT s1.STRAP) AS unique_parcels,
            ROUND(AVG((s2.Price - s1.Price) / s1.Price * 100), 1) AS avg_gain_pct,
            ROUND(AVG(s2.Price - s1.Price), 0) AS avg_dollar_gain,
            ROUND(AVG(DATEDIFF(s2.SaleDate, s1.SaleDate)), 0) AS avg_hold_days,
            SUM(CASE WHEN s2.Price > s1.Price THEN 1 ELSE 0 END) AS profitable_flips,
            ROUND(SUM(s2.Price - s1.Price), 0) AS total_value_created,
            ROUND(MAX((s2.Price - s1.Price) / s1.Price * 100), 1) AS best_flip_pct
        $baseWhere
    ")->fetch();

    // Gain distribution
    $distribution = $pdo->query("
        SELECT
            CASE
                WHEN (s2.Price-s1.Price)/s1.Price*100 < 0   THEN 'Loss'
                WHEN (s2.Price-s1.Price)/s1.Price*100 < 10  THEN '0–10%'
                WHEN (s2.Price-s1.Price)/s1.Price*100 < 25  THEN '10–25%'
                WHEN (s2.Price-s1.Price)/s1.Price*100 < 50  THEN '25–50%'
                WHEN (s2.Price-s1.Price)/s1.Price*100 < 100 THEN '50–100%'
                ELSE '100%+'
            END AS gain_bucket,
            COUNT(*) AS cnt
        $baseWhere
        GROUP BY gain_bucket
        ORDER BY FIELD(gain_bucket,'Loss','0–10%','10–25%','25–50%','50–100%','100%+')
    ")->fetchAll();

    // Hold period distribution
    $holdDist = $pdo->query("
        SELECT
            CASE
                WHEN DATEDIFF(s2.SaleDate,s1.SaleDate) < 90   THEN '< 3mo'
                WHEN DATEDIFF(s2.SaleDate,s1.SaleDate) < 180  THEN '3–6mo'
                WHEN DATEDIFF(s2.SaleDate,s1.SaleDate) < 365  THEN '6–12mo'
                WHEN DATEDIFF(s2.SaleDate,s1.SaleDate) < 730  THEN '1–2yr'
                WHEN DATEDIFF(s2.SaleDate,s1.SaleDate) < 1460 THEN '2–4yr'
                ELSE '4yr+'
            END AS hold_bucket,
            COUNT(*) AS cnt
        $baseWhere
        GROUP BY hold_bucket
        ORDER BY FIELD(hold_bucket,'< 3mo','3–6mo','6–12mo','1–2yr','2–4yr','4yr+')
    ")->fetchAll();

    // Flip activity by year
    $byYear = $pdo->query("
        SELECT
            YEAR(s1.SaleDate) AS buy_year,
            COUNT(*) AS flips,
            ROUND(AVG((s2.Price-s1.Price)/s1.Price*100),1) AS avg_gain
        $baseWhere
        GROUP BY YEAR(s1.SaleDate)
        ORDER BY buy_year
    ")->fetchAll();

    echo json_encode([
        'success'      => true,
        'stats'        => $stats,
        'distribution' => $distribution,
        'holdDist'     => $holdDist,
        'byYear'       => $byYear,
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
