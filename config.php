<?php
// Configuration de la base de données
define('DB_HOST', 'localhost');
// La base utilisée s'appelle 'médiatheque' (avec accent). On garde un fallback sans accent.
define('DB_NAME', 'médiatheque');
define('DB_USER', 'root');
define('DB_PASS', '');

// Sessions: paramètres de sécurité (compatibles HTTP et HTTPS)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

// Connexion à la base de données
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    // Fallback: si une base "mediatheque" (sans accent) existe encore
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=mediatheque;charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
    } catch (PDOException $e2) {
        die("Erreur de connexion : " . $e->getMessage());
    }
}

// Démarrer la session
session_start();

// Rotation d'ID de session après authentification (et au démarrage si on a un flag)
if (!empty($_SESSION['__regenerate_id'])) {
    session_regenerate_id(true);
    unset($_SESSION['__regenerate_id']);
}
?>