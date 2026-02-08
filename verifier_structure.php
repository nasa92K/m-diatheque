<?php
require_once 'config.php';

echo "<h1>Structure de la base de données 'médiatheque'</h1>";
echo "<style>
    body { font-family: Arial; padding: 20px; background: #f5f5f5; }
    h2 { color: #667eea; margin-top: 30px; }
    table { border-collapse: collapse; width: 100%; background: white; margin: 20px 0; }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    th { background: #667eea; color: white; }
    .table-name { background: #e7f3ff; padding: 10px; font-weight: bold; margin-top: 20px; }
</style>";

// Liste des tables
$tables = ['adherent', 'administrateur', 'bibliothecaire', 'document', 'emprunt', 'utilisateur'];

foreach ($tables as $table) {
    try {
        echo "<div class='table-name'>📋 Table: $table</div>";
        echo "<table>";
        echo "<tr><th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th><th>Défaut</th><th>Extra</th></tr>";
        
        $columns = $pdo->query("DESCRIBE $table")->fetchAll();
        
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td><strong>" . $col['Field'] . "</strong></td>";
            echo "<td>" . $col['Type'] . "</td>";
            echo "<td>" . $col['Null'] . "</td>";
            echo "<td>" . $col['Key'] . "</td>";
            echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
            echo "<td>" . $col['Extra'] . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
        
        // Compter les enregistrements
        $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        echo "<p>✅ Nombre d'enregistrements: <strong>$count</strong></p>";
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Erreur pour la table '$table': " . $e->getMessage() . "</p>";
    }
}

echo "<hr><p style='text-align: center; margin-top: 30px;'>
    <a href='index.php' style='padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>
        ← Retour à l'accueil
    </a>
</p>";
?>