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

try {
    $pdo = getDBConnection();

    // For hold-period and gain-bucket filters we still need the row-level
    // pinellis_flip_pairs table (pinellis_flip_stats is pre-aggregated by
    // year/type/seller, not by individual hold days), so distribution/holdDist
    // queries run against flip_pairs. Stats and byYear use the fast pre-agg table.

    $condPairs = [
        "YEAR(buy_date) >= :yearFrom",
        "YEAR(sell_date) <= :yearTo",
        "hold_days >= :minHold",
        "hold_days <= :maxHold",
        "gain_pct >= :minGain",
    ];
    $paramsPairs = [
        ':yearFrom' => $yearFrom, ':yearTo' => $yearTo,
        ':minHold'  => $minHold,  ':maxHold' => $maxHold,
        ':minGain'  => $minGain,
    ];
    if ($grantor !== '') {
        $condPairs[] = "seller LIKE :grantor";
        $paramsPairs[':grantor'] = '%' . $grantor . '%';
    }
    $wherePairs = 'WHERE ' . implode(' AND ', $condPairs);

    // Stats — from precomputed flip_stats, aggregated further in SQL
    $condStats = [
        "buy_yr >= :yearFrom",
        "sell_yr <= :yearTo",
        "avg_pct_gain >= :minGain",
    ];
    $paramsStats = [':yearFrom' => $yearFrom, ':yearTo' => $yearTo, ':minGain' => $minGain];
    if ($grantor !== '') {
        $condStats[] = "seller LIKE :grantor";
        $paramsStats[':grantor'] = '%' . $grantor . '%';
    }
    $whereStats = 'WHERE ' . implode(' AND ', $condStats);

    $statsStmt = $pdo->prepare("
        SELECT
            SUM(flips) AS total_flips,
            SUM(unique_parcels) AS unique_parcels,
            ROUND(SUM(avg_pct_gain * flips) / NULLIF(SUM(flips),0), 1) AS avg_gain_pct,
            ROUND(SUM(avg_dollar_gain * flips) / NULLIF(SUM(flips),0), 0) AS avg_dollar_gain,
            ROUND(SUM(avg_hold_days * flips) / NULLIF(SUM(flips),0), 0) AS avg_hold_days,
            SUM(profitable) AS profitable_flips,
            ROUND(SUM(total_gain), 0) AS total_value_created,
            MAX(max_pct_gain) AS best_flip_pct
        FROM pinellis_flip_stats
        $whereStats
    ");
    $statsStmt->execute($paramsStats);
    $stats = $statsStmt->fetch();

    // Gain distribution — needs row-level data
    $distStmt = $pdo->prepare("
        SELECT
            CASE
                WHEN gain_pct < 0   THEN 'Loss'
                WHEN gain_pct < 10  THEN '0–10%'
                WHEN gain_pct < 25  THEN '10–25%'
                WHEN gain_pct < 50  THEN '25–50%'
                WHEN gain_pct < 100 THEN '50–100%'
                ELSE '100%+'
            END AS gain_bucket,
            COUNT(*) AS cnt
        FROM pinellis_flip_pairs
        $wherePairs
        GROUP BY gain_bucket
        ORDER BY FIELD(gain_bucket,'Loss','0–10%','10–25%','25–50%','50–100%','100%+')
    ");
    $distStmt->execute($paramsPairs);
    $distribution = $distStmt->fetchAll();

    // Hold period distribution — needs row-level data
    $holdStmt = $pdo->prepare("
        SELECT
            CASE
                WHEN hold_days < 90   THEN '< 3mo'
                WHEN hold_days < 180  THEN '3–6mo'
                WHEN hold_days < 365  THEN '6–12mo'
                WHEN hold_days < 730  THEN '1–2yr'
                WHEN hold_days < 1460 THEN '2–4yr'
                ELSE '4yr+'
            END AS hold_bucket,
            COUNT(*) AS cnt
        FROM pinellis_flip_pairs
        $wherePairs
        GROUP BY hold_bucket
        ORDER BY FIELD(hold_bucket,'< 3mo','3–6mo','6–12mo','1–2yr','2–4yr','4yr+')
    ");
    $holdStmt->execute($paramsPairs);
    $holdDist = $holdStmt->fetchAll();

    // Flip activity by year — from precomputed flip_stats
    $byYearStmt = $pdo->prepare("
        SELECT
            buy_yr AS buy_year,
            SUM(flips) AS flips,
            ROUND(SUM(avg_pct_gain * flips) / NULLIF(SUM(flips),0), 1) AS avg_gain
        FROM pinellis_flip_stats
        $whereStats
        GROUP BY buy_yr
        ORDER BY buy_yr
    ");
    $byYearStmt->execute($paramsStats);
    $byYear = $byYearStmt->fetchAll();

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
