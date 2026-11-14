<?php
// src/config.php
$host = 'localhost';
$dbname = 'kawala_db';
$username = 'root';
$password = ''; // Change if your XAMPP uses a password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    // In production, log this to a file instead of showing it
    die("
    <div style='font-family:sans-serif; text-align:center; padding:50px; background:#fef2f2; color:#991b1b;'>
        <h1>Database Connection Failed</h1>
        <p>Please check your config.php settings and ensure MySQL is running.</p>
        <p style='font-size:0.8em; color:#7f1d1d;'>" . htmlspecialchars($e->getMessage()) . "</p>
    </div>");
}
?>