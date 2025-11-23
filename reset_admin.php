<?php
require_once 'config_bdd.php';

$nouveau_mdp = 'password123'; // Le mot de passe que tu veux
$hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE Admin SET mot_de_passe = :hash WHERE email = 'admin@fitzone.com'");
$stmt->execute(['hash' => $hash]);

echo "Mot de passe de l'admin mis à jour avec succès !";
?>
