<?php
require_once __DIR__ . '/lib/auth.php';

ensure_user_table($pdo);

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = null;
$next = isset($_GET['next']) ? (string)$_GET['next'] : 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $error = "Requête invalide (CSRF). Veuillez réessayer.";
    } else {
        $identifiant = trim((string)($_POST['identifiant'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($identifiant === '' || $password === '') {
            $error = "Veuillez saisir votre identifiant et votre mot de passe.";
        } else {
            // Utiliser deux paramètres distincts pour MySQL (ATTR_EMULATE_PREPARES = false)
            $stmt = $pdo->prepare("
                SELECT id, username, role, password_hash 
                FROM utilisateur 
                WHERE username = :u OR email = :e 
                LIMIT 1
            ");
            $stmt->execute([':u' => $identifiant, ':e' => $identifiant]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                login_user($user);
                // Nettoyage du paramètre next: on n'autorise qu'une URL relative
                if (!is_string($next) || $next === '' || str_contains($next, '://') || str_starts_with($next, '//')) {
                    $next = 'index.php';
                }
                header('Location: ' . $next);
                exit;
            }

            $error = "Identifiants incorrects.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Médiathèque</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px;
        }
        .card {
            width:100%; max-width:520px; background:white; border-radius:16px;
            box-shadow:0 10px 30px rgba(0,0,0,0.2); padding:32px;
        }
        h1 { color:#667eea; margin-bottom:8px; font-size:2em; }
        p { color:#666; margin-bottom:24px; line-height:1.6; }
        .error { background:#e74c3c; color:white; padding:12px 14px; border-radius:10px; margin-bottom:16px; }
        .row { margin-bottom:14px; }
        label { display:block; margin-bottom:8px; color:#333; font-weight:600; }
        input {
            width:100%; padding:12px; border:2px solid #ddd; border-radius:10px; font-size:1em;
        }
        input:focus { outline:none; border-color:#667eea; }
        .btn {
            width:100%; padding:12px 16px; border:none; border-radius:10px; cursor:pointer;
            background:#667eea; color:white; font-size:1.05em; font-weight:600;
            transition: all .2s;
        }
        .btn:hover { background:#5568d3; transform: translateY(-1px); }
        .links { margin-top:16px; display:flex; justify-content:space-between; gap:10px; }
        a { color:#667eea; text-decoration:none; font-weight:600; }
        a:hover { text-decoration:underline; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Connexion</h1>
        <p>Connectez-vous pour accéder à la médiathèque.</p>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="on">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <div class="row">
                <label for="identifiant">Identifiant (username ou email)</label>
                <input id="identifiant" name="identifiant" type="text" required>
            </div>
            <div class="row">
                <label for="password">Mot de passe</label>
                <input id="password" name="password" type="password" required>
            </div>
            <button class="btn" type="submit">Se connecter</button>
        </form>

        <div class="links">
            <a href="register.php">Créer un compte</a>
            <a href="index.php">Retour</a>
        </div>
    </div>
</body>
</html>


