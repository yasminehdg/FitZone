<?php
session_start();
require_once 'config_bdd.php';

// Vérifier que l'utilisateur est connecté et est membre
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'membre') {
    header('Location: login.php');
    exit();
}

$message = '';
$message_type = '';
$id_membre = $_SESSION['user_id'];

// Traiter la mise à jour du profil
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'update_info') {
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $email = trim($_POST['email']);
        $telephone = trim($_POST['telephone']);
        
        try {
            $stmt = $pdo->prepare("UPDATE Membre SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone WHERE id_membre = :id");
            $stmt->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'telephone' => $telephone,
                'id' => $id_membre
            ]);
            
            $message = '✅ Informations mises à jour avec succès !';
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = '❌ Erreur lors de la mise à jour';
            $message_type = 'error';
        }
    }
    
    if ($_POST['action'] === 'change_password') {
        $ancien_mdp = $_POST['ancien_mdp'];
        $nouveau_mdp = $_POST['nouveau_mdp'];
        $confirmer_mdp = $_POST['confirmer_mdp'];
        
        // Récupérer le mot de passe actuel
        $stmt = $pdo->prepare("SELECT mot_de_passe FROM Membre WHERE id_membre = :id");
        $stmt->execute(['id' => $id_membre]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (password_verify($ancien_mdp, $user['mot_de_passe'])) {
            if ($nouveau_mdp === $confirmer_mdp) {
                if (strlen($nouveau_mdp) >= 6) {
                    $hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE Membre SET mot_de_passe = :mdp WHERE id_membre = :id");
                    $stmt->execute(['mdp' => $hash, 'id' => $id_membre]);
                    
                    $message = '✅ Mot de passe modifié avec succès !';
                    $message_type = 'success';
                } else {
                    $message = '❌ Le mot de passe doit contenir au moins 6 caractères';
                    $message_type = 'error';
                }
            } else {
                $message = '❌ Les mots de passe ne correspondent pas';
                $message_type = 'error';
            }
        } else {
            $message = '❌ Ancien mot de passe incorrect';
            $message_type = 'error';
        }
    }
}

// Récupérer les informations du membre
$stmt = $pdo->prepare("SELECT * FROM Membre WHERE id_membre = :id");
$stmt->execute(['id' => $id_membre]);
$membre = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les statistiques
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total_cours
    FROM Inscription_Cours 
    WHERE id_membre = :id
");
$stmt->execute(['id' => $id_membre]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
$total_cours = $stats['total_cours'];

// Total payé
$stmt = $pdo->prepare("SELECT COALESCE(SUM(montant),0) AS total FROM Paiement WHERE id_membre = :id");
$stmt->execute(['id' => $id_membre]);
$total_paye = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone - Mon Profil</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {--orange:#F97316;--vert:#22C55E;--rouge:#EF4444;--gris-fonce:#1F2937;--gris-clair:#F9FAFB;}
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:var(--gris-clair);color:var(--gris-fonce);min-height:100vh;}
        
        /* Navigation */
        .navbar{background:var(--orange);box-shadow:0 2px 10px rgba(0,0,0,0.1);padding:1rem 0;}
        .navbar-brand{font-size:28px;font-weight:800;color:white!important;}
        .nav-link{color:rgba(255,255,255,0.9)!important;font-weight:600;margin:0 10px;transition:all 0.3s;}
        .nav-link:hover{color:white!important;transform:translateY(-2px);}
        .btn-retour{background:white;color:var(--orange);border:none;padding:8px 20px;border-radius:8px;font-weight:700;transition:all 0.3s;}
        .btn-retour:hover{background:var(--vert);color:white;}

        /* Contenu principal */
        .main-content{padding:40px 0;}
        .page-title{font-size:32px;font-weight:800;color:var(--gris-fonce);margin-bottom:10px;}
        .page-subtitle{color:#6B7280;font-size:16px;margin-bottom:40px;}

        /* Cartes */
        .card{background:white;border:none;border-radius:16px;box-shadow:0 4px 15px rgba(0,0,0,0.08);margin-bottom:25px;}
        .card-header-custom{background:linear-gradient(135deg,var(--orange),#FB923C);color:white;padding:20px;border-radius:16px 16px 0 0;font-weight:700;font-size:20px;}
        .card-body{padding:30px;}

        /* Avatar */
        .profile-avatar{width:120px;height:120px;border-radius:50%;background:linear-gradient(135deg,var(--orange),var(--vert));display:flex;align-items:center;justify-content:center;font-size:48px;font-weight:800;color:white;margin:0 auto 20px;}

        /* Statistiques profil */
        .stat-box{background:var(--gris-clair);padding:20px;border-radius:12px;text-align:center;margin-bottom:15px;}
        .stat-box-number{font-size:32px;font-weight:800;color:var(--orange);margin-bottom:5px;}
        .stat-box-label{font-size:14px;color:#6B7280;font-weight:600;}

        /* Formulaires */
        .form-label{font-weight:600;color:var(--gris-fonce);margin-bottom:8px;}
        .form-control{border:2px solid #E5E7EB;border-radius:10px;padding:12px;transition:all 0.3s;}
        .form-control:focus{border-color:var(--orange);box-shadow:0 0 0 3px rgba(249,115,22,0.1);}

        /* Boutons */
        .btn-primary-custom{background:var(--orange);color:white;border:none;padding:12px 30px;border-radius:10px;font-weight:700;transition:all 0.3s;width:100%;}
        .btn-primary-custom:hover{background:var(--vert);transform:translateY(-2px);box-shadow:0 5px 15px rgba(34,197,94,0.3);}
        
        .btn-danger-custom{background:var(--rouge);color:white;border:none;padding:12px 30px;border-radius:10px;font-weight:700;transition:all 0.3s;width:100%;}
        .btn-danger-custom:hover{background:#DC2626;transform:translateY(-2px);}

        /* Messages */
        .alert-notification{position:fixed;top:80px;right:20px;z-index:9999;min-width:350px;padding:20px;border-radius:12px;box-shadow:0 8px 30px rgba(0,0,0,0.2);animation:slideIn 0.5s ease;}
        .alert-notification.success{background:white;border-left:5px solid var(--vert);}
        .alert-notification.error{background:white;border-left:5px solid var(--rouge);}
        @keyframes slideIn{from{transform:translateX(400px);opacity:0;}to{transform:translateX(0);opacity:1;}}

        /* Badge */
        .badge-info{background:#DBEAFE;color:#1E40AF;padding:6px 12px;border-radius:8px;font-size:12px;font-weight:700;display:inline-block;margin-bottom:20px;}

        @media (max-width: 768px) {
            .page-title {font-size: 24px;}
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="dashboard_membre.php">Fit<span style="color:var(--vert);">Zone</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" style="background:white;">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="dashboard_membre.php">Tableau de bord</a></li>
                    <li class="nav-item"><a class="nav-link" href="planning.php">Planning</a></li>
                    <li class="nav-item"><a class="nav-link active" href="profil.php">Mon profil</a></li>
                    <li class="nav-item"><button class="btn-retour" onclick="window.location.href='dashboard_membre.php'">← Retour</button></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Message de notification -->
    <?php if($message): ?>
        <div class="alert-notification <?= $message_type ?>">
            <div style="display:flex;align-items:center;">
                <div style="font-size:32px;margin-right:15px;">
                    <?= $message_type === 'success' ? '✅' : '❌' ?>
                </div>
                <div>
                    <div style="font-weight:700;font-size:16px;margin-bottom:5px;">
                        <?= $message_type === 'success' ? 'Succès !' : 'Erreur' ?>
                    </div>
                    <div style="font-size:14px;color:#6B7280;"><?= htmlspecialchars($message) ?></div>
                </div>
            </div>
        </div>
        <script>
            setTimeout(() => {
                const notif = document.querySelector('.alert-notification');
                if(notif) notif.style.display = 'none';
            }, 5000);
        </script>
    <?php endif; ?>

    <!-- Contenu principal -->
    <div class="main-content">
        <div class="container">
            <h1 class="page-title">Mon Profil 👤</h1>
            <p class="page-subtitle">Gérez vos informations personnelles et votre compte</p>

            <div class="row">
                <!-- Colonne gauche : Info profil -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <div class="profile-avatar">
                                <?= strtoupper(substr($membre['prenom'], 0, 1) . substr($membre['nom'], 0, 1)) ?>
                            </div>
                            <h4 style="font-weight:800;color:var(--gris-fonce);margin-bottom:5px;">
                                <?= htmlspecialchars($membre['prenom'] . ' ' . $membre['nom']) ?>
                            </h4>
                            <p style="color:#6B7280;font-size:14px;margin-bottom:20px;">
                                <?= htmlspecialchars($membre['email']) ?>
                            </p>
                            <div class="badge-info">Membre Premium</div>
                        </div>
                    </div>

                    <!-- Statistiques -->
                    <div class="card">
                        <div class="card-header-custom">Mes Statistiques</div>
                        <div class="card-body">
                            <div class="stat-box">
                                <div class="stat-box-number"><?= $total_cours ?></div>
                                <div class="stat-box-label">Cours réservés</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-box-number"><?= number_format($total_paye, 0, ',', ' ') ?> €</div>
                                <div class="stat-box-label">Total payé</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-box-number"><?= date('Y') - date('Y', strtotime($membre['date_adhesion'] ?? 'now')) ?> an(s)</div>
                                <div class="stat-box-label">Membre depuis</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Colonne droite : Formulaires -->
                <div class="col-lg-8">
                    <!-- Informations personnelles -->
                    <div class="card">
                        <div class="card-header-custom">📝 Informations Personnelles</div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_info">
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prénom</label>
                                        <input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($membre['prenom']) ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nom</label>
                                        <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($membre['nom']) ?>" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($membre['email']) ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Téléphone</label>
                                    <input type="tel" name="telephone" class="form-control" value="<?= htmlspecialchars($membre['telephone'] ?? '') ?>" placeholder="06 12 34 56 78">
                                </div>

                                <button type="submit" class="btn-primary-custom">💾 Enregistrer les modifications</button>
                            </form>
                        </div>
                    </div>

                    <!-- Changer le mot de passe -->
                    <div class="card">
                        <div class="card-header-custom">🔒 Sécurité - Changer le mot de passe</div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="change_password">
                                
                                <div class="mb-3">
                                    <label class="form-label">Ancien mot de passe</label>
                                    <input type="password" name="ancien_mdp" class="form-control" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Nouveau mot de passe</label>
                                    <input type="password" name="nouveau_mdp" class="form-control" minlength="6" required>
                                    <small class="text-muted">Minimum 6 caractères</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Confirmer le nouveau mot de passe</label>
                                    <input type="password" name="confirmer_mdp" class="form-control" minlength="6" required>
                                </div>

                                <button type="submit" class="btn-danger-custom">🔐 Modifier le mot de passe</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>