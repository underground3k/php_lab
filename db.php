<?php
// Prisijungimas prie duomenu bazes (PDO)
require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        )
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo '<p style="font-family:sans-serif;color:#b00">Nepavyko prisijungti prie duomenų bazės. '
       . 'Patikrinkite nustatymus faile config.php.</p>';
    exit;
}
