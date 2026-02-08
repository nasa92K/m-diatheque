<?php
require_once __DIR__ . '/../config.php';

function ensure_user_table(PDO $pdo): void {
    // Tente de décrire la table existante
    try {
        $columns = $pdo->query("DESCRIBE utilisateur")->fetchAll();
    } catch (PDOException $e) {
        $columns = null;
    }

    $needFreshTable = false;

    if ($columns === null) {
        // Table inexistante
        $needFreshTable = true;
    } else {
        // Vérifier les colonnes indispensables
        $required = ['id', 'username', 'password_hash'];
        $existing = array_column($columns, 'Field');
        foreach ($required as $col) {
            if (!in_array($col, $existing, true)) {
                $needFreshTable = true;
                break;
            }
        }
    }

    if ($needFreshTable && $columns !== null) {
        // Sauvegarder l'ancienne table sous un autre nom pour ne rien écraser
        $suffix = date('Ymd_His');
        $pdo->exec("RENAME TABLE utilisateur TO utilisateur_legacy_" . $suffix);
    }

    if ($needFreshTable) {
        // Créer une table propre et sécurisée pour l'authentification
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS utilisateur (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) NOT NULL UNIQUE,
                email VARCHAR(255) NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role VARCHAR(30) NOT NULL DEFAULT 'user',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_validate(?string $token): bool {
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return !empty($_SESSION['user']);
}

function login_user(array $userRow): void {
    // Stocker un minimum d'info en session
    $_SESSION['user'] = [
        'id' => (int)$userRow['id'],
        'username' => (string)$userRow['username'],
        'role' => (string)($userRow['role'] ?? 'user'),
    ];
    $_SESSION['__regenerate_id'] = true;
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function require_login(string $redirectTo = 'login.php'): void {
    if (!is_logged_in()) {
        $next = $_SERVER['REQUEST_URI'] ?? 'index.php';
        header('Location: ' . $redirectTo . '?next=' . urlencode($next));
        exit;
    }
}


