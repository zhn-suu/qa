<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
  // Подключимся БЕЗ указания БД, только к серверу
  $pdo = new PDO("mysql:host=localhost;port=3307", "root", "");
  echo "✓ Connected to MySQL server!\n\n";
  
  // Получим список всех БД
  echo "Databases on server:\n";
  $result = $pdo->query("SHOW DATABASES");
  $databases = $result->fetchAll(PDO::FETCH_COLUMN);
  
  foreach ($databases as $db) {
    echo "  - " . $db . "\n";
  }
  
  // Проверим, есть ли 'liman'
  if (in_array('liman', $databases)) {
    echo "\n✓ Database 'liman' FOUND!\n";
  } else {
    echo "\n✗ Database 'liman' NOT FOUND!\n";
  }
  
} catch (PDOException $e) {
  echo "✗ Connection FAILED!\n";
  echo $e->getMessage() . "\n";
}
?>