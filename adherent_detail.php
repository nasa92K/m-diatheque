<?php
require_once __DIR__ . '/lib/auth.php';
require_login();

// ========================================
// DÉTECTION DYNAMIQUE DE LA COLONNE ID
// ========================================
$idColumnName = null;
$adherentColumns = [];

try {
    $colsStmt = $pdo->query("DESCRIBE adherent");
    $columnsInfo = $colsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columnsInfo as $col) {
        $columnName = $col['Field'];
        $adherentColumns[] = $columnName;
        
        // Détecter la colonne ID
        if (in_array(strtolower($columnName), ['id', 'id_adherent', 'adherent_id', 'idadherent'])) {
            $idColumnName = $columnName;
        }
    }
} catch (PDOException $e) {
    error_log("Erreur détection colonnes: " . $e->getMessage());
}

// Si aucune colonne ID détectée, utiliser 'id' par défaut
if ($idColumnName === null) {
    $idColumnName = 'id';
    error_log("ATTENTION: Aucune colonne ID détectée. Colonnes: " . implode(', ', $adherentColumns));
}

// ========================================
// RÉCUPÉRATION DE L'ID DEPUIS L'URL
// ========================================
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: adherents.php');
    exit;
}

// ========================================
// TRAITEMENT DE LA MODIFICATION
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'modifier') {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $message = "Requête invalide (CSRF). Veuillez réessayer.";
    } else {
        $nom = trim((string)$_POST['nom']);
        $prenom = trim((string)$_POST['prenom']);
        $email = trim((string)$_POST['email']);
        $telephone = trim((string)($_POST['telephone'] ?? ''));
        $adresse = trim((string)($_POST['adresse'] ?? ''));

        try {
            // Utiliser le nom de colonne détecté dynamiquement
            $sql = "UPDATE adherent 
                    SET nom = :nom, prenom = :prenom, email = :email, 
                        telephone = :telephone, adresse = :adresse 
                    WHERE $idColumnName = :id";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nom' => $nom,
                ':prenom' => $prenom,
                ':email' => $email,
                ':telephone' => $telephone !== '' ? $telephone : null,
                ':adresse' => $adresse !== '' ? $adresse : null,
                ':id' => $id
            ]);
            
            $message = "Adhérent modifié avec succès !";
        } catch (PDOException $e) {
            $message = "Erreur lors de la modification: " . $e->getMessage();
            error_log("Erreur UPDATE adherent: " . $e->getMessage());
        }
    }
}

// ========================================
// RÉCUPÉRATION DES DONNÉES DE L'ADHÉRENT
// ========================================
$adherent = null;
try {
    // Utiliser le nom de colonne détecté dynamiquement
    $stmt = $pdo->prepare("SELECT * FROM adherent WHERE $idColumnName = :id");
    $stmt->execute([':id' => $id]);
    $adherent = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$adherent) {
        header('Location: adherents.php');
        exit;
    }
} catch (PDOException $e) {
    die("Erreur SQL: " . htmlspecialchars($e->getMessage()));
}

// Sécuriser toutes les valeurs avec des valeurs par défaut
$adherentId = $adherent[$idColumnName] ?? $id;
$nom = htmlspecialchars($adherent['nom'] ?? '');
$prenom = htmlspecialchars($adherent['prenom'] ?? '');
$email = htmlspecialchars($adherent['email'] ?? '');
$telephone = htmlspecialchars($adherent['telephone'] ?? '');
$adresse = htmlspecialchars($adherent['adresse'] ?? '');
$dateInscription = $adherent['date_inscription'] ?? null;

// ========================================
// RÉCUPÉRATION DES EMPRUNTS DE L'ADHÉRENT
// ========================================
$emprunts = [];
try {
    // Vérifier si la table emprunt existe et utilise la bonne colonne pour l'adhérent
    $empruntColsStmt = $pdo->query("DESCRIBE emprunt");
    $empruntColumns = $empruntColsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Déterminer le nom de la colonne qui référence l'adhérent dans la table emprunt
    $adherentRefColumn = null;
    foreach ($empruntColumns as $col) {
        if (in_array(strtolower($col), ['adherent_id', 'id_adherent', 'adherentid'])) {
            $adherentRefColumn = $col;
            break;
        }
    }
    
    if ($adherentRefColumn) {
        $stmt = $pdo->prepare("
            SELECT e.*, d.titre, d.auteur 
            FROM emprunt e 
            LEFT JOIN document d ON e.document_id = d.id 
            WHERE e.$adherentRefColumn = :adherent_id 
            ORDER BY e.date_emprunt DESC
        ");
        $stmt->execute([':adherent_id' => $adherentId]);
        $emprunts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    // Si la table emprunt n'existe pas ou a des problèmes, on continue sans emprunts
    error_log("Impossible de récupérer les emprunts: " . $e->getMessage());
    $emprunts = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails de l'adhérent</title>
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
            max-width: 1000px;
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
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        .btn-warning {
            background: #f39c12;
            color: white;
        }
        .btn-warning:hover {
            background: #e67e22;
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
        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .info-group {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #ecf0f1;
        }
        .info-group:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            color: #7f8c8d;
            font-size: 0.9em;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .info-value {
            color: #2c3e50;
            font-size: 1.1em;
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
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f8f9fa;
            color: #667eea;
            font-weight: 600;
        }
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        #editMode {
            display: none;
        }
        #editMode.active {
            display: block;
        }
        #viewMode.hidden {
            display: none;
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
            <h1>👤 Détails de l'adhérent</h1>
            <div>
                <button class="btn btn-warning" onclick="toggleEditMode()">✏️ Modifier</button>
                <a href="adherents.php" class="btn btn-secondary">← Retour</a>
            </div>
        </header>

        <?php if (isset($message)): ?>
            <div class="message <?php echo (strpos($message, 'Erreur') !== false) ? 'error' : ''; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Informations de débogage (à retirer en production) -->
        <div class="debug-info">
            <strong>🔧 Debug:</strong> Colonne ID utilisée = <code><?php echo htmlspecialchars($idColumnName); ?></code>
        </div>

        <!-- MODE AFFICHAGE -->
        <div id="viewMode">
            <div class="card">
                <h2 style="margin-bottom: 25px; color: #667eea;">Informations personnelles</h2>
                
                <div class="grid-2">
                    <div class="info-group">
                        <div class="info-label">ID</div>
                        <div class="info-value">#<?php echo (int)$adherentId; ?></div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Nom complet</div>
                        <div class="info-value"><?php echo $nom . ' ' . $prenom; ?></div>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="info-group">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?php echo $email ?: '-'; ?></div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Téléphone</div>
                        <div class="info-value"><?php echo $telephone ?: '-'; ?></div>
                    </div>
                </div>

                <div class="info-group">
                    <div class="info-label">Adresse</div>
                    <div class="info-value"><?php echo $adresse ?: '-'; ?></div>
                </div>

                <?php if ($dateInscription): ?>
                <div class="info-group">
                    <div class="info-label">Date d'inscription</div>
                    <div class="info-value"><?php echo date('d/m/Y', strtotime($dateInscription)); ?></div>
                </div>
                <?php endif; ?>
            </div>

            <!-- HISTORIQUE DES EMPRUNTS -->
            <div class="card">
                <h2 style="margin-bottom: 20px; color: #667eea;">📚 Historique des emprunts</h2>
                
                <?php if (count($emprunts) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Document</th>
                                <th>Auteur</th>
                                <th>Date d'emprunt</th>
                                <th>Date de retour prévue</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($emprunts as $emprunt): ?>
                            <?php
                                $titre = htmlspecialchars($emprunt['titre'] ?? 'Document inconnu');
                                $auteur = htmlspecialchars($emprunt['auteur'] ?? '-');
                                $dateEmprunt = $emprunt['date_emprunt'] ?? null;
                                $dateRetourPrevue = $emprunt['date_retour_prevue'] ?? null;
                                $dateRetourEffective = $emprunt['date_retour_effective'] ?? null;
                                
                                // Déterminer le statut
                                if ($dateRetourEffective) {
                                    $statut = '<span class="badge badge-success">Retourné</span>';
                                } elseif ($dateRetourPrevue && strtotime($dateRetourPrevue) < time()) {
                                    $statut = '<span class="badge badge-danger">En retard</span>';
                                } else {
                                    $statut = '<span class="badge badge-warning">En cours</span>';
                                }
                            ?>
                            <tr>
                                <td><?php echo $titre; ?></td>
                                <td><?php echo $auteur; ?></td>
                                <td><?php echo $dateEmprunt ? date('d/m/Y', strtotime($dateEmprunt)) : '-'; ?></td>
                                <td><?php echo $dateRetourPrevue ? date('d/m/Y', strtotime($dateRetourPrevue)) : '-'; ?></td>
                                <td><?php echo $statut; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; color: #95a5a6; padding: 20px 0;">
                        Aucun emprunt enregistré pour cet adhérent.
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- MODE ÉDITION -->
        <div id="editMode">
            <div class="card">
                <h2 style="margin-bottom: 25px; color: #667eea;">Modifier les informations</h2>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="action" value="modifier">
                    
                    <div class="grid-2">
                        <div class="form-group">
                            <label>Nom *</label>
                            <input type="text" name="nom" value="<?php echo $nom; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Prénom *</label>
                            <input type="text" name="prenom" value="<?php echo $prenom; ?>" required>
                        </div>
                    </div>
                    
                    <div class="grid-2">
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" value="<?php echo $email; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Téléphone</label>
                            <input type="tel" name="telephone" value="<?php echo $telephone; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Adresse</label>
                        <textarea name="adresse" rows="3"><?php echo $adresse; ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
                    <button type="button" class="btn btn-secondary" onclick="toggleEditMode()">Annuler</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleEditMode() {
            const viewMode = document.getElementById('viewMode');
            const editMode = document.getElementById('editMode');
            
            viewMode.classList.toggle('hidden');
            editMode.classList.toggle('active');
        }
    </script>
</body>
</html>