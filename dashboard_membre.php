<?php
session_start();
require_once 'config_bdd.php';

// Vérifier que l'utilisateur est connecté et est membre
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'membre') {
    header('Location: login.php');
    exit();
}

// Récupérer les informations de l'utilisateur
$stmt = $pdo->prepare("SELECT nom, prenom FROM Membre WHERE id_membre = :id");
$stmt->execute(['id' => $_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$nom_utilisateur = $user['prenom'] . ' ' . $user['nom'];

// Message de succès après paiement
$payment_success = false;
$payment_plan = '';
if (isset($_SESSION['payment_success'])) {
    $payment_success = true;
    $payment_plan = $_SESSION['payment_plan'] ?? '';
    unset($_SESSION['payment_success']);
    unset($_SESSION['payment_plan']);
}

// 📊 Statistiques du membre
try {
    $id_membre = $_SESSION['user_id'];

    // 1️⃣ Nombre de cours inscrits ce mois
    $stmt = $pdo->prepare("
        SELECT COUNT(ic.id_inscription) AS nb_cours
        FROM Inscription_Cours ic
        JOIN Cours c ON ic.id_cours = c.id_cours
        WHERE ic.id_membre = :id_membre
          AND MONTH(c.date_heure) = MONTH(CURDATE())
          AND YEAR(c.date_heure) = YEAR(CURDATE())
    ");
    $stmt->execute(['id_membre' => $id_membre]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $nb_seances = $stats['nb_cours'] ?? 0;

    // 2️⃣ Total payé ce mois
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(montant),0) AS total_paye
        FROM Paiement
        WHERE id_membre = :id_membre
          AND MONTH(date_paiement) = MONTH(CURDATE())
          AND YEAR(date_paiement) = YEAR(CURDATE())
    ");
    $stmt->execute(['id_membre' => $id_membre]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_paye = $stats['total_paye'] ?? 0;

    // 3️⃣ Durée totale estimée (1h par cours)
    $total_heures = $nb_seances * 1;

    // Calculer les calories (environ 400 kcal par heure de sport)
    $total_calories = $total_heures * 400;
} catch (PDOException $e) {
    $nb_seances = 0;
    $total_paye = 0;
    $total_heures = 0;
    $total_calories = 0;
}

// 🔹 Prochains cours réservés (limité à 3)
$stmt = $pdo->prepare("
    SELECT c.id_cours, c.date_heure, c.nom_cours, c.salle, 
           e.prenom AS prenom_coach, e.nom AS nom_coach,
           TIMESTAMPDIFF(HOUR, NOW(), c.date_heure) as heures_restantes
    FROM Inscription_Cours ic
    JOIN Cours c ON ic.id_cours = c.id_cours
    JOIN Entraineur e ON c.id_entraineur = e.id_entraineur
    WHERE ic.id_membre = :id_membre
      AND c.date_heure >= NOW()
    ORDER BY c.date_heure ASC
    LIMIT 3
");
$stmt->execute(['id_membre' => $id_membre]);
$prochains_cours = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 🎫 Récupérer l'abonnement actif
$stmt = $pdo->prepare("
    SELECT * FROM Abonnement 
    WHERE id_membre = :id_membre 
      AND date_fin >= CURDATE()
    ORDER BY date_fin DESC
    LIMIT 1
");
$stmt->execute(['id_membre' => $id_membre]);
$abonnement = $stmt->fetch(PDO::FETCH_ASSOC);

// Calculer la progression de l'abonnement
$progression = 0;
$jours_restants = 0;
if ($abonnement) {
    $date_debut = strtotime($abonnement['date_debut']);
    $date_fin = strtotime($abonnement['date_fin']);
    $now = time();
    $duree_totale = $date_fin - $date_debut;
    $duree_ecoulee = $now - $date_debut;
    $progression = min(100, max(0, ($duree_ecoulee / $duree_totale) * 100));
    $jours_restants = max(0, ceil(($date_fin - $now) / (60 * 60 * 24)));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone - Tableau de bord</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --orange: #F97316;
            --vert: #22C55E;
            --gris-fonce: #1F2937;
            --gris-clair: #F9FAFB;
        }

        * {margin:0;padding:0;box-sizing:border-box;}

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--gris-clair);
            color: var(--gris-fonce);
            min-height: 100vh;
        }

        @keyframes fadeIn {from {opacity: 0;transform: translateY(20px);} to {opacity: 1;transform: translateY(0);}}
        @keyframes slideUp {from {opacity: 0;transform: translateY(30px);} to {opacity: 1;transform: translateY(0);}}

        /* Navigation */
        .navbar {background: var(--orange);box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);padding: 1rem 0;}
        .navbar-brand {font-size: 28px;font-weight: 800;color: white !important;letter-spacing: -1px;}
        .nav-link {color: rgba(255, 255, 255, 0.9) !important;font-weight: 600;margin: 0 10px;transition: all 0.3s ease;}
        .nav-link:hover {color: white !important;transform: translateY(-2px);}
        .btn-deconnexion {background: white;color: var(--orange);border: none;padding: 8px 20px;border-radius: 8px;font-weight: 700;transition: all 0.3s ease;}
        .btn-deconnexion:hover {background: var(--vert);color: white;transform: translateY(-2px);}

        /* Contenu principal */
        .main-content {padding: 40px 0;animation: fadeIn 0.8s ease-out;}
        .welcome-section {margin-bottom: 40px;}
        .welcome-title {font-size: 32px;font-weight: 700;color: var(--gris-fonce);margin-bottom: 10px;}
        .welcome-subtitle {color: #6B7280;font-size: 16px;}

        /* Cartes */
        .card {background: white;border: none;border-radius: 16px;box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);margin-bottom: 25px;transition: all 0.3s ease;}
        .card:hover {transform: translateY(-5px);box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);}
        .card-1 {animation: slideUp 0.6s ease-out 0.1s both;}
        .card-2 {animation: slideUp 0.6s ease-out 0.2s both;}
        .card-3 {animation: slideUp 0.6s ease-out 0.3s both;}
        .card-4 {animation: slideUp 0.6s ease-out 0.4s both;}

        .card-header-custom {background: linear-gradient(135deg, var(--orange), #FB923C);color: white;padding: 20px;border-radius: 16px 16px 0 0;font-weight: 700;font-size: 20px;}
        .card-body {padding: 25px;}

        /* Statistiques */
        .stat-card {background: linear-gradient(135deg, var(--orange), #FB923C);color: white;padding: 25px;border-radius: 16px;text-align: center;height: 100%;}
        .stat-card-vert {background: linear-gradient(135deg, var(--vert), #4ADE80);}
        .stat-card-gris {background: linear-gradient(135deg, var(--gris-fonce), #374151);}
        .stat-number {font-size: 42px;font-weight: 800;margin: 10px 0;}
        .stat-label {font-size: 14px;opacity: 0.9;text-transform: uppercase;letter-spacing: 1px;}
        .stat-icon {font-size: 32px;margin-bottom: 10px;}

        /* Badge abonnement */
        .badge-premium {background: var(--vert);color: white;padding: 8px 16px;border-radius: 20px;font-size: 12px;font-weight: 700;text-transform: uppercase;letter-spacing: 1px;display: inline-block;}
        .badge-no-sub {background: #EF4444;color: white;padding: 8px 16px;border-radius: 20px;font-size: 12px;font-weight: 700;text-transform: uppercase;letter-spacing: 1px;display: inline-block;}

        /* Info abonnement */
        .subscription-info {display: flex;justify-content: space-between;align-items: center;padding: 20px;background: var(--gris-clair);border-radius: 12px;margin: 20px 0;}
        .subscription-label {font-size: 14px;color: #6B7280;font-weight: 600;}
        .subscription-value {font-size: 18px;color: var(--gris-fonce);font-weight: 700;}

        /* Boutons */
        .btn-action {background: var(--orange);color: white;border: none;padding: 12px 24px;border-radius: 10px;font-weight: 700;transition: all 0.3s ease;margin: 5px;}
        .btn-action:hover {background: var(--vert);transform: translateY(-2px);box-shadow: 0 5px 15px rgba(34, 197, 94, 0.3);color: white;}
        .btn-action:active {transform: translateY(0);}

        /* Prochaines séances */
        .seance-item {display: flex;align-items: center;padding: 15px;background: var(--gris-clair);border-radius: 10px;margin-bottom: 15px;transition: all 0.3s ease;}
        .seance-item:hover {background: #E5E7EB;transform: translateX(5px);}
        .seance-time {background: var(--orange);color: white;padding: 10px 15px;border-radius: 8px;font-weight: 700;margin-right: 15px;min-width: 80px;text-align: center;}
        .seance-details h6 {margin: 0;font-weight: 700;color: var(--gris-fonce);}
        .seance-details p {margin: 0;font-size: 14px;color: #6B7280;}

        /* Progress bar */
        .progress-custom {height: 12px;border-radius: 10px;background: #E5E7EB;margin: 15px 0;}
        .progress-bar-custom {background: linear-gradient(90deg, var(--orange), var(--vert));border-radius: 10px;height: 100%;transition: width 1s ease;}

        /* Message no subscription */
        .no-subscription {background: #FEF3C7;border: 2px solid #F59E0B;border-radius: 12px;padding: 20px;text-align: center;margin: 20px 0;}
        .no-subscription h4 {color: #92400E;font-weight: 700;margin-bottom: 10px;}
        .no-subscription p {color: #78350F;margin-bottom: 15px;}

        @media (max-width: 768px) {
            .welcome-title {font-size: 24px;}
            .stat-number {font-size: 32px;}
            .subscription-info {flex-direction: column;gap: 10px;}
            .btn-action {width: 100%;margin: 5px 0;}
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="dashboard_membre.php">
                <span style="color: white;">Fit</span><span style="color: var(--vert);">Zone</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" style="background: white;">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="dashboard_membre.php">Tableau de bord</a></li>
                    <li class="nav-item"><a class="nav-link" href="planning.php">Planning</a></li>
                    <li class="nav-item"><a class="nav-link" href="profil.php">Mon profil</a></li>
                    <li class="nav-item">
                        <button class="btn-deconnexion" onclick="window.location.href='logout.php'">Déconnexion</button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Message de succès paiement -->
    <?php if($payment_success): ?>
        <div style="position:fixed;top:80px;right:20px;z-index:9999;min-width:350px;padding:20px;border-radius:12px;box-shadow:0 8px 30px rgba(0,0,0,0.2);animation:slideIn 0.5s ease;background:white;border-left:5px solid var(--vert);">
            <div style="display:flex;align-items:center;">
                <div style="font-size:32px;margin-right:15px;">🎉</div>
                <div>
                    <div style="font-weight:700;font-size:16px;margin-bottom:5px;">Paiement réussi !</div>
                    <div style="font-size:14px;color:#6B7280;">Votre abonnement <?= htmlspecialchars($payment_plan) ?> est maintenant actif.</div>
                </div>
            </div>
        </div>
        <script>
            setTimeout(() => {
                const notif = document.querySelectorAll('[style*="position:fixed"]')[0];
                if(notif) notif.style.display = 'none';
            }, 5000);
        </script>
    <?php endif; ?>

    <!-- Contenu principal -->
    <div class="main-content">
        <div class="container">
            <!-- Section de bienvenue -->
            <div class="welcome-section">
                <h1 class="welcome-title">Bonjour, <?= htmlspecialchars($nom_utilisateur) ?> 👋</h1>
                <p class="welcome-subtitle">Prêt à atteindre vos objectifs aujourd'hui ?</p>
            </div>

            <!-- Statistiques -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card card-1">
                        <div class="stat-card">
                            <div class="stat-icon">🏋️</div>
                            <div class="stat-number"><?= $nb_seances ?></div>
                            <div class="stat-label">Séances ce mois</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-1">
                        <div class="stat-card stat-card-vert">
                            <div class="stat-icon">🔥</div>
                            <div class="stat-number"><?= number_format($total_calories, 0, ',', ' ') ?></div>
                            <div class="stat-label">Calories brûlées</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-1">
                        <div class="stat-card stat-card-gris">
                            <div class="stat-icon">⏱️</div>
                            <div class="stat-number"><?= $total_heures ?>h</div>
                            <div class="stat-label">Temps d'activité</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Carte d'abonnement -->
                <div class="col-lg-8">
                    <div class="card card-2">
                        <div class="card-header-custom">
                            Mon Abonnement 
                            <?php if($abonnement): ?>
                                <span class="badge-premium ms-2">✅ Actif</span>
                            <?php else: ?>
                                <span class="badge-no-sub ms-2">❌ Aucun</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <?php if($abonnement): ?>
                                <!-- Si l'utilisateur A un abonnement -->
                                <div class="subscription-info">
                                    <div>
                                        <div class="subscription-label">Type d'abonnement</div>
                                        <div class="subscription-value"><?= htmlspecialchars($abonnement['type']) ?></div>
                                    </div>
                                    <div>
                                        <div class="subscription-label">Date d'expiration</div>
                                        <div class="subscription-value"><?= date('d F Y', strtotime($abonnement['date_fin'])) ?></div>
                                    </div>
                                </div>

                                <div class="subscription-info">
                                    <div>
                                        <div class="subscription-label">Prix payé</div>
                                        <div class="subscription-value"><?= number_format($abonnement['prix'], 2, ',', ' ') ?> €</div>
                                    </div>
                                    <div>
                                        <div class="subscription-label">Cours collectifs</div>
                                        <div class="subscription-value">Inclus</div>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <div class="subscription-label">Progression de l'abonnement</div>
                                    <div class="progress-custom">
                                        <div class="progress-bar-custom" style="width: <?= round($progression) ?>%;"></div>
                                    </div>
                                    <small class="text-muted"><?= round($progression) ?>% utilisé - <?= $jours_restants ?> jour(s) restant(s)</small>
                                </div>
                            <?php else: ?>
                                <!-- Si l'utilisateur N'A PAS d'abonnement -->
                                <div class="no-subscription">
                                    <h4>😕 Vous n'avez pas d'abonnement actif</h4>
                                    <p>Souscrivez à un abonnement pour accéder à tous nos cours et équipements !</p>
                                    <button class="btn-action" onclick="window.location.href='paiement.php'" style="margin:0;">
                                        💳 Souscrire maintenant
                                    </button>
                                </div>
                            <?php endif; ?>

                            <div class="mt-4 text-center">
                                <button class="btn-action" onclick="window.location.href='planning.php'">📅 Voir le planning</button>
                                <button class="btn-action" onclick="window.location.href='planning.php'">🎯 Réserver un cours</button>
                                <button class="btn-action" onclick="window.location.href='paiement.php'">💳 Gérer mon abonnement</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Prochaines séances -->
                <div class="col-lg-4">
                    <div class="card card-3">
                        <div class="card-header-custom">
                            Prochaines Séances
                        </div>
                        <div class="card-body">
                            <?php if (!empty($prochains_cours)): ?>
                                <?php 
                                $colors = ['var(--orange)', 'var(--vert)', 'var(--gris-fonce)'];
                                foreach ($prochains_cours as $index => $cours): 
                                    $color = $colors[$index % 3];
                                    $peut_annuler = $cours['heures_restantes'] >= 2;
                                ?>
                                    <div class="seance-item">
                                        <div class="seance-time" style="background: <?= $color ?>;">
                                            <?= date('H:i', strtotime($cours['date_heure'])) ?>
                                        </div>
                                        <div class="seance-details">
                                            <h6><?= htmlspecialchars($cours['nom_cours']) ?></h6>
                                            <p>
                                                <?= htmlspecialchars($cours['salle']) ?> • 
                                                <?= htmlspecialchars($cours['prenom_coach'].' '.$cours['nom_coach']) ?>
                                            </p>
                                            <?php if($peut_annuler): ?>
                                                <small style="color:var(--vert);font-weight:600;">✅ Annulable</small>
                                            <?php else: ?>
                                                <small style="color:#EF4444;font-weight:600;">⚠️ Non annulable (< 2h)</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="text-align:center;padding:30px;color:#6B7280;">
                                    <div style="font-size:48px;margin-bottom:15px;">📅</div>
                                    <p>Aucune séance réservée</p>
                                </div>
                            <?php endif; ?>

                            <button class="btn-action w-100 mt-3" onclick="window.location.href='planning.php'">+ Réserver une séance</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Objectifs -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card card-4">
                        <div class="card-header-custom">
                            Mes Objectifs du Mois
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="subscription-label">Séances ce mois</div>
                                    <div class="progress-custom">
                                        <?php 
                                        $objectif_seances = 10;
                                        $progress_seances = min(($nb_seances / $objectif_seances) * 100, 100);
                                        ?>
                                        <div class="progress-bar-custom" style="width: <?= $progress_seances ?>%;"></div>
                                    </div>
                                    <small class="text-muted"><?= $nb_seances ?> sur <?= $objectif_seances ?> séances</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="subscription-label">Calories brûlées</div>
                                    <div class="progress-custom">
                                        <?php 
                                        $objectif_calories = 5000;
                                        $progress_calories = min(($total_calories / $objectif_calories) * 100, 100);
                                        ?>
                                        <div class="progress-bar-custom" style="width: <?= $progress_calories ?>%;"></div>
                                    </div>
                                    <small class="text-muted"><?= number_format($total_calories, 0, ',', ' ') ?> sur <?= number_format($objectif_calories, 0, ',', ' ') ?> kcal</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>