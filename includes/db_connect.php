<?php
$envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
if (is_file($envPath)) {
    $envSettings = parse_ini_file($envPath, false, INI_SCANNER_RAW);
    if ($envSettings === false) {
        throw new RuntimeException('Unable to read the project .env file. Check its INI-style syntax.');
    }

    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'ADMIN_SETUP_KEY'] as $setting) {
        if (array_key_exists($setting, $envSettings) && getenv($setting) === false) {
            putenv($setting . '=' . $envSettings[$setting]);
        }
    }
}

$host = getenv('DB_HOST') ?: 'localhost';
$db = getenv('DB_NAME') ?: 'event_registration_db';
$user = getenv('DB_USER');
$pass = getenv('DB_PASSWORD');
$charset = 'utf8mb4';

if ($user === false || $pass === false) {
    throw new RuntimeException('Set DB_USER and DB_PASSWORD in the project .env file or the PHP environment.');
}

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    throw new RuntimeException('Unable to connect to the database. Check the server configuration and error log.');
}
