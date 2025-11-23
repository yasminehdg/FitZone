<?php
session_start();
require_once 'config_bdd.php';

// Vérifier que l'utilisateur est connecté et est entraineur
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'entraineur') {
    header('Location: login.php');
    exit();
}

$id_entraineur = $_SESSION['user_id'];
$id_cours = $_GET['id'] ?? null;

if (!$id_cours) {
    header('Location: dashboard_entraineur.php');
    exit();
}

// Initialiser les variables par défaut
$cours = null;
$participants = [];
$nb_participants = 0;
$taux_remplissage = 0;

try {
    // Vérifier que le cours appartient bien à cet entraineur
    $stmt = $pdo->prepare("
        SELECT c.*, e.prenom, e.nom
        FROM cours c
        JOIN entraineur e ON c.id_entraineur = e.id_entraineur
        WHERE c.id_cours = :id_cours AND c.id_entraineur = :id_entraineur
    ");
    $stmt->execute(['id_cours' => $id_cours, 'id_entraineur' => $id_entraineur]);
    $cours = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cours) {
        header('Location: dashboard_entraineur.php');
        exit();
    }
    
    // Récupérer la liste des participants
    $stmt = $pdo->prepare("
        SELECT m.id_membre, m.nom, m.prenom, m.email, m.telephone
        FROM inscription_cours ic
        JOIN membre m ON ic.id_membre = m.id_membre
        WHERE ic.id_cours = :id_cours
        ORDER BY m.nom, m.prenom
    ");
    $stmt->execute(['id_cours' => $id_cours]);
    $participants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $nb_participants = count($participants);
    $taux_remplissage = $cours['capacite'] > 0 ? ($nb_participants / $cours['capacite']) * 100 : 0;
    
} catch (PDOException $e) {
    $error = "Erreur : " . $e->getMessage();
    $nb_participants = 0;
    $taux_remplissage = 0;
}

function getCategoryIcon($categorie) {
    $icons = [
        'yoga' => '🧘‍♀️', 'crossfit' => '🏋️', 'cardio' => '❤️',
        'musculation' => '💪', 'cycling' => '🚴‍♂️', 'boxe' => '🥊',
        'hiit' => '🔥', 'pilates' => '🤸‍♀️', 'zumba' => '💃', 'natation' => '🏊‍♂️'
    ];
    return $icons[strtolower($categorie)] ?? '🏃';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone - Détails du cours</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {--orange:#F97316;--green:#22C55E;--dark-gray:#1F2937;--light-gray:#F9FAFB;}
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:var(--light-gray);color:var(--dark-gray);min-height:100vh;}
        
        /* Navbar */
        .navbar{background:linear-gradient(135deg,var(--orange),#EA580C);padding:1.2rem 0;box-shadow:0 4px 15px rgba(249,115,22,0.3);}
        .navbar-brand{color:white!important;font-size:1.8rem;font-weight:bold;}
        .btn-back{background:white;color:var(--orange);border:none;padding:0.5rem 1.5rem;border-radius:8px;font-weight:700;transition:all 0.3s;}
        .btn-back:hover{background:var(--green);color:white;transform:translateY(-2px);}
        
        /* Course Info */
        .course-info-card{background:white;border-radius:20px;padding:2.5rem;box-shadow:0 4px 20px rgba(0,0,0,0.08);margin:2rem 0;}
        .course-title{color:var(--orange);font-size:2rem;font-weight:bold;margin-bottom:1rem;}
        .info-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1.5rem;margin:1.5rem 0;}
        .info-item{background:var(--light-gray);padding:1rem;border-radius:10px;}
        .info-label{color:#6B7280;font-size:0.85rem;margin-bottom:0.3rem;}
        .info-value{color:var(--dark-gray);font-size:1.1rem;font-weight:700;}
        
        /* Progress */
        .progress-bar-custom{background:var(--light-gray);height:15px;border-radius:10px;overflow:hidden;margin:1rem 0;}
        .progress-fill{background:linear-gradient(90deg,var(--green),#16A34A);height:100%;transition:width 0.5s;}
        
        /* Participants Table */
        .participants-section{background:white;border-radius:20px;padding:2.5rem;box-shadow:0 4px 20px rgba(0,0,0,0.08);margin:2rem 0;}
        .section-title{color:var(--dark-gray);font-size:1.5rem;font-weight:bold;margin-bottom:1.5rem;}
        .participant-card{background:var(--light-gray);border-radius:12px;padding:1.5rem;margin-bottom:1rem;display:flex;align-items:center;gap:1rem;transition:all 0.3s;}
        .participant-card:hover{background:#E5E7EB;transform:translateX(5px);}
        .participant-avatar{width:50px;height:50px;border-radius:50%;background:linear-gradient(135deg,var(--orange),var(--green));display:flex;align-items:center;justify-content:center;color:white;font-size:1.2rem;font-weight:bold;}
        .participant-info h5{margin:0;color:var(--dark-gray);font-weight:700;}
        .participant-info p{margin:0;color:#6B7280;font-size:0.9rem;}
        .empty-state{text-align:center;padding:3rem;color:#9CA3AF;}
        .empty-icon{font-size:4rem;margin-bottom:1rem;}
        
        /* Stats badges */
        .badge-stat{display:inline-block;background:var(--green);color:white;padding:0.5rem 1rem;border-radius:20px;font-weight:700;margin:0.5rem;}
        .badge-warning{background:#F59E0B;}
        .badge-danger{background:#EF4444;}
        
        @media (max-width:768px){
            .course-title{font-size:1.5rem;}
            .info-grid{grid-template-columns:1fr;}
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a class="navbar-brand" href="dashboard_entraineur.php">💪 FitZone</a>
            <button class="btn-back" onclick="window.location.href='dashboard_entraineur.php'">
                ← Retour au dashboard
            </button>
        </div>
    </nav>

    <div class="container">
        <!-- Course Info -->
        <div class="course-info-card">
            <h1 class="course-title">
                <?= getCategoryIcon($cours['categorie']) ?> <?= htmlspecialchars($cours['nom_cours']) ?>
            </h1>
            
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">📅 Date</div>
                    <div class="info-value"><?= date('d/m/Y', strtotime($cours['date_heure'])) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">🕐 Horaire</div>
                    <div class="info-value"><?= date('H:i', strtotime($cours['date_heure'])) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">📍 Salle</div>
                    <div class="info-value"><?= htmlspecialchars($cours['salle']) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">👥 Capacité</div>
                    <div class="info-value"><?= $cours['capacite'] ?> places</div>
                </div>
            </div>
            
            <div class="mt-3">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem;">
                    <span style="font-weight:600;">Taux de remplissage :</span>
                    <span style="font-weight:700;color:var(--green);"><?= round($taux_remplissage) ?>%</span>
                </div>
                <div class="progress-bar-custom">
                    <div class="progress-fill" style="width:<?= min($taux_remplissage, 100) ?>%;"></div>
                </div>
                <div style="text-align:center;margin-top:1rem;">
                    <?php if ($taux_remplissage >= 100): ?>
                        <span class="badge-stat badge-danger">🔴 COMPLET</span>
                    <?php elseif ($taux_remplissage >= 80): ?>
                        <span class="badge-stat badge-warning">⚠️ Presque complet</span>
                    <?php else: ?>
                        <span class="badge-stat">✅ Places disponibles</span>
                    <?php endif; ?>
                    <span class="badge-stat" style="background:var(--dark-gray);">
                        <?= $nb_participants ?> / <?= $cours['capacite'] ?> inscrits
                    </span>
                </div>
            </div>
        </div>

        <!-- Participants List -->
        <div class="participants-section">
            <h2 class="section-title">👥 Liste des Participants (<?= $nb_participants ?>)</h2>
            
            <?php if (!empty($participants)): ?>
                <?php foreach ($participants as $p): ?>
                    <div class="participant-card">
                        <div class="participant-avatar">
                            <?= strtoupper(substr($p['prenom'], 0, 1) . substr($p['nom'], 0, 1)) ?>
                        </div>
                        <div class="participant-info">
                            <h5><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?></h5>
                            <p>
                                📧 <?= htmlspecialchars($p['email']) ?>
                                <?php if ($p['telephone']): ?>
                                    • 📱 <?= htmlspecialchars($p['telephone']) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">😔</div>
                    <h3>Aucun participant pour le moment</h3>
                    <p>Les inscriptions apparaîtront ici</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>