
<?php
$host = 'localhost';
$db   = 'samp6731_db_sibata';
$user = 'samp6731_sibata_user';
$pass = 'samuel_45#';
$charset = 'utf8mb4';

$pdo = new PDO(
    "mysql:host=$host;dbname=$db;charset=$charset",
    $user,
    $pass,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);