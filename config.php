<?php
$host = 'localhost';
$dbname = 'shanetr1_todo_app';
$user = 'shanetr1_root';      // Change to your MySQL username
$pass = 'Navy2615';          // Change to your MySQL password

try {
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>