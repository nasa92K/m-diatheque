<?php
require_once __DIR__ . '/lib/auth.php';

ensure_user_table($pdo);

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $error = "Requête invalide (CSRF). Veuillez réessayer.";
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $password2 = (string)($_POST['password2'] ?? '');

        if ($username === '' || $password === '' || $password2 === '') {
            $error = "Veuillez remplir tous les champs obligatoires.";
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            $error = "Username invalide (3-50 caractères: lettres, chiffres, _ . -).";
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Email invalide.";
        } elseif (strlen($password) < 8) {
            $error = "Mot de passe trop court (8 caractères minimum).";
        } elseif ($password !== $password2) {
            $error = "Les mots de passe ne correspondent pas.";
        } else {
            // Vérifier d'abord l'unicité du username
            $checkUser = $pdo->prepare("SELECT 1 FROM utilisateur WHERE username = :u LIMIT 1");
            $checkUser->execute([':u' => $username]);

            $exists = (bool)$checkUser->fetchColumn();

            // Puis l'unicité de l'email uniquement si fourni
            if (!$exists && $email !== '') {
                $checkMail = $pdo->prepare("SELECT 1 FROM utilisateur WHERE email = :e LIMIT 1");
                $checkMail->execute([':e' => $email]);
                $exists = (bool)$checkMail->fetchColumn();
            }

            if ($exists) {
                $error = "Un compte existe déjà avec ce username ou cet email.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO utilisateur (username, email, password_hash, role) VALUES (:u, :e, :p, 'user')");
                $stmt->execute([':u' => $username, ':e' => ($email === '' ? null : $email), ':p' => $hash]);

                $success = "Compte créé. Vous pouvez maintenant vous connecter.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Médiathèque</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px;
        }
        .card {
            width:100%; max-width:560px; background:white; border-radius:16px;
            box-shadow:0 10px 30px rgba(0,0,0,0.2); padding:32px;
        }
        h1 { color:#667eea; margin-bottom:8px; font-size:2em; }
        p { color:#666; margin-bottom:24px; line-height:1.6; }
        .error { background:#e74c3c; color:white; padding:12px 14px; border-radius:10px; margin-bottom:16px; }
        .success { background:#2ecc71; color:white; padding:12px 14px; border-radius:10px; margin-bottom:16px; }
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
        .hint { color:#999; font-size:0.9em; margin-top:6px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Inscription</h1>
        <p>Créez un compte pour accéder à la médiathèque.</p>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="on">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <div class="row">
                <label for="username">Username *</label>
                <input id="username" name="username" type="text" required>
                <div class="hint">3-50 caractères: lettres, chiffres, _ . -</div>
            </div>
            <div class="row">
                <label for="email">Email (optionnel)</label>
                <input id="email" name="email" type="email">
            </div>
            <div class="row">
                <label for="password">Mot de passe *</label>
                <input id="password" name="password" type="password" required>
                <div class="hint">8 caractères minimum</div>
            </div>
            <div class="row">
                <label for="password2">Confirmer le mot de passe *</label>
                <input id="password2" name="password2" type="password" required>
            </div>
            <button class="btn" type="submit">Créer le compte</button>
        </form>

        <div class="links">
            <a href="login.php">Déjà un compte ? Se connecter</a>
            <a href="index.php">Retour</a>
        </div>
    </div>
</body>
</html>


