<?php
require_once 'config_bdd.php';
session_start();

$erreur = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        // Vérification Admin
        $stmt = $pdo->prepare("SELECT id_admin AS id, email, mot_de_passe, nom FROM admin WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($utilisateur && password_verify($password, $utilisateur['mot_de_passe'])) {
            $_SESSION['user_id'] = $utilisateur['id'];
            $_SESSION['user_role'] = 'admin';
            $_SESSION['user_nom'] = $utilisateur['nom'];
            $_SESSION['user_email'] = $utilisateur['email'];
            header('Location: dashboard_admin.php');
            exit();
        }

        // Vérification Membre
        $stmt = $pdo->prepare("SELECT id_membre AS id, email, mot_de_passe, CONCAT(prenom,' ',nom) AS nom FROM membre WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($utilisateur && password_verify($password, $utilisateur['mot_de_passe'])) {
            $_SESSION['user_id'] = $utilisateur['id'];
            $_SESSION['user_role'] = 'membre';
            $_SESSION['user_nom'] = $utilisateur['nom'];
            $_SESSION['user_email'] = $utilisateur['email'];
            header('Location: dashboard_membre.php');
            exit();
        }

        // Vérification Entraineur
        $stmt = $pdo->prepare("SELECT id_entraineur AS id, email, mot_de_passe, CONCAT(prenom,' ',nom) AS nom FROM entraineur WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($utilisateur && password_verify($password, $utilisateur['mot_de_passe'])) {
            $_SESSION['user_id'] = $utilisateur['id'];
            $_SESSION['user_role'] = 'entraineur';
            $_SESSION['user_nom'] = $utilisateur['nom'];
            $_SESSION['user_email'] = $utilisateur['email'];
            header('Location: dashboard_entraineur.php');
            exit();
        }

        // Si rien ne correspond
        $erreur = "Email ou mot de passe incorrect.";

    } catch (Exception $e) {
        // ✅ CORRECTION 2 : Message générique + log serveur
        error_log("Erreur login : " . $e->getMessage());
        $erreur = "Une erreur s'est produite. Veuillez réessayer.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone - Connexion</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --orange: #F97316;
            --vert: #22C55E;
            --gris-fonce: #1F2937;
            --gris-clair: #F9FAFB;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--gris-clair);
            color: var(--gris-fonce);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-container {
            animation: fadeIn 0.8s ease-out;
            max-width: 450px;
            width: 100%;
            padding: 20px;
        }

        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            padding: 50px 40px;
            animation: slideUp 1s ease-out 0.2s both;
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-text {
            font-size: 48px;
            font-weight: 800;
            letter-spacing: -2px;
        }

        .logo-fit {
            color: var(--orange);
        }

        .logo-zone {
            color: var(--vert);
        }

        .logo-icon {
            display: inline-block;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--orange), var(--vert));
            border-radius: 12px;
            margin-bottom: 15px;
            position: relative;
            animation: pulse 2s infinite;
        }

        .logo-icon::before {
            content: "💪";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 28px;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        .page-title {
            color: var(--orange);
            font-size: 28px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 35px;
        }

        .form-label {
            color: var(--gris-fonce);
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-control {
            border: 2px solid #E5E7EB;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--orange);
            box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.1);
            outline: none;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .btn-connexion {
            background: var(--orange);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-size: 16px;
            font-weight: 700;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 10px;
        }

        .btn-connexion:hover {
            background: var(--vert);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(34, 197, 94, 0.3);
        }

        .btn-connexion:active {
            transform: translateY(0);
        }

        .signup-link {
            text-align: center;
            margin-top: 25px;
            font-size: 14px;
        }

        .signup-link a {
            color: var(--vert);
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .signup-link a:hover {
            color: var(--orange);
            text-decoration: underline;
        }

        .decorative-element {
            position: fixed;
            border-radius: 50%;
            opacity: 0.1;
            z-index: -1;
        }

        .circle-1 {
            width: 300px;
            height: 300px;
            background: var(--orange);
            top: -100px;
            right: -100px;
        }

        .circle-2 {
            width: 200px;
            height: 200px;
            background: var(--vert);
            bottom: -50px;
            left: -50px;
        }

        @media (max-width: 576px) {
            .login-card {
                padding: 40px 30px;
            }

            .page-title {
                font-size: 24px;
            }

            .logo-text {
                font-size: 40px;
            }
        }
    </style>
</head>
<body>
    <div class="decorative-element circle-1"></div>
    <div class="decorative-element circle-2"></div>

    <div class="login-container">
        <div class="login-card">
            <div class="logo">
                <div class="logo-icon"></div>
                <div class="logo-text">
                    <span class="logo-fit">Fit</span><span class="logo-zone">Zone</span>
                </div>
            </div>

            <h1 class="page-title">Connexion à FitZone</h1>
            
            <?php if (!empty($erreur)): ?>
            <div class="alert alert-danger text-center mb-3" role="alert">
                <strong>❌</strong> <?= htmlspecialchars($erreur) ?>
            </div>
            <?php endif; ?>
            
            <form action="login.php" method="POST">
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input 
                        type="email" 
                        class="form-control" 
                        id="email" 
                        name="email" 
                        placeholder="votre@email.com"
                        value="<?= htmlspecialchars($email ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Mot de passe</label>
                    <input 
                        type="password" 
                        class="form-control" 
                        id="password" 
                        name="password"
                        placeholder="••••••••"
                        required
                    >
                </div>

                <button type="submit" class="btn-connexion">
                    Se connecter
                </button>

                <div class="signup-link">
                    Pas encore membre ? <a href="inscription.php">Inscrivez-vous</a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>