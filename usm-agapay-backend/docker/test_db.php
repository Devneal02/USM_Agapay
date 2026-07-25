<?php
$start = microtime(true);
try {
    $pdo = new PDO(
        "sqlsrv:Server=sqlserver,1433;Database=USM_Agapay;Encrypt=yes;TrustServerCertificate=true",
        "sa",
        "Agapay_Strong!2026"
    );
    echo "DB connection: " . (microtime(true) - $start) . "s\n";
    $stmt = $pdo->query("SELECT 1 AS test");
    echo "Query: " . (microtime(true) - $start) . "s\n";
    echo "Result: " . $stmt->fetch(PDO::FETCH_ASSOC)['test'] . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
echo "Total: " . (microtime(true) - $start) . "s\n";
