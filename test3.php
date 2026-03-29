<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
  $pdo = new PDO("mysql:host=localhost;port=3307;dbname=limanshop;charset=utf8mb4", "root", "");
  echo "✓ Connection SUCCESS!\n";
  
  // Проверим, есть ли таблицы
  $stmt = $pdo->query("SHOW TABLES");
  $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
  
  echo "\nTables in limanshop:\n";
  if (empty($tables)) {
    echo "❌ NO TABLES!\n";
  } else {
    foreach ($tables as $table) {
      echo "  ✓ " . $table . "\n";
    }
  }
  
} catch (PDOException $e) {
  echo "✗ Connection FAILED!\n";
  echo $e->getMessage() . "\n";
}
?>