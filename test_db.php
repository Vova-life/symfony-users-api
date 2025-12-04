<?php
try {
    echo "--- DIAGNOSTIC START ---\n";
    // 1. Які драйвери бачить PHP
    $drivers = PDO::getAvailableDrivers();
    echo "Available drivers: " . implode(", ", $drivers) . "\n";

    if (!in_array('mysql', $drivers)) {
        die("ERROR: 'mysql' driver is NOT in the list!\n");
    }

    // 2. Тест підключення
    $dsn = "mysql:host=db;port=3306;dbname=app_db;charset=utf8mb4";
    echo "Connecting to: $dsn ...\n";

    $pdo = new PDO($dsn, "root", "root");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "SUCCESS: Connection established!\n";
} catch (PDOException $e) {
    echo "ERROR: Connection failed: " . $e->getMessage() . "\n";
}
echo "--- DIAGNOSTIC END ---\n";