<?php
require 'config_bdd.php';

try {
    $stmt = $pdo->query("SELECT 1");
    echo "Connexion BDD OK ✅";
} catch (Exception $e) {
    echo "Erreur BDD : " . $e->getMessage();
}
?>
