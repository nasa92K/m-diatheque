<?php
require_once __DIR__ . '/lib/auth.php';

// Exige que l'utilisateur soit connecté. Si non, redirection vers login.php
require_login('login.php');

// Récupérer les statistiques avec gestion d'erreurs
$stats = [];

try {
    $stats['adherents'] = $pdo->query("SELECT COUNT(*) FROM adherent")->fetchColumn();
} catch (PDOException $e) {
    $stats['adherents'] = 0;
}

try {
    $stats['documents'] = $pdo->query("SELECT COUNT(*) FROM document")->fetchColumn();
} catch (PDOException $e) {
    $stats['documents'] = 0;
}

try {
    // Vérifier si la colonne date_retour existe, sinon utiliser une requête alternative
    $stats['emprunts'] = $pdo->query("SELECT COUNT(*) FROM emprunt")->fetchColumn();
} catch (PDOException $e) {
    $stats['emprunts'] = 0;
}

try {
    $stats['bibliothecaires'] = $pdo->query("SELECT COUNT(*) FROM bibliothecaire")->fetchColumn();
} catch (PDOException $e) {
    $stats['bibliothecaires'] = 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Médiathèque - Accueil</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
            margin-bottom: 30px;
        }
        h1 {
            color: #667eea;
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        .subtitle {
            color: #666;
            font-size: 1.1em;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .stat-number {
            font-size: 3em;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        .stat-label {
            color: #666;
            font-size: 1.1em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .menu {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        .menu-item {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
            text-align: center;
        }
        .menu-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .menu-item h2 {
            font-size: 1.5em;
            margin-bottom: 15px;
        }
        .menu-item p {
            line-height: 1.6;
        }
        .icon {
            font-size: 3em;
            margin-bottom: 15px;
        }
        .logout-link {
            display: inline-block;
            margin-top: 10px;
            color: #e74c3c;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid #e74c3c;
            padding: 6px 14px;
            border-radius: 20px;
            background: rgba(255,255,255,0.8);
        }
        .logout-link:hover {
            background: #e74c3c;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>📚 Médiathèque</h1>
            <p class="subtitle">Système de gestion de bibliothèque</p>
            <a href="logout.php" class="logout-link">Se déconnecter</a>
        </header>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['adherents']; ?></div>
                <div class="stat-label">Adhérents</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['documents']; ?></div>
                <div class="stat-label">Documents</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['emprunts']; ?></div>
                <div class="stat-label">Emprunts en cours</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['bibliothecaires']; ?></div>
                <div class="stat-label">Bibliothécaires</div>
            </div>
        </div>

        <div class="menu">
            <a href="adherents.php" class="menu-item">
                <div class="icon">👥</div>
                <h2>Gestion des Adhérents</h2>
                <p>Ajouter, modifier ou supprimer des adhérents</p>
            </a>
            
            <a href="documents.php" class="menu-item">
                <div class="icon">📖</div>
                <h2>Gestion des Documents</h2>
                <p>Consulter et gérer le catalogue de documents</p>
            </a>
            
            <a href="emprunts.php" class="menu-item">
                <div class="icon">📋</div>
                <h2>Gestion des Emprunts</h2>
                <p>Enregistrer et suivre les emprunts</p>
            </a>
            
            <a href="recherche.php" class="menu-item">
                <div class="icon">🔍</div>
                <h2>Recherche</h2>
                <p>Rechercher des documents et adhérents</p>
            </a>
        </div>
    </div>
</body>
</html>