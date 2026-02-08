<?php
require_once __DIR__ . '/lib/auth.php';
require_login();

// ========================================
// DÉTECTION DYNAMIQUE DES COLONNES
// ========================================
$adherentIdColumn = 'id';
$documentIdColumn = 'id';
$empruntIdColumn = 'id';
$empruntColumns = [];

try {
    // Détecter les colonnes de la table adherent
    $stmt = $pdo->query("DESCRIBE adherent");
    $adherentCols = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($adherentCols as $col) {
        if (in_array(strtolower($col), ['id', 'id_adherent', 'adherent_id', 'idadherent'])) {
            $adherentIdColumn = $col;
            break;
        }
    }
    
    // Détecter les colonnes de la table document
    $stmt = $pdo->query("DESCRIBE document");
    $documentCols = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($documentCols as $col) {
        if (in_array(strtolower($col), ['id', 'id_document', 'document_id', 'iddocument'])) {
            $documentIdColumn = $col;
            break;
        }
    }
    
    // Détecter les colonnes de la table emprunt
    $stmt = $pdo->query("DESCRIBE emprunt");
    $empruntColumnsInfo = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($empruntColumnsInfo as $col) {
        $columnName = $col['Field'];
        $empruntColumns[] = $columnName;
        
        // Détecter la colonne ID de l'emprunt
        if (in_array(strtolower($columnName), ['id', 'id_emprunt', 'emprunt_id', 'idemprunt', 'idemprunt'])) {
            $empruntIdColumn = $columnName;
        }
    }
} catch (PDOException $e) {
    error_log("Erreur détection colonnes: " . $e->getMessage());
}

// Détecter les noms des colonnes de référence dans la table emprunt
$empruntAdherentRefColumn = null;
$empruntDocumentRefColumn = null;
$empruntDateRetourColumn = null;
$empruntDateRetourPrevueColumn = null;
$empruntDateEmpruntColumn = null;

foreach ($empruntColumns as $col) {
    $lowerCol = strtolower($col);
    
    // Colonne adhérent (supporte snake_case et camelCase)
    if (in_array($lowerCol, ['adherent_id', 'id_adherent', 'adherentid', 'idadherent'])) {
        $empruntAdherentRefColumn = $col;
    }
    
    // Colonne document (supporte snake_case et camelCase)
    if (in_array($lowerCol, ['document_id', 'id_document', 'documentid', 'iddocument'])) {
        $empruntDocumentRefColumn = $col;
    }
    
    // Colonne date de retour effective (supporte snake_case et camelCase)
    if (in_array($lowerCol, ['date_retour', 'dateretour', 'date_retour_effective', 'dateretoureffective'])) {
        $empruntDateRetourColumn = $col;
    }
    
    // Colonne date de retour prévue (supporte snake_case et camelCase)
    if (in_array($lowerCol, ['date_retour_prevue', 'dateretourprevue', 'date_retour_prevu', 'dateretourprevu', 'date_prevue', 'dateprevue'])) {
        $empruntDateRetourPrevueColumn = $col;
    }
    
    // Colonne date d'emprunt (supporte snake_case et camelCase)
    if (in_array($lowerCol, ['date_emprunt', 'dateemprunt', 'date_debut', 'datedebut', 'date_pret', 'datepret'])) {
        $empruntDateEmpruntColumn = $col;
    }
}

// Vérifier que toutes les colonnes nécessaires ont été trouvées
if (!$empruntAdherentRefColumn || !$empruntDocumentRefColumn || !$empruntDateRetourColumn || !$empruntDateRetourPrevueColumn || !$empruntDateEmpruntColumn) {
    $detectionError = "⚠️ Colonnes manquantes détectées : ";
    if (!$empruntAdherentRefColumn) $detectionError .= "adherent_ref, ";
    if (!$empruntDocumentRefColumn) $detectionError .= "document_ref, ";
    if (!$empruntDateRetourColumn) $detectionError .= "date_retour, ";
    if (!$empruntDateRetourPrevueColumn) $detectionError .= "date_retour_prevue, ";
    if (!$empruntDateEmpruntColumn) $detectionError .= "date_emprunt, ";
    error_log($detectionError);
}

// ========================================
// TRAITEMENT DU NOUVEL EMPRUNT
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'emprunter') {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $error = "Requête invalide (CSRF). Veuillez réessayer.";
    } elseif (!$empruntDocumentRefColumn || !$empruntAdherentRefColumn || !$empruntDateRetourPrevueColumn || !$empruntDateEmpruntColumn) {
        $error = "Configuration de la base de données incorrecte. Veuillez contacter l'administrateur.";
    } else {
        $adherent_id = (int)$_POST['adherent_id'];
        $document_id = (int)$_POST['document_id'];
        $date_retour_prevue = $_POST['date_retour_prevue'];

        try {
            // Vérifier si le document existe et s'il n'est pas déjà emprunté
            // CORRECTION: Utiliser la variable détectée au lieu du nom codé en dur
            $checkEmprunt = $pdo->prepare("SELECT COUNT(*) as nb FROM emprunt WHERE `$empruntDocumentRefColumn` = :doc_id AND `$empruntDateRetourColumn` IS NULL");
            $checkEmprunt->execute([':doc_id' => $document_id]);
            $dejEmprunte = $checkEmprunt->fetch()['nb'] > 0;

            if (!$dejEmprunte) {
                // Créer l'emprunt
                $sql = "INSERT INTO emprunt (`$empruntAdherentRefColumn`, `$empruntDocumentRefColumn`, `$empruntDateEmpruntColumn`, `$empruntDateRetourPrevueColumn`) 
                        VALUES (:adherent_id, :document_id, NOW(), :date_retour_prevue)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':adherent_id' => $adherent_id,
                    ':document_id' => $document_id,
                    ':date_retour_prevue' => $date_retour_prevue
                ]);

                $message = "Emprunt enregistré avec succès !";
            } else {
                $error = "Ce document est déjà emprunté.";
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de l'enregistrement: " . $e->getMessage();
            error_log("Erreur INSERT emprunt: " . $e->getMessage());
        }
    }
}

// ========================================
// TRAITEMENT DU RETOUR
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'retourner') {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $error = "Requête de retour invalide (CSRF).";
    } elseif (!$empruntDateRetourColumn || !$empruntIdColumn) {
        $error = "Configuration de la base de données incorrecte. Veuillez contacter l'administrateur.";
    } else {
        $emprunt_id = (int)($_POST['emprunt_id'] ?? 0);

        if ($emprunt_id > 0) {
            try {
                // Marquer le retour
                $pdo->prepare("UPDATE emprunt SET `$empruntDateRetourColumn` = NOW() WHERE `$empruntIdColumn` = ?")->execute([$emprunt_id]);
                $message = "Retour enregistré avec succès !";
            } catch (PDOException $e) {
                $error = "Erreur lors du retour: " . $e->getMessage();
                error_log("Erreur UPDATE emprunt: " . $e->getMessage());
            }
        }
    }
}

// ========================================
// RÉCUPÉRATION DES EMPRUNTS EN COURS
// ========================================
$emprunts_encours = [];
if ($empruntDocumentRefColumn && $empruntAdherentRefColumn && $empruntDateRetourColumn && $empruntDateRetourPrevueColumn) {
    try {
        $sql = "
            SELECT e.*, 
                   a.nom as adherent_nom, a.prenom as adherent_prenom,
                   d.titre as document_titre, d.auteur as document_auteur,
                   DATEDIFF(e.`$empruntDateRetourPrevueColumn`, NOW()) as jours_restants
            FROM emprunt e
            JOIN adherent a ON e.`$empruntAdherentRefColumn` = a.`$adherentIdColumn`
            JOIN document d ON e.`$empruntDocumentRefColumn` = d.`$documentIdColumn`
            WHERE e.`$empruntDateRetourColumn` IS NULL
            ORDER BY e.`$empruntDateRetourPrevueColumn` ASC
        ";
        $emprunts_encours = $pdo->query($sql)->fetchAll();
    } catch (PDOException $e) {
        error_log("Erreur SELECT emprunts en cours: " . $e->getMessage());
        $emprunts_encours = [];
    }
}

// ========================================
// RÉCUPÉRATION DES EMPRUNTS TERMINÉS
// ========================================
$emprunts_termines = [];
if ($empruntDocumentRefColumn && $empruntAdherentRefColumn && $empruntDateRetourColumn) {
    try {
        $sql = "
            SELECT e.*, 
                   a.nom as adherent_nom, a.prenom as adherent_prenom,
                   d.titre as document_titre, d.auteur as document_auteur
            FROM emprunt e
            JOIN adherent a ON e.`$empruntAdherentRefColumn` = a.`$adherentIdColumn`
            JOIN document d ON e.`$empruntDocumentRefColumn` = d.`$documentIdColumn`
            WHERE e.`$empruntDateRetourColumn` IS NOT NULL
            ORDER BY e.`$empruntDateRetourColumn` DESC
            LIMIT 20
        ";
        $emprunts_termines = $pdo->query($sql)->fetchAll();
    } catch (PDOException $e) {
        error_log("Erreur SELECT emprunts terminés: " . $e->getMessage());
        $emprunts_termines = [];
    }
}

// ========================================
// RÉCUPÉRATION DES ADHÉRENTS ET DOCUMENTS
// ========================================
$adherents = [];
$documents_disponibles = [];

try {
    $adherents = $pdo->query("SELECT `$adherentIdColumn` as id, nom, prenom FROM adherent ORDER BY nom, prenom")->fetchAll(PDO::FETCH_ASSOC);
    error_log("Nombre d'adhérents trouvés: " . count($adherents));
} catch (PDOException $e) {
    error_log("Erreur SELECT adhérents: " . $e->getMessage());
}

if ($empruntDocumentRefColumn && $empruntDateRetourColumn && $empruntIdColumn) {
    try {
        // Récupérer tous les documents qui ne sont pas actuellement empruntés
        $sql = "
            SELECT d.`$documentIdColumn` as id, d.titre, d.auteur
            FROM document d
            LEFT JOIN emprunt e ON d.`$documentIdColumn` = e.`$empruntDocumentRefColumn` AND e.`$empruntDateRetourColumn` IS NULL
            WHERE e.`$empruntIdColumn` IS NULL
            ORDER BY d.titre
        ";
        $documents_disponibles = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        error_log("Nombre de documents disponibles trouvés: " . count($documents_disponibles));
    } catch (PDOException $e) {
        error_log("Erreur SELECT documents: " . $e->getMessage());
        // En cas d'erreur, récupérer simplement tous les documents
        try {
            $documents_disponibles = $pdo->query("SELECT `$documentIdColumn` as id, titre, auteur FROM document ORDER BY titre")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e2) {
            error_log("Erreur SELECT documents (fallback): " . $e2->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Emprunts</title>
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
            max-width: 1400px;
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
        }
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        .btn-success {
            background: #2ecc71;
            color: white;
            font-size: 0.9em;
            padding: 8px 15px;
        }
        .btn-warning {
            background: #f39c12;
            color: white;
            font-size: 0.9em;
            padding: 8px 15px;
        }
        .message {
            background: #2ecc71;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .error {
            background: #e74c3c;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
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
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .table-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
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
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .tab {
            padding: 12px 25px;
            background: #e9ecef;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .tab.active {
            background: #667eea;
            color: white;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .debug-info {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 10px;
            margin-bottom: 20px;
            font-size: 0.9em;
            border-radius: 4px;
        }
        .debug-info.error {
            border-left-color: #e74c3c;
            background: #fee;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>📋 Gestion des Emprunts</h1>
            <div>
                <button class="btn btn-primary" onclick="toggleForm()">+ Nouvel Emprunt</button>
                <a href="index.php" class="btn btn-secondary">← Retour</a>
            </div>
        </header>

        <?php if (isset($message)): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Informations de débogage (à retirer en production) -->
        <div class="debug-info <?php echo (isset($detectionError) ? 'error' : ''); ?>">
            <strong>🔧 Colonnes détectées:</strong><br>
            Adherent ID: <code><?php echo htmlspecialchars($adherentIdColumn); ?></code> |
            Document ID: <code><?php echo htmlspecialchars($documentIdColumn); ?></code> |
            Emprunt ID: <code><?php echo htmlspecialchars($empruntIdColumn); ?></code><br>
            <strong>Références emprunt:</strong><br>
            - adherent_ref = <code><?php echo $empruntAdherentRefColumn ? htmlspecialchars($empruntAdherentRefColumn) : '<span style="color:red;">NON DÉTECTÉ</span>'; ?></code><br>
            - document_ref = <code><?php echo $empruntDocumentRefColumn ? htmlspecialchars($empruntDocumentRefColumn) : '<span style="color:red;">NON DÉTECTÉ</span>'; ?></code><br>
            - date_emprunt = <code><?php echo $empruntDateEmpruntColumn ? htmlspecialchars($empruntDateEmpruntColumn) : '<span style="color:red;">NON DÉTECTÉ</span>'; ?></code><br>
            - date_retour = <code><?php echo $empruntDateRetourColumn ? htmlspecialchars($empruntDateRetourColumn) : '<span style="color:red;">NON DÉTECTÉ</span>'; ?></code><br>
            - date_retour_prevue = <code><?php echo $empruntDateRetourPrevueColumn ? htmlspecialchars($empruntDateRetourPrevueColumn) : '<span style="color:red;">NON DÉTECTÉ</span>'; ?></code><br>
            <strong>📊 Données:</strong> 
            <?php echo count($adherents); ?> adhérents | 
            <?php echo count($documents_disponibles); ?> documents disponibles<br>
            <strong>🗃️ Colonnes de la table emprunt:</strong> 
            <code><?php echo implode(', ', $empruntColumns); ?></code>
            <?php if (isset($detectionError)): ?>
                <br><strong style="color: red;"><?php echo $detectionError; ?></strong>
            <?php endif; ?>
        </div>

        <div class="form-container" id="formContainer">
            <h2 style="margin-bottom: 25px; color: #667eea;">Enregistrer un nouvel emprunt</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="action" value="emprunter">
                <div class="grid-2">
                    <div class="form-group">
                        <label>Adhérent *</label>
                        <select name="adherent_id" required>
                            <option value="">Sélectionner un adhérent...</option>
                            <?php foreach ($adherents as $adherent): ?>
                                <option value="<?php echo (int)$adherent['id']; ?>">
                                    <?php echo htmlspecialchars(($adherent['nom'] ?? '') . ' ' . ($adherent['prenom'] ?? '')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Document *</label>
                        <select name="document_id" required>
                            <option value="">Sélectionner un document...</option>
                            <?php if (count($documents_disponibles) > 0): ?>
                                <?php foreach ($documents_disponibles as $doc): ?>
                                    <option value="<?php echo (int)$doc['id']; ?>">
                                        <?php echo htmlspecialchars(($doc['titre'] ?? 'Sans titre') . ' - ' . ($doc['auteur'] ?? 'Auteur inconnu')); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="" disabled>Aucun document disponible</option>
                            <?php endif; ?>
                        </select>
                        <?php if (count($documents_disponibles) == 0): ?>
                            <small style="color: #e74c3c; display: block; margin-top: 5px;">
                                ⚠️ Aucun document n'est actuellement disponible pour l'emprunt.
                            </small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label>Date de retour prévue *</label>
                    <input type="date" name="date_retour_prevue" 
                           value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Enregistrer l'emprunt</button>
                <button type="button" class="btn btn-secondary" onclick="toggleForm()">Annuler</button>
            </form>
        </div>

        <div class="table-container">
            <div class="tabs">
                <div class="tab active" onclick="switchTab('encours', this)">
                    Emprunts en cours (<?php echo count($emprunts_encours); ?>)
                </div>
                <div class="tab" onclick="switchTab('termines', this)">
                    Historique des retours
                </div>
            </div>

            <div id="encours" class="tab-content active">
                <?php if (count($emprunts_encours) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Adhérent</th>
                            <th>Document</th>
                            <th>Date d'emprunt</th>
                            <th>Retour prévu</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($emprunts_encours as $emprunt): ?>
                        <?php
                            $empruntId = $emprunt[$empruntIdColumn] ?? null;
                            if ($empruntId === null) continue;
                            
                            $adherentNom = htmlspecialchars(($emprunt['adherent_nom'] ?? '') . ' ' . ($emprunt['adherent_prenom'] ?? ''));
                            $docTitre = htmlspecialchars($emprunt['document_titre'] ?? 'Document inconnu');
                            $docAuteur = htmlspecialchars($emprunt['document_auteur'] ?? 'Auteur inconnu');
                            $dateEmprunt = $emprunt['date_emprunt'] ?? null;
                            $dateRetourPrevue = $emprunt[$empruntDateRetourPrevueColumn] ?? null;
                            $joursRestants = $emprunt['jours_restants'] ?? 0;
                        ?>
                        <tr>
                            <td><?php echo $adherentNom; ?></td>
                            <td>
                                <strong><?php echo $docTitre; ?></strong><br>
                                <small><?php echo $docAuteur; ?></small>
                            </td>
                            <td><?php echo $dateEmprunt ? date('d/m/Y', strtotime($dateEmprunt)) : '-'; ?></td>
                            <td><?php echo $dateRetourPrevue ? date('d/m/Y', strtotime($dateRetourPrevue)) : '-'; ?></td>
                            <td>
                                <?php if ($joursRestants < 0): ?>
                                    <span class="badge badge-danger">En retard (<?php echo abs($joursRestants); ?> jours)</span>
                                <?php elseif ($joursRestants <= 3): ?>
                                    <span class="badge badge-warning">Retour proche (<?php echo $joursRestants; ?> jours)</span>
                                <?php else: ?>
                                    <span class="badge badge-success">En cours (<?php echo $joursRestants; ?> jours)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Confirmer le retour de ce document ?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action" value="retourner">
                                    <input type="hidden" name="emprunt_id" value="<?php echo (int)$empruntId; ?>">
                                    <button type="submit" class="btn btn-success">Retour</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 40px;">Aucun emprunt en cours.</p>
                <?php endif; ?>
            </div>

            <div id="termines" class="tab-content">
                <?php if (count($emprunts_termines) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Adhérent</th>
                            <th>Document</th>
                            <th>Date d'emprunt</th>
                            <th>Date de retour</th>
                            <th>Durée</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($emprunts_termines as $emprunt): ?>
                        <?php
                            $adherentNom = htmlspecialchars(($emprunt['adherent_nom'] ?? '') . ' ' . ($emprunt['adherent_prenom'] ?? ''));
                            $docTitre = htmlspecialchars($emprunt['document_titre'] ?? 'Document inconnu');
                            $docAuteur = htmlspecialchars($emprunt['document_auteur'] ?? 'Auteur inconnu');
                            $dateEmprunt = $emprunt['date_emprunt'] ?? null;
                            $dateRetour = $emprunt[$empruntDateRetourColumn] ?? null;
                            
                            $duree = 0;
                            if ($dateEmprunt && $dateRetour) {
                                $duree = (strtotime($dateRetour) - strtotime($dateEmprunt)) / (60 * 60 * 24);
                            }
                        ?>
                        <tr>
                            <td><?php echo $adherentNom; ?></td>
                            <td>
                                <strong><?php echo $docTitre; ?></strong><br>
                                <small><?php echo $docAuteur; ?></small>
                            </td>
                            <td><?php echo $dateEmprunt ? date('d/m/Y', strtotime($dateEmprunt)) : '-'; ?></td>
                            <td><?php echo $dateRetour ? date('d/m/Y', strtotime($dateRetour)) : '-'; ?></td>
                            <td><?php echo round($duree) . ' jours'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 40px;">Aucun historique d'emprunt.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleForm() {
            const form = document.getElementById('formContainer');
            form.classList.toggle('active');
        }

        function switchTab(tabName, tabElement) {
            // Masquer tous les contenus
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Désactiver tous les onglets
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Activer l'onglet sélectionné
            document.getElementById(tabName).classList.add('active');
            if (tabElement) {
                tabElement.classList.add('active');
            }
        }
    </script>
</body>
</html>