<?php
$host     = '127.0.0.1';          // ← Critical: NOT 'localhost'
$port     = '4444';               // ← Your custom port
$dbname   = 'todo_app';           // If DB doesn't exist yet, comment this out or create it first
$username = 'todo_user';
$password = 'todopass26';       // ← Your root password from earlier

$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Connected successfully! MySQL is reachable on port 4444.";
    // Optional: Test a simple query
    $stmt = $pdo->query("SELECT VERSION()");
    echo "<br>MariaDB/MySQL version: " . $stmt->fetchColumn();
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>