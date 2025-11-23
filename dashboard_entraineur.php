<?php
session_start();
require_once 'config_bdd.php';

// Vérifier que l'utilisateur est connecté et est entraineur
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'entraineur') {
    header('Location: login.php');
    exit();
}

$id_entraineur = $_SESSION['user_id'];

try {
    // Récupérer infos entraineur
    $stmt = $pdo->prepare("SELECT prenom, nom, email, specialite FROM entraineur WHERE id_entraineur = :id");
    $stmt->execute(['id' => $id_entraineur]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $nom_utilisateur = $user['prenom'] . ' ' . $user['nom'];
    $specialite = $user['specialite'];
    
    // 📊 STATISTIQUES
    
    // Cours aujourd'hui
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM cours 
        WHERE id_entraineur = :id 
        AND DATE(date_heure) = CURDATE()
    ");
    $stmt->execute(['id' => $id_entraineur]);
    $nb_cours_aujourdhui = $stmt->fetchColumn();
    
    // Total participants (tous les cours)
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT ic.id_membre)
        FROM inscription_cours ic
        JOIN cours c ON ic.id_cours = c.id_cours
        WHERE c.id_entraineur = :id
    ");
    $stmt->execute(['id' => $id_entraineur]);
    $total_participants = $stmt->fetchColumn();
    
    // Taux de présence (fictif pour l'instant, tu peux ajouter une table présence plus tard)
    $taux_presence = 92;
    
    // Note moyenne (fictive pour l'instant)
    $note_moyenne = 4.8;
    
    // 📅 RÉCUPÉRER LES COURS À VENIR
    $stmt = $pdo->prepare("
        SELECT 
            c.id_cours,
            c.nom_cours,
            c.date_heure,
            c.categorie,
            c.salle,
            c.capacite,
            COUNT(ic.id_inscription) as nb_inscrits,
            CASE 
                WHEN c.date_heure <= NOW() AND DATE_ADD(c.date_heure, INTERVAL 1 HOUR) > NOW() THEN 'en_cours'
                WHEN c.date_heure > NOW() THEN 'a_venir'
                ELSE 'termine'
            END as statut
        FROM cours c
        LEFT JOIN inscription_cours ic ON c.id_cours = ic.id_cours
        WHERE c.id_entraineur = :id
        AND c.date_heure >= CURDATE()
        GROUP BY c.id_cours
        ORDER BY c.date_heure ASC
        LIMIT 10
    ");
    $stmt->execute(['id' => $id_entraineur]);
    $cours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Erreur : " . $e->getMessage();
}

// Fonction pour formater la date
function formatDate($date) {
    $dateObj = new DateTime($date);
    $aujourdhui = new DateTime();
    $demain = (new DateTime())->modify('+1 day');
    
    if ($dateObj->format('Y-m-d') === $aujourdhui->format('Y-m-d')) {
        return "Aujourd'hui";
    } elseif ($dateObj->format('Y-m-d') === $demain->format('Y-m-d')) {
        return "Demain";
    } else {
        return strftime('%A %d %B', $dateObj->getTimestamp());
    }
}

// Icônes par catégorie
function getCategoryIcon($categorie) {
    $icons = [
        'yoga' => '🧘‍♀️',
        'crossfit' => '🏋️',
        'cardio' => '❤️',
        'musculation' => '💪',
        'cycling' => '🚴‍♂️',
        'boxe' => '🥊',
        'hiit' => '🔥',
        'pilates' => '🤸‍♀️',
        'zumba' => '💃',
        'natation' => '🏊‍♂️'
    ];
    
    $cat = strtolower($categorie);
    return $icons[$cat] ?? '🏃';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone - Dashboard Entraîneur</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --orange: #F97316;
            --green: #22C55E;
            --blue: #3B82F6;
            --dark-gray: #1F2937;
            --light-gray: #F9FAFB;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: var(--light-gray);
            color: var(--dark-gray);
            min-height: 100vh;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in { animation: fadeIn 0.6s ease-out; }
        .slide-up { animation: slideUp 0.8s ease-out; }

        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, var(--orange), #EA580C);
            padding: 1.2rem 0;
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.3);
        }

        .navbar-brand {
            color: white !important;
            font-size: 1.8rem;
            font-weight: bold;
        }

        .navbar-nav .nav-link {
            color: white !important;
            font-weight: 500;
            margin: 0 1rem;
            transition: all 0.3s ease;
            padding: 0.5rem 1rem;
            border-radius: 8px;
        }

        .navbar-nav .nav-link:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .user-info {
            color: white;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .btn-logout {
            background: white;
            color: var(--orange);
            border: none;
            padding: 0.5rem 1.2rem;
            border-radius: 8px;
            font-weight: 700;
            transition: all 0.3s;
            margin-left: 1rem;
        }

        .btn-logout:hover {
            background: var(--green);
            color: white;
            transform: translateY(-2px);
        }

        /* Dashboard Header */
        .dashboard-header {
            background: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .dashboard-title {
            color: var(--dark-gray);
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .dashboard-subtitle {
            color: #6B7280;
            font-size: 1.1rem;
        }

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border-left: 5px solid var(--orange);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .stat-card.green { border-left-color: var(--green); }
        .stat-card.blue { border-left-color: var(--blue); }

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #6B7280;
            font-size: 0.95rem;
            font-weight: 500;
            margin-bottom: 0.3rem;
        }

        .stat-value {
            color: var(--dark-gray);
            font-size: 2rem;
            font-weight: bold;
        }

        /* Section */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-title {
            color: var(--dark-gray);
            font-size: 1.5rem;
            font-weight: bold;
        }

        /* Course Cards */
        .courses-grid {
            display: grid;
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .course-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
        }

        .course-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
        }

        .course-name {
            color: var(--orange);
            font-size: 1.4rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .course-type {
            display: inline-block;
            background: var(--light-gray);
            color: var(--dark-gray);
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .course-status {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: bold;
        }

        .course-status.a_venir {
            background: rgba(249, 115, 22, 0.15);
            color: var(--orange);
        }

        .course-status.en_cours {
            background: rgba(34, 197, 94, 0.15);
            color: var(--green);
        }

        .course-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .detail-icon { font-size: 1.2rem; }

        .detail-label {
            color: #6B7280;
            font-size: 0.85rem;
        }

        .detail-value {
            font-weight: 600;
            color: var(--dark-gray);
        }

        .participants-bar {
            background: var(--light-gray);
            height: 10px;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 0.5rem;
        }

        .participants-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--green), #16A34A);
            transition: width 0.5s ease;
        }

        .participants-text {
            color: #6B7280;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .participants-count {
            font-weight: bold;
            color: var(--green);
        }

        .btn-details {
            background: linear-gradient(135deg, var(--green), #16A34A);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s ease;
            cursor: pointer;
            width: 100%;
        }

        .btn-details:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
            background: linear-gradient(135deg, #16A34A, var(--green));
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .empty-state i {
            font-size: 4rem;
            color: #D1D5DB;
            margin-bottom: 1rem;
        }

        footer {
            background-color: var(--dark-gray);
            color: white;
            text-align: center;
            padding: 2rem 0;
            margin-top: 4rem;
        }

        @media (max-width: 768px) {
            .dashboard-title { font-size: 1.5rem; }
            .course-header { flex-direction: column; gap: 1rem; }
            .course-details { grid-template-columns: 1fr; }
            .section-header { flex-direction: column; align-items: flex-start; gap: 1rem; }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard_entraineur.php">💪 FitZone</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard_entraineur.php">Mes Cours</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profil_entraineur.php">Mon Profil</a>
                    </li>
                </ul>
                <div class="user-info ms-4">
                    <div class="user-avatar">👨‍🏫</div>
                    <span><?= htmlspecialchars($nom_utilisateur) ?></span>
                </div>
                <button class="btn-logout" onclick="window.location.href='logout.php'">
                    🔓 Déconnexion
                </button>
            </div>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <div class="dashboard-header fade-in">
        <div class="container">
            <h1 class="dashboard-title">Tableau de Bord Entraîneur</h1>
            <p class="dashboard-subtitle">
                Coach <?= htmlspecialchars($user['prenom']) ?> - Spécialité: <?= htmlspecialchars($specialite) ?>
            </p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Stats -->
        <div class="stats-container fade-in">
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-label">Cours aujourd'hui</div>
                <div class="stat-value"><?= $nb_cours_aujourdhui ?></div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon">👥</div>
                <div class="stat-label">Total participants</div>
                <div class="stat-value"><?= $total_participants ?></div>
            </div>
            <div class="stat-card blue">
                <div class="stat-icon">⭐</div>
                <div class="stat-label">Note moyenne</div>
                <div class="stat-value"><?= $note_moyenne ?></div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon">🔥</div>
                <div class="stat-label">Taux de présence</div>
                <div class="stat-value"><?= $taux_presence ?>%</div>
            </div>
        </div>

        <!-- Courses Section -->
        <div class="section-header fade-in">
            <h2 class="section-title">📋 Mes Cours à Venir</h2>
        </div>

        <?php if (!empty($cours)): ?>
        <div class="courses-grid">
            <?php foreach ($cours as $c): 
                $pourcentage_remplissage = $c['capacite'] > 0 ? ($c['nb_inscrits'] / $c['capacite']) * 100 : 0;
                $est_complet = $c['nb_inscrits'] >= $c['capacite'];
            ?>
            <div class="course-card slide-up">
                <div class="course-header">
                    <div class="course-info">
                        <h3 class="course-name">
                            <?= getCategoryIcon($c['categorie']) ?> <?= htmlspecialchars($c['nom_cours']) ?>
                        </h3>
                        <span class="course-type"><?= htmlspecialchars($c['categorie']) ?></span>
                    </div>
                    <span class="course-status <?= $c['statut'] ?>">
                        <?= $c['statut'] === 'en_cours' ? '🟢 En cours' : '⏰ À venir' ?>
                    </span>
                </div>
                
                <div class="course-details">
                    <div class="detail-item">
                        <span class="detail-icon">🕐</span>
                        <div>
                            <div class="detail-label">Horaire</div>
                            <div class="detail-value"><?= date('H:i', strtotime($c['date_heure'])) ?></div>
                        </div>
                    </div>
                    <div class="detail-item">
                        <span class="detail-icon">📍</span>
                        <div>
                            <div class="detail-label">Salle</div>
                            <div class="detail-value"><?= htmlspecialchars($c['salle']) ?></div>
                        </div>
                    </div>
                    <div class="detail-item">
                        <span class="detail-icon">📅</span>
                        <div>
                            <div class="detail-label">Date</div>
                            <div class="detail-value"><?= formatDate($c['date_heure']) ?></div>
                        </div>
                    </div>
                </div>

                <div class="participants-bar">
                    <div class="participants-fill" style="width: <?= min($pourcentage_remplissage, 100) ?>%;"></div>
                </div>
                <p class="participants-text">
                    <span class="participants-count"><?= $c['nb_inscrits'] ?>/<?= $c['capacite'] ?></span> participants inscrits
                    <?php if ($est_complet): ?>
                        <strong style="color: var(--orange);"> • COMPLET</strong>
                    <?php endif; ?>
                </p>

                <button class="btn-details" onclick="voirDetails(<?= $c['id_cours'] ?>)">
                    👁️ Voir les participants
                </button>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state fade-in">
            <i class="fas fa-calendar-times"></i>
            <h3>Aucun cours à venir</h3>
            <p class="text-muted">Vous n'avez pas de cours programmés pour le moment.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2025 FitZone - Votre salle de sport connectée</p>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function voirDetails(idCours) {
            // Redirection vers une page de détails (à créer plus tard)
            window.location.href = 'details_cours.php?id=' + idCours;
        }
    </script>
</body>
</html>