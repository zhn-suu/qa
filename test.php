<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "1. Testing PHP...\n";
var_dump(extension_loaded('pdo'));
var_dump(extension_loaded('pdo_mysql'));

echo "\n2. Testing connection...\n";
try {
  $pdo = new PDO("mysql:host=localhost;port=3307;dbname=liman", "root", "");
  echo "✓ Connection SUCCESS!\n";
  
  $result = $pdo->query("SELECT COUNT(*) FROM orders");
  $count = $result->fetchColumn();
  echo "Orders in DB: " . $count . "\n";
  
} catch (PDOException $e) {
  echo "✗ Connection FAILED!\n";
  echo $e->getMessage() . "\n";
  echo "Code: " . $e->getCode() . "\n";
}
?>