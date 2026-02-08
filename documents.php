<?php
require_once __DIR__ . '/lib/auth.php';
require_login();

// Traitement de l'ajout d'un document
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter') {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $message = "Requête invalide (CSRF). Veuillez réessayer.";
        $message_type = "error";
    } else {
        try {
            $titre = trim((string)$_POST['titre']);
            $auteur = trim((string)$_POST['auteur']);
            $type = trim((string)$_POST['type']);
            $isbn = trim((string)($_POST['isbn'] ?? ''));
            $annee = isset($_POST['annee']) && $_POST['annee'] !== '' ? (int)$_POST['annee'] : null;

            // CORRECTION: Insertion simplifiée sans les colonnes problématiques
            $sql = "INSERT INTO document (titre, auteur, type) VALUES (:titre, :auteur, :type)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':titre' => $titre,
                ':auteur' => $auteur,
                ':type' => $type
            ]);

            $message = "Document ajouté avec succès !";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Erreur lors de l'ajout du document. Veuillez réessayer.";
            $message_type = "error";
            // En développement, décommenter pour voir l'erreur :
            // $message .= " (" . $e->getMessage() . ")";
        }
    }
}

// Traitement de la modification d'un document
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'modifier') {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $message = "Requête invalide (CSRF). Veuillez réessayer.";
        $message_type = "error";
    } else {
        try {
            $idDocument = (int)$_POST['idDocument'];
            $titre = trim((string)$_POST['titre']);
            $auteur = trim((string)$_POST['auteur']);
            $type = trim((string)$_POST['type']);

            $sql = "UPDATE document SET titre = :titre, auteur = :auteur, type = :type WHERE idDocument = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':titre' => $titre,
                ':auteur' => $auteur,
                ':type' => $type,
                ':id' => $idDocument
            ]);

            $message = "Document modifié avec succès !";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Erreur lors de la modification du document.";
            $message_type = "error";
        }
    }
}

// Traitement de la suppression
if (isset($_GET['delete'])) {
    try {
        $idDocument = (int)$_GET['delete'];
        $sql = "DELETE FROM document WHERE idDocument = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $idDocument]);
        
        $message = "Document supprimé avec succès !";
        $message_type = "success";
    } catch (PDOException $e) {
        $message = "Erreur lors de la suppression du document.";
        $message_type = "error";
    }
}

// Récupération d'un document pour modification
$document_edit = null;
if (isset($_GET['edit'])) {
    try {
        $idDocument = (int)$_GET['edit'];
        $sql = "SELECT * FROM document WHERE idDocument = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $idDocument]);
        $document_edit = $stmt->fetch();
    } catch (PDOException $e) {
        $message = "Erreur lors de la récupération du document.";
        $message_type = "error";
    }
}

// Recherche
$search = isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '';
$where = '';
$params = [];

if ($search) {
    $where = "WHERE titre LIKE :search OR auteur LIKE :search OR isbn LIKE :search";
    $params[':search'] = "%$search%";
}

try {
    $sql = "SELECT * FROM document $where ORDER BY titre";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $documents = $stmt->fetchAll();
} catch (PDOException $e) {
    $documents = [];
    $message = "Erreur lors de la récupération des documents.";
    $message_type = "error";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Documents - Médiathèque</title>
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
            flex-wrap: wrap;
            gap: 15px;
        }
        
        h1 {
            color: #667eea;
            font-size: 2em;
        }
        
        .header-actions {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .search-box {
            display: flex;
            gap: 10px;
        }
        
        .search-box input {
            padding: 10px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            width: 300px;
            font-size: 1em;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #667eea;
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
            white-space: nowrap;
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
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .btn-success {
            background: #2ecc71;
            color: white;
            font-size: 0.9em;
            padding: 8px 15px;
        }
        
        .btn-success:hover {
            background: #27ae60;
        }
        
        .btn-warning {
            background: #f39c12;
            color: white;
            padding: 8px 15px;
            font-size: 0.9em;
        }
        
        .btn-warning:hover {
            background: #e67e22;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
            padding: 8px 15px;
            font-size: 0.9em;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: none;
            animation: slideDown 0.3s ease;
        }
        
        .form-container.active {
            display: block;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
        
        label .required {
            color: #e74c3c;
        }
        
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }
        
        .documents-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .document-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
            position: relative;
        }
        
        .document-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        
        .document-title {
            color: #667eea;
            font-size: 1.3em;
            font-weight: bold;
            margin-bottom: 10px;
            line-height: 1.3;
        }
        
        .document-info {
            color: #666;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95em;
        }
        
        .document-info strong {
            color: #333;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .badge-available {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-unavailable {
            background: #f8d7da;
            color: #721c24;
        }
        
        .badge-type {
            background: #e7f3ff;
            color: #004085;
            margin-right: 5px;
        }
        
        .content-box {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .content-header {
            margin-bottom: 25px;
            color: #667eea;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .empty-state {
            text-align: center;
            color: #666;
            padding: 60px 20px;
        }
        
        .empty-state-icon {
            font-size: 4em;
            margin-bottom: 20px;
        }
        
        .card-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }
        
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .header-actions {
                flex-direction: column;
                width: 100%;
            }
            
            .search-box {
                flex-direction: column;
            }
            
            .search-box input {
                width: 100%;
            }
            
            .grid-2 {
                grid-template-columns: 1fr;
            }
            
            .documents-grid {
                grid-template-columns: 1fr;
            }
            
            h1 {
                font-size: 1.5em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>📖 Gestion des Documents</h1>
            <div class="header-actions">
                <form method="GET" class="search-box">
                    <input type="text" 
                           name="search" 
                           placeholder="Rechercher un document..." 
                           value="<?php echo $search; ?>">
                    <button type="submit" class="btn btn-primary">🔍 Rechercher</button>
                </form>
                <button class="btn btn-success" onclick="toggleForm()">+ Nouveau Document</button>
                <a href="index.php" class="btn btn-secondary">← Retour</a>
            </div>
        </header>

        <?php if (isset($message)): ?>
            <div class="message <?php echo $message_type ?? 'success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-container <?php echo $document_edit ? 'active' : ''; ?>" id="formContainer">
            <h2 style="margin-bottom: 25px; color: #667eea;">
                <?php echo $document_edit ? '✏️ Modifier le document' : '📝 Ajouter un nouveau document'; ?>
            </h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="action" value="<?php echo $document_edit ? 'modifier' : 'ajouter'; ?>">
                <?php if ($document_edit): ?>
                    <input type="hidden" name="idDocument" value="<?php echo $document_edit['idDocument']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label>Titre <span class="required">*</span></label>
                    <input type="text" name="titre" required 
                           value="<?php echo $document_edit ? htmlspecialchars($document_edit['titre']) : ''; ?>"
                           placeholder="Entrez le titre du document">
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label>Auteur <span class="required">*</span></label>
                        <input type="text" name="auteur" required 
                               value="<?php echo $document_edit ? htmlspecialchars($document_edit['auteur']) : ''; ?>"
                               placeholder="Nom de l'auteur">
                    </div>
                    <div class="form-group">
                        <label>Type <span class="required">*</span></label>
                        <select name="type" required>
                            <option value="">Sélectionner le type...</option>
                            <?php
                            $types = ['Livre', 'Magazine', 'DVD', 'CD', 'Revue', 'BD', 'Autre'];
                            foreach ($types as $t) {
                                $selected = ($document_edit && $document_edit['type'] === $t) ? 'selected' : '';
                                echo "<option value='$t' $selected>$t</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label>ISBN</label>
                        <input type="text" name="isbn" 
                               value="<?php echo $document_edit ? htmlspecialchars($document_edit['isbn'] ?? '') : ''; ?>"
                               placeholder="Ex: 978-3-16-148410-0">
                    </div>
                    <div class="form-group">
                        <label>Année de publication</label>
                        <input type="number" name="annee" min="1800" max="<?php echo date('Y'); ?>" 
                               value="<?php echo $document_edit ? htmlspecialchars($document_edit['annee'] ?? '') : ''; ?>"
                               placeholder="Ex: 2024">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $document_edit ? '💾 Enregistrer' : '➕ Ajouter'; ?>
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="toggleForm()">✖ Annuler</button>
                </div>
            </form>
        </div>

        <div class="content-box">
            <h2 class="content-header">
                📚 Catalogue des documents (<?php echo count($documents); ?>)
                <?php if ($search): ?>
                    <span style="font-size: 0.8em; color: #666;">
                        - Résultats pour "<?php echo $search; ?>"
                    </span>
                <?php endif; ?>
            </h2>
            
            <?php if (count($documents) > 0): ?>
                <div class="documents-grid">
                    <?php foreach ($documents as $doc): ?>
                    <?php
                        // Sécuriser toutes les valeurs avec des valeurs par défaut
                        $titreDoc   = htmlspecialchars($doc['titre']   ?? 'Titre inconnu');
                        $auteurDoc  = htmlspecialchars($doc['auteur']  ?? 'Auteur inconnu');
                        $typeDoc    = htmlspecialchars($doc['type']    ?? 'Type non spécifié');
                        
                        // Vérifier les deux noms de colonnes possibles pour l'année
                        $anneePub = null;
                        if (isset($doc['annee'])) {
                            $anneePub = $doc['annee'];
                        } elseif (isset($doc['annee_publication'])) {
                            $anneePub = $doc['annee_publication'];
                        }
                        
                        $isbnDoc = $doc['isbn'] ?? '';
                        $disponible = (int)($doc['disponible'] ?? 1);
                    ?>
                    <div class="document-card">
                        <div class="document-title"><?php echo $titreDoc; ?></div>
                        
                        <div class="document-info">
                            <strong>✍️ Auteur:</strong> <?php echo $auteurDoc; ?>
                        </div>
                        
                        <div class="document-info">
                            <span class="badge badge-type"><?php echo $typeDoc; ?></span>
                            <?php if ($anneePub): ?>
                                <span style="color: #999;">📅 (<?php echo htmlspecialchars((string)$anneePub); ?>)</span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($isbnDoc): ?>
                        <div class="document-info">
                            <strong>📖 ISBN:</strong> <?php echo htmlspecialchars($isbnDoc); ?>
                        </div>
                        <?php endif; ?>
                        
                        <div>
                            <?php if ($disponible): ?>
                                <span class="badge badge-available">✓ Disponible</span>
                            <?php else: ?>
                                <span class="badge badge-unavailable">✗ Emprunté</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-actions">
                            <a href="?edit=<?php echo $doc['idDocument']; ?>" class="btn btn-warning">✏️ Modifier</a>
                            <a href="?delete=<?php echo $doc['idDocument']; ?>" 
                               class="btn btn-danger" 
                               onclick="return confirm('Voulez-vous vraiment supprimer ce document ?')">
                                🗑️ Supprimer
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <h2 style="color: #667eea; margin-bottom: 10px;">Aucun document trouvé</h2>
                    <p>
                        <?php if ($search): ?>
                            Aucun résultat pour votre recherche. Essayez avec d'autres mots-clés.
                        <?php else: ?>
                            Commencez par ajouter votre premier document à la médiathèque.
                        <?php endif; ?>
                    </p>
                    <?php if ($search): ?>
                        <a href="documents.php" class="btn btn-primary" style="margin-top: 20px;">Voir tous les documents</a>
                    <?php else: ?>
                        <button class="btn btn-success" onclick="toggleForm()" style="margin-top: 20px;">+ Ajouter un document</button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleForm() {
            const form = document.getElementById('formContainer');
            form.classList.toggle('active');
            
            // Scroll vers le formulaire quand il s'ouvre
            if (form.classList.contains('active')) {
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                // Focus sur le premier champ
                setTimeout(() => {
                    form.querySelector('input[name="titre"]').focus();
                }, 300);
            }
        }
        
        // Fermer le message après 5 secondes
        const messageElement = document.querySelector('.message');
        if (messageElement) {
            setTimeout(() => {
                messageElement.style.opacity = '0';
                messageElement.style.transition = 'opacity 0.5s';
                setTimeout(() => {
                    messageElement.remove();
                }, 500);
            }, 5000);
        }
        
        // Ouvrir le formulaire automatiquement en mode édition
        <?php if ($document_edit): ?>
        window.addEventListener('DOMContentLoaded', function() {
            document.getElementById('formContainer').scrollIntoView({ behavior: 'smooth' });
        });
        <?php endif; ?>
    </script>
</body>
</html>