<?php
require_once __DIR__ . '/lib/auth.php';
require_login();

// ========================================
// DÉTECTION DYNAMIQUE DES COLONNES
// ========================================
$adherentColumns = [];
$idColumnName = null; // Nom réel de la colonne ID
$hasDateInscription = false;

try {
    $colsStmt = $pdo->query("DESCRIBE adherent");
    $columnsInfo = $colsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columnsInfo as $col) {
        $columnName = $col['Field'];
        $adherentColumns[] = $columnName;
        
        // Détecter la colonne ID (peut être 'id', 'id_adherent', 'adherent_id', etc.)
        if (in_array(strtolower($columnName), ['id', 'id_adherent', 'adherent_id', 'idadherent'])) {
            $idColumnName = $columnName;
        }
        
        // Détecter la présence de date_inscription
        if (strtolower($columnName) === 'date_inscription') {
            $hasDateInscription = true;
        }
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la détection des colonnes: " . $e->getMessage());
    $adherentColumns = [];
}

// Si aucune colonne ID n'a été détectée, on utilise 'id' par défaut (et ça causera une erreur explicite)
if ($idColumnName === null) {
    $idColumnName = 'id';
    error_log("ATTENTION: Aucune colonne ID détectée dans la table adherent. Colonnes disponibles: " . implode(', ', $adherentColumns));
}

// ========================================
// TRAITEMENT DE L'AJOUT D'UN ADHÉRENT
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter') {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $message = "Requête invalide (CSRF). Veuillez réessayer.";
    } else {
        $nom = trim((string)$_POST['nom']);
        $prenom = trim((string)$_POST['prenom']);
        $email = trim((string)$_POST['email']);
        $telephone = trim((string)($_POST['telephone'] ?? ''));
        $adresse = trim((string)($_POST['adresse'] ?? ''));

        if ($hasDateInscription) {
            $sql = "INSERT INTO adherent (nom, prenom, email, telephone, adresse, date_inscription) 
                    VALUES (:nom, :prenom, :email, :telephone, :adresse, NOW())";
        } else {
            $sql = "INSERT INTO adherent (nom, prenom, email, telephone, adresse) 
                    VALUES (:nom, :prenom, :email, :telephone, :adresse)";
        }

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nom' => $nom,
                ':prenom' => $prenom,
                ':email' => $email,
                ':telephone' => $telephone !== '' ? $telephone : null,
                ':adresse' => $adresse !== '' ? $adresse : null,
            ]);
            $message = "Adhérent ajouté avec succès !";
        } catch (PDOException $e) {
            $message = "Erreur lors de l'ajout de l'adhérent: " . $e->getMessage();
            error_log("Erreur INSERT adherent: " . $e->getMessage());
        }
    }
}

// ========================================
// TRAITEMENT DE LA SUPPRESSION
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'supprimer') {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $message = "Requête de suppression invalide (CSRF).";
    } else {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                // Utiliser le nom de colonne détecté dynamiquement
                $stmt = $pdo->prepare("DELETE FROM adherent WHERE $idColumnName = :id");
                $stmt->execute([':id' => $id]);
                $message = "Adhérent supprimé avec succès !";
            } catch (PDOException $e) {
                $message = "Erreur lors de la suppression: " . $e->getMessage();
                error_log("Erreur DELETE adherent: " . $e->getMessage());
            }
        }
    }
}

// ========================================
// RÉCUPÉRATION DES ADHÉRENTS
// ========================================
$adherents = [];
try {
    // Construction dynamique de la requête SELECT avec les colonnes disponibles
    $selectColumns = [];
    
    // Toujours inclure la colonne ID en premier
    $selectColumns[] = $idColumnName;
    
    // Ajouter les autres colonnes si elles existent
    $expectedColumns = ['nom', 'prenom', 'email', 'telephone', 'adresse'];
    foreach ($expectedColumns as $col) {
        if (in_array($col, $adherentColumns)) {
            $selectColumns[] = $col;
        }
    }
    
    // Ajouter date_inscription si elle existe
    if ($hasDateInscription) {
        $selectColumns[] = 'date_inscription';
    }
    
    $selectClause = implode(', ', $selectColumns);
    $sql = "SELECT $selectClause FROM adherent ORDER BY nom, prenom";
    
    $adherents = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $message = "Erreur lors de la récupération des adhérents: " . $e->getMessage();
    error_log("Erreur SELECT adherents: " . $e->getMessage());
    $adherents = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Adhérents</title>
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
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        h1 {
            color: #667eea;
            font-size: 2em;
        }
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 1em;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }
        .btn-danger {
            background: #e74c3c;
            color: white;
            font-size: 0.9em;
            padding: 8px 15px;
        }
        .btn-danger:hover {
            background: #c0392b;
        }
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        .message {
            background: #2ecc71;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .message.error {
            background: #e74c3c;
        }
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: none;
        }
        .form-container.active {
            display: block;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }
        input, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            transition: border 0.3s;
        }
        input:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        .table-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #667eea;
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.9em;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .actions {
            display: flex;
            gap: 10px;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .debug-info {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 10px;
            margin-bottom: 20px;
            font-size: 0.9em;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>👥 Gestion des Adhérents</h1>
            <div>
                <button class="btn btn-primary" onclick="toggleForm()">+ Nouvel Adhérent</button>
                <a href="index.php" class="btn btn-secondary">← Retour</a>
            </div>
        </header>

        <?php if (isset($message)): ?>
            <div class="message <?php echo (strpos($message, 'Erreur') !== false) ? 'error' : ''; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (count($adherentColumns) > 0): ?>
            <!-- Informations de débogage (à retirer en production) -->
            <div class="debug-info">
                <strong>🔧 Informations de structure:</strong><br>
                Colonne ID détectée: <code><?php echo htmlspecialchars($idColumnName); ?></code><br>
                Colonnes disponibles: <code><?php echo htmlspecialchars(implode(', ', $adherentColumns)); ?></code>
            </div>
        <?php endif; ?>

        <div class="form-container" id="formContainer">
            <h2 style="margin-bottom: 25px; color: #667eea;">Ajouter un nouvel adhérent</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="action" value="ajouter">
                <div class="grid-2">
                    <div class="form-group">
                        <label>Nom *</label>
                        <input type="text" name="nom" required>
                    </div>
                    <div class="form-group">
                        <label>Prénom *</label>
                        <input type="text" name="prenom" required>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="tel" name="telephone">
                    </div>
                </div>
                <div class="form-group">
                    <label>Adresse</label>
                    <textarea name="adresse" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <button type="button" class="btn btn-secondary" onclick="toggleForm()">Annuler</button>
            </form>
        </div>

        <div class="table-container">
            <h2 style="margin-bottom: 20px; color: #667eea;">Liste des adhérents (<?php echo count($adherents); ?>)</h2>
            <?php if (count($adherents) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Email</th>
                            <th>Téléphone</th>
                            <?php if ($hasDateInscription): ?>
                                <th>Date d'inscription</th>
                            <?php endif; ?>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($adherents as $adherent): ?>
                        <?php
                            // Utiliser le nom de colonne détecté dynamiquement pour l'ID
                            $id       = $adherent[$idColumnName] ?? null;
                            $nom      = htmlspecialchars($adherent['nom']     ?? 'Nom inconnu');
                            $prenom   = htmlspecialchars($adherent['prenom']  ?? 'Prénom inconnu');
                            $email    = htmlspecialchars($adherent['email']   ?? 'Email non renseigné');
                            $tel      = htmlspecialchars($adherent['telephone'] ?? '-');
                            $dateIns  = $adherent['date_inscription'] ?? null;

                            // Si l'ID est manquant, on ignore la ligne
                            if ($id === null) {
                                error_log("Adhérent sans ID trouvé dans la liste");
                                continue;
                            }
                        ?>
                        <tr>
                            <td><?php echo (int)$id; ?></td>
                            <td><?php echo $nom; ?></td>
                            <td><?php echo $prenom; ?></td>
                            <td><?php echo $email; ?></td>
                            <td><?php echo $tel; ?></td>
                            <?php if ($hasDateInscription): ?>
                                <td>
                                    <?php
                                    if (!empty($dateIns)) {
                                        echo date('d/m/Y', strtotime($dateIns));
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                            <?php endif; ?>
                            <td class="actions">
                                <a href="adherent_detail.php?id=<?php echo (int)$id; ?>" class="btn btn-primary" style="font-size: 0.9em; padding: 8px 15px;">Détails</a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Voulez-vous vraiment supprimer cet adhérent ?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
                                    <button type="submit" class="btn btn-danger">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #95a5a6; padding: 40px 0;">
                    Aucun adhérent enregistré. Cliquez sur "+ Nouvel Adhérent" pour commencer.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleForm() {
            const form = document.getElementById('formContainer');
            form.classList.toggle('active');
        }
    </script>
</body>
</html>