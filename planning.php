<?php
session_start();
require_once 'config_bdd.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'membre') {
    header('Location: login.php');
    exit();
}

$message = '';
$message_type = '';
$id_membre = $_SESSION['user_id'];

// ════════════════════════════════════════════════
// 🔒 VÉRIFIER SI LE MEMBRE A UN ABONNEMENT ACTIF
// ════════════════════════════════════════════════
$stmt = $pdo->prepare("
    SELECT id_abonnement, type, date_debut, date_fin
    FROM Abonnement 
    WHERE id_membre = :id_membre 
      AND date_fin >= CURDATE()
    ORDER BY date_fin DESC
    LIMIT 1
");
$stmt->execute(['id_membre' => $id_membre]);
$abonnement_actif = $stmt->fetch(PDO::FETCH_ASSOC);

$a_un_abonnement = !empty($abonnement_actif);

// ════════════════════════════════════════════════
// TRAITER LA RÉSERVATION (AVEC VÉRIFICATION)
// ════════════════════════════════════════════════
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    
    // 🟢 RÉSERVER UN COURS
    if ($_POST['action'] === 'reserver' && isset($_POST['id_cours'])) {
        $id_cours = filter_var($_POST['id_cours'], FILTER_VALIDATE_INT);
        
        if (!$id_cours || $id_cours <= 0) {
            $message = 'Identifiant de cours invalide';
            $message_type = 'error';
        }
        // ✅ NOUVELLE VÉRIFICATION : A-t-il un abonnement actif ?
        elseif (!$a_un_abonnement) {
            $message = '❌ Vous devez avoir un abonnement actif pour réserver un cours';
            $message_type = 'error';
        }
        else {
            try {
                // Vérifier si déjà inscrit
                $stmt = $pdo->prepare("SELECT * FROM Inscription_Cours WHERE id_membre = :id_membre AND id_cours = :id_cours");
                $stmt->execute(['id_membre' => $id_membre, 'id_cours' => $id_cours]);
                
                if ($stmt->fetch()) {
                    $message = 'Vous êtes déjà inscrit à ce cours';
                    $message_type = 'error';
                } else {
                    // Vérifier places disponibles
                    $stmt = $pdo->prepare("
                        SELECT c.capacite, COUNT(ic.id_inscription) as places_prises
                        FROM Cours c
                        LEFT JOIN Inscription_Cours ic ON c.id_cours = ic.id_cours
                        WHERE c.id_cours = :id_cours
                        GROUP BY c.id_cours
                    ");
                    $stmt->execute(['id_cours' => $id_cours]);
                    $cours = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($cours && $cours['places_prises'] >= $cours['capacite']) {
                        $message = 'Désolé, ce cours est complet';
                        $message_type = 'error';
                    } else {
                        // ✅ RÉSERVER
                        $stmt = $pdo->prepare("INSERT INTO Inscription_Cours (id_membre, id_cours) VALUES (:id_membre, :id_cours)");
                        $stmt->execute(['id_membre' => $id_membre, 'id_cours' => $id_cours]);
                        
                        $message = '🎉 Réservation confirmée avec succès !';
                        $message_type = 'success';
                    }
                }
            } catch (PDOException $e) {
                error_log("Erreur réservation : " . $e->getMessage());
                $message = 'Une erreur s\'est produite lors de la réservation';
                $message_type = 'error';
            }
        }
    }
    
    // 🔴 ANNULER UN COURS
    if ($_POST['action'] === 'annuler' && isset($_POST['id_cours'])) {
        $id_cours = filter_var($_POST['id_cours'], FILTER_VALIDATE_INT);
        
        if (!$id_cours || $id_cours <= 0) {
            $message = 'Identifiant de cours invalide';
            $message_type = 'error';
        } else {
            try {
                // Vérifier si le cours n'a pas déjà commencé et s'il reste plus de 2h
                $stmt = $pdo->prepare("
                    SELECT date_heure, 
                           TIMESTAMPDIFF(HOUR, NOW(), date_heure) as heures_restantes
                    FROM Cours 
                    WHERE id_cours = :id_cours
                ");
                $stmt->execute(['id_cours' => $id_cours]);
                $cours = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$cours) {
                    $message = 'Cours introuvable';
                    $message_type = 'error';
                } elseif ($cours['heures_restantes'] < 2) {
                    $message = '❌ Annulation impossible : le cours commence dans moins de 2h';
                    $message_type = 'error';
                } else {
                    // ✅ ANNULER
                    $stmt = $pdo->prepare("DELETE FROM Inscription_Cours WHERE id_membre = :id_membre AND id_cours = :id_cours");
                    $stmt->execute(['id_membre' => $id_membre, 'id_cours' => $id_cours]);
                    
                    if ($stmt->rowCount() > 0) {
                        $message = '✅ Réservation annulée avec succès';
                        $message_type = 'success';
                    } else {
                        $message = 'Vous n\'êtes pas inscrit à ce cours';
                        $message_type = 'error';
                    }
                }
            } catch (PDOException $e) {
                error_log("Erreur annulation : " . $e->getMessage());
                $message = 'Une erreur s\'est produite lors de l\'annulation';
                $message_type = 'error';
            }
        }
    }
}

// Récupérer tous les cours
$stmt = $pdo->prepare("
    SELECT c.id_cours, c.date_heure, c.nom_cours, c.categorie, c.salle, c.capacite,
           e.prenom AS prenom_coach, e.nom AS nom_coach,
           COUNT(ic.id_inscription) as places_prises,
           EXISTS(SELECT 1 FROM Inscription_Cours WHERE id_membre = :id_membre AND id_cours = c.id_cours) as deja_inscrit,
           TIMESTAMPDIFF(HOUR, NOW(), c.date_heure) as heures_restantes
    FROM Cours c
    JOIN Entraineur e ON c.id_entraineur = e.id_entraineur
    LEFT JOIN Inscription_Cours ic ON c.id_cours = ic.id_cours
    WHERE c.date_heure >= NOW()
    GROUP BY c.id_cours
    ORDER BY c.date_heure ASC
");
$stmt->execute(['id_membre' => $id_membre]);
$cours_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone - Planning</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {--orange:#F97316;--vert:#22C55E;--rouge:#EF4444;--gris-fonce:#1F2937;--gris-clair:#F9FAFB;}
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:var(--gris-clair);color:var(--gris-fonce);min-height:100vh;}
        .navbar{background:var(--orange);box-shadow:0 2px 10px rgba(0,0,0,0.1);padding:1rem 0;}
        .navbar-brand{font-size:28px;font-weight:800;color:white!important;}
        .nav-link{color:rgba(255,255,255,0.9)!important;font-weight:600;margin:0 10px;}
        .btn-retour{background:white;color:var(--orange);border:none;padding:8px 20px;border-radius:8px;font-weight:700;transition:all 0.3s;}
        .btn-retour:hover{background:var(--vert);color:white;}
        
        /* 🔒 Bandeau d'alerte pour abonnement manquant */
        .subscription-alert {
            background: linear-gradient(135deg, #FEE2E2, #FEF3C7);
            border-left: 5px solid var(--rouge);
            padding: 1.5rem;
            margin: 20px 0;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.2);
        }
        .subscription-alert h3 {
            color: var(--rouge);
            font-weight: 800;
            margin-bottom: 0.5rem;
        }
        .subscription-alert p {
            color: #78350F;
            margin-bottom: 1rem;
        }
        .btn-subscribe {
            background: var(--orange);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-subscribe:hover {
            background: var(--vert);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
        }
        
        /* Badge abonnement actif */
        .subscription-badge {
            background: linear-gradient(135deg, var(--vert), #16a34a);
            color: white;
            padding: 12px 20px;
            border-radius: 12px;
            margin: 20px 0;
            box-shadow: 0 4px 15px rgba(34, 197, 94, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .subscription-badge-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .subscription-badge-icon {
            font-size: 24px;
        }
        
        .filter-section{background:white;padding:30px;border-radius:16px;box-shadow:0 4px 15px rgba(0,0,0,0.08);margin:30px 0;text-align:center;}
        .filter-btn{background:var(--gris-clair);color:var(--gris-fonce);border:2px solid transparent;padding:10px 20px;border-radius:10px;font-weight:600;margin:5px;cursor:pointer;transition:all 0.3s;}
        .filter-btn:hover,.filter-btn.active{background:var(--orange);color:white;}
        .cours-card{background:white;border-radius:16px;box-shadow:0 4px 15px rgba(0,0,0,0.08);margin-bottom:25px;overflow:hidden;transition:all 0.4s;}
        .cours-card:hover{transform:translateY(-8px);box-shadow:0 12px 30px rgba(0,0,0,0.15);}
        .cours-card.disabled{opacity:0.6;pointer-events:none;}
        .cours-body{padding:25px;}
        .cours-info{display:flex;align-items:center;margin-bottom:15px;}
        .cours-icon{font-size:20px;margin-right:12px;min-width:30px;}
        .places-info{background:var(--gris-clair);padding:10px;border-radius:8px;margin-bottom:15px;text-align:center;font-size:14px;font-weight:600;}
        .btn-action{border:none;padding:12px;border-radius:10px;font-weight:700;width:100%;cursor:pointer;transition:all 0.3s;font-size:14px;text-transform:uppercase;}
        .btn-reserver{background:var(--vert);color:white;}
        .btn-reserver:hover:not(:disabled){background:var(--orange);transform:translateY(-2px);}
        .btn-annuler{background:var(--rouge);color:white;}
        .btn-annuler:hover:not(:disabled){background:#DC2626;transform:translateY(-2px);}
        .btn-action:disabled{background:#9CA3AF;cursor:not-allowed;}
        .badge-annulable{background:#FEF3C7;color:#92400E;padding:5px 10px;border-radius:5px;font-size:12px;font-weight:600;margin-bottom:10px;display:inline-block;}
        .badge-non-annulable{background:#FEE2E2;color:#991B1B;padding:5px 10px;border-radius:5px;font-size:12px;font-weight:600;margin-bottom:10px;display:inline-block;}
        .alert-notification{position:fixed;top:80px;right:20px;z-index:9999;min-width:350px;padding:20px;border-radius:12px;box-shadow:0 8px 30px rgba(0,0,0,0.2);animation:slideIn 0.5s ease;}
        .alert-notification.success{background:white;border-left:5px solid var(--vert);}
        .alert-notification.error{background:white;border-left:5px solid var(--rouge);}
        @keyframes slideIn{from{transform:translateX(400px);opacity:0;}to{transform:translateX(0);opacity:1;}}
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="dashboard_membre.php">Fit<span style="color:var(--vert);">Zone</span></a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="dashboard_membre.php">Tableau de bord</a></li>
                    <li class="nav-item"><a class="nav-link active" href="planning.php">Planning</a></li>
                    <li class="nav-item"><button class="btn-retour" onclick="window.location.href='dashboard_membre.php'">← Retour</button></li>
                </ul>
            </div>
        </div>
    </nav>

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

    <div class="container" style="padding:40px 0;">
        
        <?php if ($a_un_abonnement): ?>
            <!-- ✅ Membre avec abonnement actif -->
            <div class="subscription-badge">
                <div class="subscription-badge-left">
                    <div class="subscription-badge-icon">✅</div>
                    <div>
                        <strong>Abonnement actif : <?= htmlspecialchars($abonnement_actif['type']) ?></strong>
                        <div style="font-size:14px;opacity:0.9;">
                            Valable jusqu'au <?= date('d/m/Y', strtotime($abonnement_actif['date_fin'])) ?>
                        </div>
                    </div>
                </div>
                <a href="paiement.php" style="color:white;text-decoration:underline;font-size:14px;">Renouveler</a>
            </div>
        <?php else: ?>
            <!-- ❌ Membre SANS abonnement -->
            <div class="subscription-alert">
                <h3>⚠️ Aucun abonnement actif</h3>
                <p>Vous devez souscrire à un abonnement pour pouvoir réserver des cours.</p>
                <a href="paiement.php" class="btn-subscribe">
                    💳 Souscrire un abonnement maintenant
                </a>
            </div>
        <?php endif; ?>
        
        <div class="filter-section">
            <strong>Filtrer par catégorie :</strong><br>
            <button class="filter-btn active" onclick="filterCours('tous')">Tous</button>
            <button class="filter-btn" onclick="filterCours('yoga')">🧘 Yoga</button>
            <button class="filter-btn" onclick="filterCours('crossfit')">🏋️ CrossFit</button>
            <button class="filter-btn" onclick="filterCours('cardio')">❤️ Cardio</button>
            <button class="filter-btn" onclick="filterCours('musculation')">💪 Musculation</button>
        </div>

        <div class="row">
            <?php if(count($cours_disponibles) > 0): ?>
                <?php foreach($cours_disponibles as $cours): ?>
                    <?php 
                    $places_restantes = $cours['capacite'] - $cours['places_prises'];
                    $est_complet = $places_restantes <= 0;
                    $deja_inscrit = $cours['deja_inscrit'];
                    $peut_annuler = $cours['heures_restantes'] >= 2;
                    ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="cours-card <?= !$a_un_abonnement && !$deja_inscrit ? 'disabled' : '' ?>" data-category="<?= strtolower($cours['categorie']) ?>">
                            <div style="background:var(--orange);color:white;padding:20px;text-align:center;">
                                <div style="font-size:12px;opacity:0.9;text-transform:uppercase;"><?= htmlspecialchars($cours['categorie']) ?></div>
                                <div style="font-size:22px;font-weight:800;margin-top:5px;"><?= htmlspecialchars($cours['nom_cours']) ?></div>
                            </div>
                            <div class="cours-body">
                                <?php if (!$a_un_abonnement && !$deja_inscrit): ?>
                                    <div style="background:#FEE2E2;color:#991B1B;padding:10px;border-radius:8px;margin-bottom:15px;text-align:center;font-size:13px;font-weight:600;">
                                        🔒 Abonnement requis
                                    </div>
                                <?php endif; ?>
                                
                                <?php if($deja_inscrit): ?>
                                    <?php if($peut_annuler): ?>
                                        <div class="badge-annulable">✅ Annulation possible</div>
                                    <?php else: ?>
                                        <div class="badge-non-annulable">⚠️ Annulation impossible (< 2h)</div>
                                    <?php endif; ?>
                                <?php endif; ?>
                                
                                <div class="places-info">
                                    <?php if($est_complet): ?>
                                        <span style="color:var(--rouge);">🔴 COMPLET</span>
                                    <?php else: ?>
                                        <span style="color:var(--vert);">✅ <?= $places_restantes ?> place(s) disponible(s)</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="cours-info">
                                    <div class="cours-icon">👤</div>
                                    <div><div style="font-size:14px;color:#6B7280;">Coach</div><div style="font-weight:700;"><?= htmlspecialchars($cours['prenom_coach'].' '.$cours['nom_coach']) ?></div></div>
                                </div>
                                <div class="cours-info">
                                    <div class="cours-icon">📅</div>
                                    <div><div style="font-size:14px;color:#6B7280;">Date</div><div style="font-weight:700;"><?= date('d/m/Y', strtotime($cours['date_heure'])) ?></div></div>
                                </div>
                                <div class="cours-info">
                                    <div class="cours-icon">⏰</div>
                                    <div><div style="font-size:14px;color:#6B7280;">Horaire</div><div style="font-weight:700;"><?= date('H:i', strtotime($cours['date_heure'])) ?></div></div>
                                </div>
                                <div class="cours-info">
                                    <div class="cours-icon">📍</div>
                                    <div><div style="font-size:14px;color:#6B7280;">Lieu</div><div style="font-weight:700;"><?= htmlspecialchars($cours['salle']) ?></div></div>
                                </div>
                                
                                <?php if($deja_inscrit): ?>
                                    <?php if($peut_annuler): ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir annuler cette réservation ?');">
                                            <input type="hidden" name="action" value="annuler">
                                            <input type="hidden" name="id_cours" value="<?= $cours['id_cours'] ?>">
                                            <button type="submit" class="btn-action btn-annuler">🗑️ Annuler ma réservation</button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn-action" style="background:#3B82F6;color:white;" disabled>✓ Inscrit (annulation impossible)</button>
                                    <?php endif; ?>
                                <?php elseif(!$a_un_abonnement): ?>
                                    <button class="btn-action" disabled>🔒 Abonnement requis</button>
                                <?php elseif($est_complet): ?>
                                    <button class="btn-action" disabled>🔒 Cours complet</button>
                                <?php else: ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="reserver">
                                        <input type="hidden" name="id_cours" value="<?= $cours['id_cours'] ?>">
                                        <button type="submit" class="btn-action btn-reserver">✓ Réserver ma place</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align:center;padding:60px 20px;">
                    <div style="font-size:64px;margin-bottom:20px;">😴</div>
                    <p>Aucun cours disponible pour le moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function filterCours(category) {
            document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            document.querySelectorAll('.cours-card').forEach(card => {
                card.parentElement.style.display = (category === 'tous' || card.dataset.category === category) ? 'block' : 'none';
            });
        }
    </script>
</body>
</html>