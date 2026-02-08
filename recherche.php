<?php
require_once 'config.php';

$results = [];
$search_performed = false;
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['q'])) {
    $search_performed = true;
    $query = htmlspecialchars($_GET['q']);
    $type = isset($_GET['type']) ? $_GET['type'] : 'tous';
    
    // Préparation du terme de recherche
    $searchTerm = "%$query%";
    
    try {
        // Recherche dans les documents
        if ($type === 'tous' || $type === 'documents') {
            $sql = "SELECT 'document' as type, 
                           d.idDocument as id, 
                           d.titre as nom, 
                           d.auteur as info, 
                           CONCAT(d.type, ' - ISBN: ', COALESCE(d.isbn, 'N/A')) as details,
                           CASE WHEN e.idEmprunt IS NULL THEN 1 ELSE 0 END as disponible
                    FROM document d
                    LEFT JOIN emprunt e ON d.idDocument = e.idDocument AND e.dateRetourEffective IS NULL
                    WHERE d.titre LIKE ? OR d.auteur LIKE ? OR d.isbn LIKE ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
            $docs = $stmt->fetchAll();
            if ($docs) {
                $results = array_merge($results, $docs);
            }
        }
        
        // Recherche dans les adhérents - CORRECTION ICI
        if ($type === 'tous' || $type === 'adherents') {
            $sql = "SELECT 'adherent' as type, 
                           idAdherent as id, 
                           CONCAT(nom, ' ', prenom) as nom,
                           email as info,
                           CONCAT('Tél: ', COALESCE(telephone, 'N/A'), ' - Inscrit le ', DATE_FORMAT(dateInscription, '%d/%m/%Y')) as details,
                           1 as disponible
                    FROM adherent 
                    WHERE nom LIKE ? OR prenom LIKE ? OR email LIKE ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
            $adhs = $stmt->fetchAll();
            if ($adhs) {
                $results = array_merge($results, $adhs);
            }
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la recherche : " . $e->getMessage();
        // En développement, afficher l'erreur complète pour debug
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recherche - Médiathèque</title>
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
        
        .btn-secondary {
            padding: 12px 25px;
            background: #95a5a6;
            color: white;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }
        
        .search-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .search-box {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .search-box input {
            flex: 1;
            padding: 15px 20px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 1.1em;
            transition: border-color 0.3s;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .search-box button {
            padding: 15px 40px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1em;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .search-box button:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .filter-options {
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        
        .filter-option {
            position: relative;
        }
        
        .filter-option input[type="radio"] {
            display: none;
        }
        
        .filter-option label {
            cursor: pointer;
            padding: 10px 20px;
            border: 2px solid #ddd;
            border-radius: 20px;
            display: block;
            transition: all 0.3s;
        }
        
        .filter-option input[type="radio"]:checked + label {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .filter-option label:hover {
            border-color: #667eea;
        }
        
        .results-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .results-header {
            color: #667eea;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .result-item {
            padding: 25px;
            border-bottom: 1px solid #eee;
            transition: background 0.3s;
        }
        
        .result-item:hover {
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .result-item:last-child {
            border-bottom: none;
        }
        
        .result-type {
            display: inline-block;
            padding: 5px 15px;
            background: #e7f3ff;
            color: #004085;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .result-type.type-adherent {
            background: #fff3cd;
            color: #856404;
        }
        
        .result-name {
            font-size: 1.4em;
            color: #667eea;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .result-info {
            color: #666;
            margin-bottom: 5px;
            font-size: 1em;
        }
        
        .result-details {
            color: #999;
            font-size: 0.9em;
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
        
        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .no-results-icon {
            font-size: 4em;
            margin-bottom: 20px;
        }
        
        .no-results h2 {
            color: #667eea;
            margin-bottom: 15px;
        }
        
        .search-tips {
            background: #fff3cd;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        
        .search-tips h3 {
            color: #856404;
            margin-bottom: 10px;
        }
        
        .search-tips ul {
            list-style-position: inside;
            color: #856404;
            line-height: 1.8;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #f5c6cb;
        }
        
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .search-box {
                flex-direction: column;
            }
            
            .filter-options {
                flex-direction: column;
            }
            
            .search-container {
                padding: 20px;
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
            <h1>🔍 Recherche</h1>
            <a href="index.php" class="btn-secondary">← Retour</a>
        </header>

        <div class="search-container">
            <form method="GET" class="search-box">
                <input type="text" 
                       name="q" 
                       placeholder="Rechercher un document, un adhérent..." 
                       value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>" 
                       required
                       autofocus>
                <button type="submit">Rechercher</button>
                
                <!-- Champ caché pour conserver le filtre -->
                <input type="hidden" name="type" id="hidden-type" value="<?php echo isset($_GET['type']) ? htmlspecialchars($_GET['type']) : 'tous'; ?>">
            </form>
            
            <div class="filter-options">
                <div class="filter-option">
                    <input type="radio" 
                           id="tous" 
                           name="type" 
                           value="tous" 
                           <?php echo (!isset($_GET['type']) || $_GET['type'] === 'tous') ? 'checked' : ''; ?>>
                    <label for="tous">📚 Tous</label>
                </div>
                <div class="filter-option">
                    <input type="radio" 
                           id="documents" 
                           name="type" 
                           value="documents"
                           <?php echo (isset($_GET['type']) && $_GET['type'] === 'documents') ? 'checked' : ''; ?>>
                    <label for="documents">📖 Documents</label>
                </div>
                <div class="filter-option">
                    <input type="radio" 
                           id="adherents" 
                           name="type" 
                           value="adherents"
                           <?php echo (isset($_GET['type']) && $_GET['type'] === 'adherents') ? 'checked' : ''; ?>>
                    <label for="adherents">👤 Adhérents</label>
                </div>
            </div>
        </div>

        <?php if ($error_message): ?>
            <div class="error-message">
                ⚠️ <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($search_performed): ?>
        <div class="results-container">
            <h2 class="results-header">
                Résultats de recherche (<?php echo count($results); ?>)
                <?php if (isset($_GET['q'])): ?>
                    pour "<?php echo htmlspecialchars($_GET['q']); ?>"
                <?php endif; ?>
            </h2>

            <?php if (count($results) > 0): ?>
                <?php foreach ($results as $result): ?>
                <div class="result-item">
                    <span class="result-type <?php echo $result['type'] === 'adherent' ? 'type-adherent' : ''; ?>">
                        <?php echo $result['type'] === 'document' ? '📖 Document' : '👤 Adhérent'; ?>
                    </span>
                    <div class="result-name"><?php echo htmlspecialchars($result['nom']); ?></div>
                    <div class="result-info"><?php echo htmlspecialchars($result['info']); ?></div>
                    <div class="result-details"><?php echo htmlspecialchars($result['details']); ?></div>
                    
                    <?php if ($result['type'] === 'document'): ?>
                        <?php if ($result['disponible']): ?>
                            <span class="badge badge-available">✓ Disponible</span>
                        <?php else: ?>
                            <span class="badge badge-unavailable">✗ Emprunté</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-results">
                    <div class="no-results-icon">🔍</div>
                    <h2>Aucun résultat trouvé</h2>
                    <p>Essayez avec d'autres mots-clés ou vérifiez l'orthographe.</p>
                </div>
                
                <div class="search-tips">
                    <h3>💡 Conseils de recherche :</h3>
                    <ul>
                        <li>Utilisez des mots-clés simples et courts</li>
                        <li>Vérifiez l'orthographe de votre recherche</li>
                        <li>Essayez des termes alternatifs ou synonymes</li>
                        <li>Utilisez les filtres pour affiner votre recherche</li>
                        <li>Pour les documents : recherchez par titre, auteur ou ISBN</li>
                        <li>Pour les adhérents : recherchez par nom, prénom ou email</li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="results-container">
            <div class="no-results">
                <div class="no-results-icon">🔎</div>
                <h2>Commencez votre recherche</h2>
                <p>Entrez un mot-clé pour rechercher des documents ou des adhérents dans la base de données.</p>
                
                <div class="search-tips" style="margin-top: 30px;">
                    <h3>📌 Comment rechercher :</h3>
                    <ul>
                        <li><strong>Documents :</strong> Titre, auteur, ISBN</li>
                        <li><strong>Adhérents :</strong> Nom, prénom, email</li>
                        <li>Utilisez les filtres pour cibler votre recherche</li>
                    </ul>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Gestion du changement de filtre
        document.querySelectorAll('input[name="type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                // Met à jour le champ caché
                document.getElementById('hidden-type').value = this.value;
                
                // Soumet le formulaire si une recherche a déjà été effectuée
                const searchInput = document.querySelector('input[name="q"]');
                if (searchInput.value.trim() !== '') {
                    this.closest('form').submit();
                }
            });
        });
        
        // Animation au survol des résultats
        document.querySelectorAll('.result-item').forEach(item => {
            item.addEventListener('mouseenter', function() {
                this.style.transform = 'translateX(5px)';
            });
            
            item.addEventListener('mouseleave', function() {
                this.style.transform = 'translateX(0)';
            });
        });
    </script>
</body>
</html>