<?php
// ======================================================
// Installation de la base de données
// ======================================================

require_once '../includes/config.php';

// Vérifier si la base de données existe déjà
$result = $mysqli->query("SHOW TABLES LIKE 'utilisateurs'");

if ($result->num_rows > 0) {
    die("La base de données est déjà installée. Pour réinstaller, supprimez d'abord toutes les tables.");
}

// Lire le fichier SQL
$sql = file_get_contents('install.sql');

// Exécuter les requêtes une par une
$queries = explode(';', $sql);

foreach ($queries as $query) {
    $query = trim($query);
    if (!empty($query)) {
        if ($mysqli->query($query) === FALSE) {
            echo "Erreur lors de l'exécution de la requête : " . $mysqli->error . "<br>";
            echo "Requête : " . htmlspecialchars($query) . "<br>";
        }
    }
}

echo "<h1>✅ Installation réussie !</h1>";
echo "<p>La base de données a été créée avec succès.</p>";
echo "<p>Identifiants par défaut :</p>";
echo "<ul>";
echo "<li><strong>Email :</strong> admin@admin.com</li>";
echo "<li><strong>Mot de passe :</strong> Admin123!</li>";
echo "</ul>";
echo "<p><a href='../login.php'>Se connecter</a></p>";
?>