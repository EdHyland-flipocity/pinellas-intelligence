<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname=rt_realestate;charset=utf8mb3',
        'retracker',
        'RealEstate2026!'
    );
    echo "Connected OK\n";
    $count = $pdo->query("SELECT COUNT(*) FROM llc_pinellis")->fetchColumn();
    echo "Row count: $count\n";
} catch (PDOException $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}
