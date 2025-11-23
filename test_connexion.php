<?php
// Inclure le fichier de connexion
require_once 'config_bdd.php';

// Si le script n'a pas été arrêté par le 'catch' dans config_bdd.php
// c'est que la connexion a réussi.
echo "<h1>✅ Connexion réussie à la base de données !</h1>";

// Exemple de requête simple pour tester la lecture des données (R de CRUD)
try {
    // Préparer une requête pour lister tous les membres
    $stmt = $pdo->query("SELECT nom, prenom, email FROM Membre");

    // Exécuter la requête et récupérer tous les résultats
    $membres = $stmt->fetchAll();

    echo "<h2>Liste des Membres (Test de lecture des données) :</h2>";
    if (count($membres) > 0) {
        echo "<ul>";
        foreach ($membres as $membre) {
            echo "<li>" . htmlspecialchars($membre['prenom']) . " " . htmlspecialchars($membre['nom']) . " (" . htmlspecialchars($membre['email']) . ")</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>Aucun membre trouvé. Vérifiez les commandes INSERT INTO.</p>";
    }

} catch (PDOException $e) {
    echo "Erreur lors de la lecture des données : " . $e->getMessage();
}
?>