<?php
require_once 'config_bdd.php';
session_start();

$erreur = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Récupérer les données
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 2. Vérifier que les champs sont remplis
    if (!$nom || !$prenom || !$email || !$password || !$confirm_password) {
        $erreur = "Tous les champs sont obligatoires.";
    } elseif ($password !== $confirm_password) {
        $erreur = "Les mots de passe ne correspondent pas.";
    } else {
        try {
            // 3. Vérifier que l'email n'existe pas déjà
            $stmt = $pdo->prepare("SELECT id_membre FROM Membre WHERE email = :email");
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch()) {
                $erreur = "Cet email est déjà utilisé.";
            } else {
                // 4. Hacher le mot de passe
                $hash = password_hash($password, PASSWORD_DEFAULT);

                // 5. Insérer le nouvel utilisateur
                $stmt = $pdo->prepare("INSERT INTO Membre (nom, prenom, email, mot_de_passe, date_inscription)
                                       VALUES (:nom, :prenom, :email, :mot_de_passe, :date_inscription)");
                $stmt->execute([
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => $email,
                    'mot_de_passe' => $hash,
                    'date_inscription' => date('Y-m-d')
                ]);

                $success = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
            }
        } catch (PDOException $e) {
            // ✅ CORRECTION 2 : Message générique + log serveur
            error_log("Erreur inscription : " . $e->getMessage());
            $erreur = "Une erreur s'est produite lors de l'inscription. Veuillez réessayer.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone - Inscription</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --orange: #F97316;
            --vert: #22C55E;
            --gris-fonce: #1F2937;
            --gris-clair: #F9FAFB;
        }
        * {margin:0;padding:0;box-sizing:border-box;}
        body {font-family:'Segoe UI',sans-serif; background:var(--gris-clair); color:var(--gris-fonce); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:40px 20px;}
        .signup-card {background:white; border-radius:20px; box-shadow:0 10px 40px rgba(0,0,0,0.1); padding:50px 40px; max-width:500px; width:100%;}
        .logo {text-align:center; margin-bottom:25px;}
        .logo-text {font-size:42px; font-weight:800; letter-spacing:-2px;}
        .logo-fit {color:var(--orange);}
        .logo-zone {color:var(--vert);}
        .page-title {color:var(--orange); font-size:26px; font-weight:700; text-align:center; margin-bottom:35px;}
        .form-label {color:var(--gris-fonce); font-weight:600; margin-bottom:8px; font-size:14px;}
        .form-control {border:2px solid #E5E7EB; border-radius:10px; padding:12px 16px; font-size:15px; transition:all 0.3s ease;}
        .form-control:focus {border-color:var(--orange); box-shadow:0 0 0 4px rgba(249,115,22,0.1); outline:none;}
        .form-group {margin-bottom:20px;}
        .btn-inscription {background:var(--orange); color:white; border:none; border-radius:10px; padding:14px; font-size:16px; font-weight:700; width:100%; cursor:pointer; transition:all 0.3s ease; text-transform:uppercase; letter-spacing:1px; margin-top:15px;}
        .btn-inscription:hover {background:var(--vert);}
        .login-link {text-align:center; margin-top:25px; font-size:14px;}
        .login-link a {color:var(--vert); text-decoration:none; font-weight:700;}
        .login-link a:hover {color:var(--orange);}
    </style>
</head>
<body>
    <div class="signup-card">
        <div class="logo">
            <div class="logo-text">
                <span class="logo-fit">Fit</span><span class="logo-zone">Zone</span>
            </div>
        </div>

        <h1 class="page-title">Créer un compte FitZone</h1>

        <?php if (!empty($erreur)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form action="inscription.php" method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label" for="nom">Nom</label>
                        <input type="text" class="form-control" id="nom" name="nom" placeholder="Dupont" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label" for="prenom">Prénom</label>
                        <input type="text" class="form-control" id="prenom" name="prenom" placeholder="Jean" required>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" placeholder="votre@email.com" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Mot de passe</label>
                <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
                <div class="password-strength">Minimum 8 caractères</div>
            </div>

            <div class="form-group">
                <label class="form-label" for="confirm-password">Confirmer le mot de passe</label>
                <input type="password" class="form-control" id="confirm-password" name="confirm_password" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn-inscription">S'inscrire</button>

            <div class="login-link">
                Déjà un compte ? <a href="login.php">Connectez-vous</a>
            </div>
        </form>
    </div>
</body>
</html>