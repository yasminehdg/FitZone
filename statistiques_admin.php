<?php
session_start();
require_once 'config_bdd.php';

// Vérifier que l'utilisateur est connecté ET est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Récupérer infos admin
$stmt = $pdo->prepare("SELECT nom FROM admin WHERE id_admin = :id");
$stmt->execute(['id' => $_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$nom_utilisateur = $user['nom'];

try {
    // 📈 ÉVOLUTION DES INSCRIPTIONS (6 derniers mois)
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(date_inscription, '%Y-%m') as mois,
            DATE_FORMAT(date_inscription, '%b %Y') as mois_affichage,
            COUNT(*) as nb_inscriptions
        FROM membre
        WHERE date_inscription >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY mois, mois_affichage
        ORDER BY mois ASC
    ");
    $evolution_inscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 💰 ÉVOLUTION DES REVENUS (6 derniers mois)
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(date_paiement, '%Y-%m') as mois,
            DATE_FORMAT(date_paiement, '%b %Y') as mois_affichage,
            COALESCE(SUM(montant), 0) as total_revenus
        FROM paiement
        WHERE date_paiement >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY mois, mois_affichage
        ORDER BY mois ASC
    ");
    $evolution_revenus = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 🏆 CLASSEMENT DES COACHS PAR POPULARITÉ
    $stmt = $pdo->query("
        SELECT 
            e.nom, e.prenom, e.specialite,
            COUNT(DISTINCT c.id_cours) as nb_cours_donnes,
            COUNT(ic.id_inscription) as total_participants,
            ROUND(COUNT(ic.id_inscription) / NULLIF(COUNT(DISTINCT c.id_cours), 0), 1) as moyenne_participants
        FROM entraineur e
        LEFT JOIN cours c ON e.id_entraineur = c.id_entraineur
        LEFT JOIN inscription_cours ic ON c.id_cours = ic.id_cours
        GROUP BY e.id_entraineur, e.nom, e.prenom, e.specialite
        HAVING nb_cours_donnes > 0
        ORDER BY total_participants DESC
        LIMIT 5
    ");
    $top_coachs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 🕐 ANALYSE CRÉNEAUX HORAIRES FAVORIS
    $stmt = $pdo->query("
        SELECT 
            HOUR(c.date_heure) as heure,
            COUNT(ic.id_inscription) as nb_reservations
        FROM cours c
        JOIN inscription_cours ic ON c.id_cours = ic.id_cours
        WHERE c.date_heure >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)
        GROUP BY heure
        ORDER BY heure ASC
    ");
    $creneaux_favoris = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Créer un tableau de 24h (0-23)
    $creneaux_chart = array_fill(0, 24, 0);
    foreach($creneaux_favoris as $c) {
        $creneaux_chart[$c['heure']] = $c['nb_reservations'];
    }
    $max_reservations = max($creneaux_chart) ?: 1;
    
    // 📊 RÉPARTITION PAR CATÉGORIE DE COURS
    $stmt = $pdo->query("
        SELECT 
            c.categorie,
            COUNT(ic.id_inscription) as nb_participants,
            COUNT(DISTINCT c.id_cours) as nb_cours
        FROM cours c
        LEFT JOIN inscription_cours ic ON c.id_cours = ic.id_cours
        GROUP BY c.categorie
        ORDER BY nb_participants DESC
    ");
    $repartition_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer total pour les pourcentages
    $total_participants_cat = array_sum(array_column($repartition_categories, 'nb_participants')) ?: 1;
    
    // 🎯 TAUX DE REMPLISSAGE DES COURS
    $stmt = $pdo->query("
        SELECT 
            c.nom_cours,
            c.capacite,
            COUNT(ic.id_inscription) as nb_inscrits,
            ROUND((COUNT(ic.id_inscription) / c.capacite) * 100) as taux_remplissage
        FROM cours c
        LEFT JOIN inscription_cours ic ON c.id_cours = ic.id_cours
        WHERE c.date_heure >= CURDATE()
        GROUP BY c.id_cours, c.nom_cours, c.capacite
        ORDER BY taux_remplissage DESC
        LIMIT 8
    ");
    $taux_remplissage = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 📅 JOURS DE LA SEMAINE LES PLUS ACTIFS
    $stmt = $pdo->query("
        SELECT 
            CASE DAYOFWEEK(c.date_heure)
                WHEN 1 THEN 'Dimanche'
                WHEN 2 THEN 'Lundi'
                WHEN 3 THEN 'Mardi'
                WHEN 4 THEN 'Mercredi'
                WHEN 5 THEN 'Jeudi'
                WHEN 6 THEN 'Vendredi'
                WHEN 7 THEN 'Samedi'
            END as jour_fr,
            DAYOFWEEK(c.date_heure) as jour_num,
            COUNT(ic.id_inscription) as nb_reservations
        FROM cours c
        JOIN inscription_cours ic ON c.id_cours = ic.id_cours
        WHERE c.date_heure >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)
        GROUP BY jour_fr, jour_num
        ORDER BY jour_num
    ");
    $jours_actifs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $max_jour = !empty($jours_actifs) ? max(array_column($jours_actifs, 'nb_reservations')) : 1;
    
    // 💎 ABONNEMENTS : RÉPARTITION ET CHURN
    $stmt = $pdo->query("
        SELECT 
            type,
            COUNT(*) as nb_abonnements,
            SUM(CASE WHEN date_fin >= CURDATE() THEN 1 ELSE 0 END) as actifs,
            SUM(CASE WHEN date_fin < CURDATE() THEN 1 ELSE 0 END) as expires
        FROM abonnement
        GROUP BY type
        ORDER BY nb_abonnements DESC
    ");
    $abonnements_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer le taux de rétention
    $total_abo = array_sum(array_column($abonnements_stats, 'nb_abonnements'));
    $total_actifs = array_sum(array_column($abonnements_stats, 'actifs'));
    $taux_retention = $total_abo > 0 ? round(($total_actifs / $total_abo) * 100) : 0;
    
    // 🔥 INSIGHTS & RECOMMANDATIONS
    $insights = [];
    
    // Insight 1: Meilleure période
    if(!empty($creneaux_favoris)) {
        usort($creneaux_favoris, function($a, $b) {
            return $b['nb_reservations'] - $a['nb_reservations'];
        });
        $heure_peak = $creneaux_favoris[0]['heure'];
        $insights[] = [
            'icon' => '⏰',
            'titre' => 'Heure de pointe',
            'message' => "Les cours de {$heure_peak}h sont les plus demandés ({$creneaux_favoris[0]['nb_reservations']} réservations)",
            'action' => 'Augmenter l\'offre à ce créneau'
        ];
    }
    
    // Insight 2: Coach star
    if(!empty($top_coachs)) {
        $coach_star = $top_coachs[0];
        $insights[] = [
            'icon' => '🌟',
            'titre' => 'Coach star',
            'message' => "{$coach_star['prenom']} {$coach_star['nom']} - {$coach_star['total_participants']} participants",
            'action' => 'Valoriser son expertise'
        ];
    }
    
    // Insight 3: Taux de rétention
    if($taux_retention < 70) {
        $insights[] = [
            'icon' => '⚠️',
            'titre' => 'Taux de rétention faible',
            'message' => "Seulement {$taux_retention}% des abonnements sont actifs",
            'action' => 'Mettre en place des actions de fidélisation'
        ];
    } else {
        $insights[] = [
            'icon' => '✅',
            'titre' => 'Excellente rétention',
            'message' => "{$taux_retention}% de vos membres sont fidèles",
            'action' => 'Continuer sur cette lancée'
        ];
    }
    
    // Insight 4: Catégorie populaire
    if(!empty($repartition_categories)) {
        $cat_pop = $repartition_categories[0];
        $pourcent_cat = round(($cat_pop['nb_participants'] / $total_participants_cat) * 100);
        $insights[] = [
            'icon' => '🔥',
            'titre' => 'Catégorie en vogue',
            'message' => "{$cat_pop['categorie']} représente {$pourcent_cat}% de l'activité",
            'action' => 'Développer cette offre'
        ];
    }
    
} catch(PDOException $e) {
    $error = "Erreur : " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone - Analyses Avancées</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --orange: #F97316;
            --green: #22C55E;
            --blue: #3B82F6;
            --purple: #A855F7;
            --red: #EF4444;
            --dark: #1F2937;
            --light: #F9FAFB;
        }
        * {margin:0;padding:0;box-sizing:border-box;}
        body {font-family:'Segoe UI',sans-serif;background:var(--light);color:var(--dark);}
        
        /* Header */
        .header {
            background:linear-gradient(135deg,var(--orange) 0%,#ea580c 100%);
            color:white;
            padding:2rem 0;
            box-shadow:0 4px 15px rgba(249,115,22,0.3);
            position:relative;
            overflow:hidden;
        }
        .header::before {
            content:'';
            position:absolute;
            top:-50%;
            right:-10%;
            width:500px;
            height:500px;
            background:rgba(255,255,255,0.1);
            border-radius:50%;
        }
        .header h1 {font-size:2.5rem;font-weight:bold;position:relative;z-index:1;}
        
        /* Navigation */
        .top-nav {
            background:white;
            padding:1rem 0;
            box-shadow:0 2px 10px rgba(0,0,0,0.05);
            position:sticky;
            top:0;
            z-index:1000;
        }
        .btn-back {
            background:var(--orange);
            color:white;
            border:none;
            padding:0.5rem 1.5rem;
            border-radius:8px;
            font-weight:600;
            transition:all 0.3s;
            text-decoration:none;
            display:inline-block;
        }
        .btn-back:hover {
            background:#ea580c;
            transform:translateY(-2px);
            color:white;
            box-shadow:0 4px 12px rgba(249,115,22,0.3);
        }
        
        /* Main Content */
        .main-content {padding:3rem 0;}
        
        /* Section Titles */
        .section-title {
            font-size:1.8rem;
            font-weight:bold;
            color:var(--dark);
            margin-bottom:2rem;
            display:flex;
            align-items:center;
            gap:0.5rem;
        }
        .section-title i {color:var(--orange);}
        
        /* Insights Cards */
        .insights-grid {
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(280px,1fr));
            gap:1.5rem;
            margin-bottom:3rem;
        }
        .insight-card {
            background:white;
            padding:1.5rem;
            border-radius:12px;
            box-shadow:0 4px 15px rgba(0,0,0,0.08);
            border-left:4px solid var(--orange);
            transition:all 0.3s;
        }
        .insight-card:hover {
            transform:translateY(-5px);
            box-shadow:0 8px 25px rgba(0,0,0,0.12);
        }
        .insight-icon {font-size:2rem;margin-bottom:0.5rem;}
        .insight-title {font-weight:bold;color:var(--dark);margin-bottom:0.3rem;}
        .insight-message {color:#6B7280;font-size:0.95rem;margin-bottom:0.5rem;}
        .insight-action {
            background:rgba(249,115,22,0.1);
            color:var(--orange);
            padding:0.4rem 0.8rem;
            border-radius:6px;
            font-size:0.85rem;
            font-weight:600;
            display:inline-block;
        }
        
        /* Chart Cards */
        .chart-card {
            background:white;
            border-radius:12px;
            padding:2rem;
            box-shadow:0 4px 15px rgba(0,0,0,0.08);
            margin-bottom:2rem;
        }
        .chart-header {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:1.5rem;
            border-bottom:2px solid var(--light);
            padding-bottom:1rem;
        }
        .chart-title {font-size:1.3rem;font-weight:bold;color:var(--dark);margin:0;}
        
        /* Line Chart Evolution */
        .line-chart {
            position:relative;
            height:250px;
            display:flex;
            align-items:flex-end;
            gap:1rem;
            padding:1rem 0;
        }
        .line-bar {
            flex:1;
            background:linear-gradient(180deg,var(--orange),#ea580c);
            border-radius:8px 8px 0 0;
            position:relative;
            transition:all 0.3s;
            cursor:pointer;
            min-height:10px;
        }
        .line-bar:hover {
            opacity:0.8;
            transform:translateY(-5px);
        }
        .line-bar-label {
            position:absolute;
            bottom:-35px;
            left:50%;
            transform:translateX(-50%);
            font-size:0.75rem;
            color:#6B7280;
            white-space:nowrap;
        }
        .line-bar-value {
            position:absolute;
            top:-25px;
            left:50%;
            transform:translateX(-50%);
            font-weight:bold;
            color:var(--orange);
            font-size:0.9rem;
        }
        
        /* Horizontal Bar Chart */
        .h-bar-chart {padding:1rem 0;}
        .h-bar-item {margin-bottom:1.5rem;}
        .h-bar-header {
            display:flex;
            justify-content:space-between;
            margin-bottom:0.5rem;
        }
        .h-bar-label {font-weight:600;color:var(--dark);}
        .h-bar-value {font-weight:bold;color:var(--orange);}
        .h-bar-container {
            height:35px;
            background:var(--light);
            border-radius:20px;
            overflow:hidden;
            position:relative;
        }
        .h-bar-fill {
            height:100%;
            background:linear-gradient(90deg,var(--orange),var(--green));
            border-radius:20px;
            transition:width 1s ease;
            display:flex;
            align-items:center;
            padding:0 1rem;
            color:white;
            font-weight:bold;
            font-size:0.85rem;
        }
        
        /* Circular Progress */
        .circular-progress {
            display:flex;
            justify-content:space-around;
            flex-wrap:wrap;
            gap:2rem;
            padding:2rem 0;
        }
        .circular-item {text-align:center;}
        .circular-chart {
            width:150px;
            height:150px;
            margin:0 auto 1rem;
            position:relative;
        }
        .circular-chart svg {
            transform:rotate(-90deg);
        }
        .circular-bg {
            fill:none;
            stroke:var(--light);
            stroke-width:8;
        }
        .circular-progress-bar {
            fill:none;
            stroke:var(--orange);
            stroke-width:8;
            stroke-linecap:round;
            transition:stroke-dashoffset 1s ease;
        }
        .circular-text {
            position:absolute;
            top:50%;
            left:50%;
            transform:translate(-50%,-50%);
            font-size:2rem;
            font-weight:bold;
            color:var(--orange);
        }
        .circular-label {
            font-weight:600;
            color:var(--dark);
            margin-bottom:0.3rem;
        }
        .circular-sublabel {
            color:#6B7280;
            font-size:0.9rem;
        }
        
        /* Heatmap */
        .heatmap {
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(80px,1fr));
            gap:0.5rem;
            padding:1rem;
        }
        .heatmap-cell {
            aspect-ratio:1;
            border-radius:8px;
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;
            transition:all 0.3s;
            cursor:pointer;
        }
        .heatmap-cell:hover {
            transform:scale(1.1);
            z-index:10;
        }
        .heatmap-hour {font-size:0.8rem;font-weight:600;}
        .heatmap-count {font-size:0.75rem;opacity:0.8;}
        
        /* Table moderne */
        .modern-table {
            width:100%;
            border-collapse:separate;
            border-spacing:0 0.5rem;
        }
        .modern-table thead th {
            background:var(--light);
            color:var(--dark);
            font-weight:bold;
            padding:1rem;
            text-align:left;
            border:none;
        }
        .modern-table tbody tr {
            background:white;
            transition:all 0.3s;
        }
        .modern-table tbody tr:hover {
            transform:translateX(5px);
            box-shadow:0 4px 15px rgba(0,0,0,0.08);
        }
        .modern-table tbody td {
            padding:1rem;
            border:none;
        }
        .coach-avatar {
            width:40px;
            height:40px;
            border-radius:50%;
            background:linear-gradient(135deg,var(--orange),var(--green));
            display:flex;
            align-items:center;
            justify-content:center;
            color:white;
            font-weight:bold;
            margin-right:0.5rem;
        }
        .coach-info {
            display:flex;
            align-items:center;
        }
        
        .empty-state {
            text-align:center;
            padding:3rem;
            color:#6B7280;
        }
        .empty-state i {
            font-size:4rem;
            margin-bottom:1rem;
            opacity:0.3;
        }
        
        @media (max-width:768px){
            .header h1{font-size:1.8rem;}
            .insights-grid{grid-template-columns:1fr;}
            .heatmap{grid-template-columns:repeat(4,1fr);}
        }
    </style>
</head>
<body>
    <!-- Top Navigation -->
    <div class="top-nav">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0" style="color:var(--orange);font-weight:bold;">
                    <i class="fas fa-chart-line"></i> Analyses Avancées
                </h5>
                <a href="dashboard_admin.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Retour Dashboard
                </a>
            </div>
        </div>
    </div>

    <!-- Header -->
    <header class="header">
        <div class="container text-center">
            <h1><i class="fas fa-brain"></i> Intelligence Business FitZone</h1>
            <p style="font-size:1.1rem;opacity:0.95;">Analyses prédictives et insights stratégiques</p>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            
            <!-- 💡 INSIGHTS SECTION -->
            <h2 class="section-title"><i class="fas fa-lightbulb"></i> Insights Clés & Recommandations</h2>
            <?php if(!empty($insights)): ?>
            <div class="insights-grid">
                <?php foreach($insights as $insight): ?>
                <div class="insight-card">
                    <div class="insight-icon"><?= $insight['icon'] ?></div>
                    <div class="insight-title"><?= $insight['titre'] ?></div>
                    <div class="insight-message"><?= $insight['message'] ?></div>
                    <div class="insight-action"><?= $insight['action'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-chart-line"></i>
                    <p>Pas encore assez de données pour générer des insights.</p>
                </div>
            <?php endif; ?>

            <!-- 📈 ÉVOLUTION INSCRIPTIONS -->
            <?php if(!empty($evolution_inscriptions)): ?>
            <div class="chart-card">
                <div class="chart-header">
                    <h3 class="chart-title"><i class="fas fa-chart-line"></i> Évolution des Inscriptions (6 mois)</h3>
                </div>
                <div class="line-chart" style="min-height:300px;">
                    <?php 
                    $max_inscriptions = max(array_column($evolution_inscriptions, 'nb_inscriptions')) ?: 1;
                    foreach($evolution_inscriptions as $data): 
                        $height_percent = ($data['nb_inscriptions'] / $max_inscriptions) * 100;
                    ?>
                        <div class="line-bar" style="height:<?= max($height_percent, 5) ?>%;">
                            <span class="line-bar-value"><?= $data['nb_inscriptions'] ?></span>
                            <span class="line-bar-label"><?= $data['mois_affichage'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 💰 ÉVOLUTION REVENUS -->
            <?php if(!empty($evolution_revenus)): ?>
            <div class="chart-card">
                <div class="chart-header">
                    <h3 class="chart-title"><i class="fas fa-euro-sign"></i> Évolution des Revenus (6 mois)</h3>
                </div>
                <div class="line-chart" style="min-height:300px;">
                    <?php 
                    $max_revenus = max(array_column($evolution_revenus, 'total_revenus')) ?: 1;
                    foreach($evolution_revenus as $data): 
                        $height_percent = ($data['total_revenus'] / $max_revenus) * 100;
                    ?>
                        <div class="line-bar" style="height:<?= max($height_percent, 5) ?>%;background:linear-gradient(180deg,var(--green),#16a34a);">
                            <span class="line-bar-value" style="color:var(--green);"><?= number_format($data['total_revenus'], 0) ?>€</span>
                            <span class="line-bar-label"><?= $data['mois_affichage'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 🏆 TOP COACHS -->
            <?php if(!empty($top_coachs)): ?>
            <div class="chart-card">
                <div class="chart-header">
                    <h3 class="chart-title"><i class="fas fa-trophy"></i> Top 5 Coachs par Popularité</h3>
                </div>
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Coach</th>
                            <th>Spécialité</th>
                            <th>Cours donnés</th>
                            <th>Total participants</th>
                            <th>Moy. par cours</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($top_coachs as $coach): ?>
                        <tr>
                            <td>
                                <div class="coach-info">
                                    <div class="coach-avatar"><?= strtoupper(substr($coach['prenom'], 0, 1)) ?></div>
                                    <strong><?= htmlspecialchars($coach['prenom'].' '.$coach['nom']) ?></strong>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($coach['specialite']) ?></td>
                            <td><span style="color:var(--blue);font-weight:600;"><?= $coach['nb_cours_donnes'] ?></span></td>
                            <td><span style="color:var(--green);font-weight:600;"><?= $coach['total_participants'] ?></span></td>
                            <td><span style="color:var(--orange);font-weight:600;"><?= $coach['moyenne_participants'] ?: '0' ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- 🕐 HEATMAP CRÉNEAUX HORAIRES -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3 class="chart-title"><i class="fas fa-fire"></i> Créneaux Horaires les Plus Demandés</h3>
                </div>
                <div class="heatmap">
                    <?php 
                    for($h = 6; $h <= 22; $h++): 
                        $intensity = $max_reservations > 0 ? $creneaux_chart[$h] / $max_reservations : 0;
                        $color_r = 249;
                        $color_g = 115 + (82 * (1 - $intensity));
                        $color_b = 22 + (228 * (1 - $intensity));
                        $bg_color = "rgb({$color_r}, {$color_g}, {$color_b})";
                        $text_color = $intensity > 0.5 ? 'white' : 'var(--dark)';
                    ?>
                        <div class="heatmap-cell" style="background:<?= $bg_color ?>;color:<?= $text_color ?>;" title="<?= $creneaux_chart[$h] ?> réservations">
                            <div class="heatmap-hour"><?= $h ?>h</div>
                            <div class="heatmap-count"><?= $creneaux_chart[$h] ?></div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- 📊