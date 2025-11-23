<?php
/**
 * Fichier de configuration de la connexion à la base de données
 * Ceci est la configuration standard pour XAMPP
 */

// Constantes pour les paramètres de connexion
define('DB_HOST', 'sql307.infinityfree.com');
define('DB_NAME', 'if0_40489434_salle_sport'); // NOM de votre base de données
define('DB_USER', 'if0_40489434');       // Utilisateur par défaut de XAMPP/MySQL
define('DB_PASS', 'iKTuWM5ynDydtdF');           // Mot de passe par défaut de XAMPP/MySQL (souvent vide)

try {
    // Chaîne de connexion DSN (Data Source Name)
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    // Options de PDO pour gérer les erreurs et le format de récupération
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Afficher les erreurs (pour le développement)
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,     // Récupérer les données sous forme de tableau associatif (clé => valeur)
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    // Création de l'objet de connexion PDO
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

    // Si cette ligne est atteinte, la connexion est réussie !

} catch (\PDOException $e) {
    // En cas d'erreur de connexion, on arrête le script et affiche un message
    // En production, il faudrait juste afficher un message générique sans les détails de l'erreur
    echo "Erreur de connexion à la base de données : " . $e->getMessage();
    die(); // Arrête l'exécution du script
}

// La variable $pdo est maintenant disponible pour exécuter des requêtes.
?>