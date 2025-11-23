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

// Message de succès/erreur
$message = isset($_SESSION['message']) ? $_SESSION['message'] : '';
$message_type = isset($_SESSION['message_type']) ? $_SESSION['message_type'] : '';
unset($_SESSION['message'], $_SESSION['message_type']);

// 📊 STATISTIQUES DYNAMIQUES
try {
    // Nombre de membres actifs
    $stmt = $pdo->query("SELECT COUNT(*) FROM membre");
    $nb_membres = $stmt->fetchColumn();
    
    // Nombre d'entraîneurs
    $stmt = $pdo->query("SELECT COUNT(*) FROM entraineur");
    $nb_entraineurs = $stmt->fetchColumn();
    
    // Nombre de cours cette semaine
    $stmt = $pdo->query("SELECT COUNT(*) FROM cours WHERE YEARWEEK(date_heure, 1) = YEARWEEK(CURDATE(), 1)");
    $nb_cours_semaine = $stmt->fetchColumn();
    
    // Revenus du mois (paiements du mois en cours)
    $stmt = $pdo->query("SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE MONTH(date_paiement) = MONTH(CURDATE()) AND YEAR(date_paiement) = YEAR(CURDATE())");
    $revenus_mois = $stmt->fetchColumn();
    
    // Nouveaux membres ce mois
    $stmt = $pdo->query("SELECT COUNT(*) FROM membre WHERE MONTH(date_inscription) = MONTH(CURDATE()) AND YEAR(date_inscription) = YEAR(CURDATE())");
    $nouveaux_membres = $stmt->fetchColumn();
    
    // Abonnements actifs (date_fin >= aujourd'hui)
    $stmt = $pdo->query("SELECT COUNT(*) FROM abonnement WHERE date_fin >= CURDATE()");
    $abonnements_actifs = $stmt->fetchColumn();
    
    // Récupérer tous les membres avec leur abonnement
    $stmt = $pdo->query("
        SELECT m.*, 
               a.type AS type_abonnement, 
               a.date_fin AS date_fin_abonnement,
               CASE WHEN a.date_fin >= CURDATE() THEN 'Actif' ELSE 'Expiré' END AS statut_abonnement
        FROM membre m
        LEFT JOIN abonnement a ON m.id_membre = a.id_membre
        ORDER BY m.id_membre DESC
    ");
    $membres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer tous les entraîneurs avec nombre de cours
    $stmt = $pdo->query("
        SELECT e.*, COUNT(c.id_cours) AS nb_cours
        FROM entraineur e
        LEFT JOIN cours c ON e.id_entraineur = c.id_entraineur
        GROUP BY e.id_entraineur
        ORDER BY e.id_entraineur DESC
    ");
    $entraineurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer tous les cours avec entraîneur et inscriptions
    $stmt = $pdo->query("
        SELECT c.*, 
               e.nom AS nom_entraineur, 
               e.prenom AS prenom_entraineur,
               COUNT(ic.id_inscription) AS nb_inscrits
        FROM cours c
        LEFT JOIN entraineur e ON c.id_entraineur = e.id_entraineur
        LEFT JOIN inscription_cours ic ON c.id_cours = ic.id_cours
        GROUP BY c.id_cours
        ORDER BY c.date_heure DESC
    ");
    $cours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer tous les paiements récents
    $stmt = $pdo->query("
        SELECT p.*, m.nom, m.prenom, a.type AS type_abonnement
        FROM paiement p
        JOIN membre m ON p.id_membre = m.id_membre
        JOIN abonnement a ON p.id_abonnement = a.id_abonnement
        ORDER BY p.date_paiement DESC
        LIMIT 20
    ");
    $paiements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Liste des entraîneurs pour le select
    $stmt = $pdo->query("SELECT id_entraineur, nom, prenom FROM entraineur ORDER BY nom");
    $liste_entraineurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Erreur : " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone - Dashboard Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --orange: #F97316;
            --green: #22C55E;
            --blue: #3B82F6;
            --red: #EF4444;
            --dark-gray: #1F2937;
            --light-gray: #F9FAFB;
        }
        * {margin:0;padding:0;box-sizing:border-box;}
        body {font-family:'Segoe UI',sans-serif;background-color:var(--light-gray);color:var(--dark-gray);}
        @keyframes fadeIn {from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
        @keyframes slideIn {from{opacity:0;transform:translateX(-20px);}to{opacity:1;transform:translateX(0);}}
        .fade-in {animation:fadeIn 0.6s ease-out forwards;}
        .slide-in {animation:slideIn 0.4s ease-out forwards;}
        
        /* SIDEBAR */
        .sidebar {background:linear-gradient(180deg,var(--orange) 0%,#ea580c 100%);min-height:100vh;position:fixed;width:250px;color:white;box-shadow:2px 0 10px rgba(0,0,0,0.1);z-index:1000;}
        .sidebar .logo {padding:2rem 1.5rem;font-size:1.8rem;font-weight:bold;border-bottom:1px solid rgba(255,255,255,0.2);}
        .sidebar .nav-link {color:white;padding:1rem 1.5rem;display:flex;align-items:center;gap:1rem;transition:all 0.3s ease;border-left:4px solid transparent;text-decoration:none;}
        .sidebar .nav-link:hover,.sidebar .nav-link.active {background-color:rgba(255,255,255,0.15);border-left-color:white;}
        .sidebar .nav-link i {font-size:1.2rem;width:25px;}
        
        /* MAIN CONTENT */
        .main-content {margin-left:250px;padding:2rem;}
        .top-bar {background:white;padding:1.5rem;border-radius:10px;margin-bottom:2rem;box-shadow:0 2px 10px rgba(0,0,0,0.05);display:flex;justify-content:space-between;align-items:center;}
        .top-bar h1 {color:var(--orange);font-weight:bold;margin:0;font-size:1.8rem;}
        
        /* BUTTONS TOP BAR */
        .btn-stats {
            background:linear-gradient(135deg,var(--blue),#2563eb);
            color:white;
            border:none;
            padding:0.6rem 1.5rem;
            border-radius:8px;
            font-weight:700;
            transition:all 0.3s ease;
            margin-right:0.5rem;
            text-decoration:none;
            display:inline-flex;
            align-items:center;
            gap:0.5rem;
        }
        .btn-stats:hover {
            background:linear-gradient(135deg,#2563eb,#1d4ed8);
            transform:translateY(-2px);
            box-shadow:0 4px 12px rgba(59,130,246,0.4);
            color:white;
        }
        
        /* ALERT MESSAGE */
        .alert-custom {position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;animation:slideIn 0.3s ease-out;}
        
        /* STATS CARDS */
        .stats-grid {display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1.5rem;margin-bottom:2rem;}
        .stat-card {background:white;padding:1.5rem;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.05);display:flex;align-items:center;gap:1rem;transition:transform 0.3s ease,box-shadow 0.3s ease;}
        .stat-card:hover {transform:translateY(-5px);box-shadow:0 5px 20px rgba(249,115,22,0.2);}
        .stat-icon {width:60px;height:60px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;}
        .stat-icon.orange {background:rgba(249,115,22,0.1);color:var(--orange);}
        .stat-icon.green {background:rgba(34,197,94,0.1);color:var(--green);}
        .stat-icon.blue {background:rgba(59,130,246,0.1);color:var(--blue);}
        .stat-icon.red {background:rgba(239,68,68,0.1);color:var(--red);}
        .stat-info h3 {font-size:1.8rem;font-weight:bold;color:var(--dark-gray);margin:0;}
        .stat-info p {color:#6B7280;margin:0;font-size:0.9rem;}
        
        /* SECTION CARDS */
        .section-card {background:white;border-radius:10px;padding:2rem;margin-bottom:2rem;box-shadow:0 2px 10px rgba(0,0,0,0.05);}
        .section-card h2 {color:var(--orange);font-weight:bold;margin-bottom:1.5rem;display:flex;align-items:center;gap:0.5rem;font-size:1.5rem;}
        
        /* TABLES */
        .table-custom {background:white;}
        .table-custom thead {background-color:var(--orange);color:white;}
        .table-custom tbody tr {transition:background-color 0.2s ease;}
        .table-custom tbody tr:hover {background-color:rgba(249,115,22,0.05);}
        
        /* BUTTONS */
        .btn-orange {background-color:var(--orange);color:white;border:none;padding:0.5rem 1.2rem;border-radius:5px;transition:all 0.3s ease;}
        .btn-orange:hover {background-color:#ea580c;transform:translateY(-2px);box-shadow:0 4px 12px rgba(249,115,22,0.3);color:white;}
        .btn-green {background-color:var(--green);color:white;border:none;padding:0.5rem 1.2rem;border-radius:5px;transition:all 0.3s ease;}
        .btn-green:hover {background-color:#16a34a;transform:translateY(-2px);box-shadow:0 4px 12px rgba(34,197,94,0.3);color:white;}
        .btn-blue {background-color:var(--blue);color:white;border:none;padding:0.5rem 1.2rem;border-radius:5px;transition:all 0.3s ease;}
        .btn-blue:hover {background-color:#2563eb;transform:translateY(-2px);box-shadow:0 4px 12px rgba(59,130,246,0.3);color:white;}
        .btn-red {background-color:var(--red);color:white;border:none;padding:0.5rem 1.2rem;border-radius:5px;transition:all 0.3s ease;}
        .btn-red:hover {background-color:#dc2626;transform:translateY(-2px);box-shadow:0 4px 12px rgba(239,68,68,0.3);color:white;}
        .btn-gray {background-color:#6B7280;color:white;border:none;padding:0.5rem 1.2rem;border-radius:8px;transition:all 0.3s ease;}
        .btn-gray:hover {background-color:#4B5563;transform:translateY(-2px);box-shadow:0 4px 12px rgba(107,114,128,0.3);color:white;}
        .btn-sm {padding:0.3rem 0.8rem;font-size:0.85rem;}
        
        /* BADGES */
        .badge-success {background-color:var(--green);padding:0.4rem 0.8rem;border-radius:5px;font-size:0.85rem;}
        .badge-danger {background-color:var(--red);padding:0.4rem 0.8rem;border-radius:5px;font-size:0.85rem;}
        .badge-warning {background-color:#F59E0B;padding:0.4rem 0.8rem;border-radius:5px;font-size:0.85rem;}
        
        /* RESPONSIVE */
        @media (max-width:768px){
            .sidebar{width:70px;}
            .sidebar .logo,.sidebar .nav-link span{display:none;}
            .main-content{margin-left:70px;}
            .stats-grid{grid-template-columns:1fr;}
            .top-bar{flex-direction:column;gap:1rem;}
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="logo"><i class="fas fa-dumbbell"></i> FitZone</div>
        <nav class="nav flex-column">
            <a class="nav-link active" href="#dashboard"><i class="fas fa-chart-line"></i><span>Dashboard</span></a>
            <a class="nav-link" href="#membres"><i class="fas fa-users"></i><span>Membres</span></a>
            <a class="nav-link" href="#entraineurs"><i class="fas fa-user-tie"></i><span>Entraîneurs</span></a>
            <a class="nav-link" href="#cours"><i class="fas fa-calendar-alt"></i><span>Cours</span></a>
            <a class="nav-link" href="#paiements"><i class="fas fa-euro-sign"></i><span>Paiements</span></a>
        </nav>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <!-- TOP BAR -->
        <div class="top-bar fade-in">
            <h1><i class="fas fa-tachometer-alt"></i> Dashboard Admin</h1>
            <div class="d-flex align-items-center">
                <span class="me-3">👋 Bonjour, <strong><?= htmlspecialchars($nom_utilisateur) ?></strong></span>
                <a href="statistiques_admin.php" class="btn-stats">
                    <i class="fas fa-chart-pie"></i> Statistiques Avancées
                </a>
                <a href="logout.php" class="btn btn-gray"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </div>

        <!-- MESSAGE ALERT -->
        <?php if($message): ?>
        <div class="alert alert-<?= $message_type ?> alert-dismissible fade show alert-custom" role="alert">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- STATISTICS -->
        <div class="stats-grid fade-in">
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fas fa-users"></i></div>
                <div class="stat-info">
                    <h3><?= $nb_membres ?></h3>
                    <p>Membres inscrits</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-user-plus"></i></div>
                <div class="stat-info">
                    <h3><?= $nouveaux_membres ?></h3>
                    <p>Nouveaux ce mois</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-running"></i></div>
                <div class="stat-info">
                    <h3><?= $nb_cours_semaine ?></h3>
                    <p>Cours cette semaine</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fas fa-euro-sign"></i></div>
                <div class="stat-info">
                    <h3><?= number_format($revenus_mois, 2) ?> €</h3>
                    <p>Revenus du mois</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-user-tie"></i></div>
                <div class="stat-info">
                    <h3><?= $nb_entraineurs ?></h3>
                    <p>Entraîneurs</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <h3><?= $abonnements_actifs ?></h3>
                    <p>Abonnements actifs</p>
                </div>
            </div>
        </div>

        <!-- SECTION MEMBRES -->
        <div class="section-card fade-in" id="membres">
            <h2><i class="fas fa-users"></i> Gestion des Membres</h2>
            <button class="btn btn-orange mb-3" data-bs-toggle="modal" data-bs-target="#addMemberModal">
                <i class="fas fa-plus"></i> Ajouter un membre
            </button>
            <div class="table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Email</th>
                            <th>Date inscription</th>
                            <th>Abonnement</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($membres) > 0): ?>
                            <?php foreach($membres as $membre): ?>
                            <tr>
                                <td>#<?= $membre['id_membre'] ?></td>
                                <td><?= htmlspecialchars($membre['nom']) ?></td>
                                <td><?= htmlspecialchars($membre['prenom']) ?></td>
                                <td><?= htmlspecialchars($membre['email']) ?></td>
                                <td><?= date('d/m/Y', strtotime($membre['date_inscription'])) ?></td>
                                <td><?= $membre['type_abonnement'] ? htmlspecialchars($membre['type_abonnement']) : '<span class="text-muted">Aucun</span>' ?></td>
                                <td>
                                    <?php if($membre['statut_abonnement'] === 'Actif'): ?>
                                        <span class="badge badge-success">Actif</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Expiré</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-blue btn-sm edit-membre" data-id="<?= $membre['id_membre'] ?>"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-red btn-sm delete-membre" data-id="<?= $membre['id_membre'] ?>"><i class="fas fa-trash"></i></button>
                                    <button class="btn btn-green btn-sm" data-bs-toggle="modal" data-bs-target="#createAbonnementModal" onclick="setMembreId(<?= $membre['id_membre'] ?>)"><i class="fas fa-plus"></i> Abo</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" class="text-center">Aucun membre inscrit</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SECTION ENTRAINEURS -->
        <div class="section-card fade-in" id="entraineurs">
            <h2><i class="fas fa-user-tie"></i> Gestion des Entraîneurs</h2>
            <button class="btn btn-orange mb-3" data-bs-toggle="modal" data-bs-target="#addTrainerModal">
                <i class="fas fa-plus"></i> Ajouter un entraîneur
            </button>
            <div class="table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Email</th>
                            <th>Spécialité</th>
                            <th>Nb Cours</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($entraineurs) > 0): ?>
                            <?php foreach($entraineurs as $entraineur): ?>
                            <tr>
                                <td>#<?= $entraineur['id_entraineur'] ?></td>
                                <td><?= htmlspecialchars($entraineur['nom']) ?></td>
                                <td><?= htmlspecialchars($entraineur['prenom']) ?></td>
                                <td><?= htmlspecialchars($entraineur['email']) ?></td>
                                <td><?= htmlspecialchars($entraineur['specialite']) ?></td>
                                <td><span class="badge badge-success"><?= $entraineur['nb_cours'] ?></span></td>
                                <td>
                                    <button class="btn btn-blue btn-sm edit-entraineur" data-id="<?= $entraineur['id_entraineur'] ?>"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-red btn-sm delete-entraineur" data-id="<?= $entraineur['id_entraineur'] ?>"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center">Aucun entraîneur inscrit</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SECTION COURS -->
        <div class="section-card fade-in" id="cours">
            <h2><i class="fas fa-calendar-alt"></i> Gestion des Cours</h2>
            <button class="btn btn-orange mb-3" data-bs-toggle="modal" data-bs-target="#addCoursModal">
                <i class="fas fa-plus"></i> Créer un cours
            </button>
            <div class="table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Date/Heure</th>
                            <th>Entraîneur</th>
                            <th>Catégorie</th>
                            <th>Salle</th>
                            <th>Inscrits</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($cours) > 0): ?>
                            <?php foreach($cours as $c): ?>
                            <tr>
                                <td>#<?= $c['id_cours'] ?></td>
                                <td><?= htmlspecialchars($c['nom_cours']) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($c['date_heure'])) ?></td>
                                <td><?= htmlspecialchars($c['nom_entraineur'].' '.$c['prenom_entraineur']) ?></td>
                                <td><?= htmlspecialchars($c['categorie']) ?></td>
                                <td><?= htmlspecialchars($c['salle']) ?></td>
                                <td><span class="badge badge-warning"><?= $c['nb_inscrits'] ?> / <?= $c['places_totales'] ?></span></td>
                                <td>
                                    <button class="btn btn-blue btn-sm edit-cours" data-id="<?= $c['id_cours'] ?>"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-red btn-sm delete-cours" data-id="<?= $c['id_cours'] ?>"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" class="text-center">Aucun cours créé</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SECTION PAIEMENTS -->
        <div class="section-card fade-in" id="paiements">
            <h2><i class="fas fa-euro-sign"></i> Historique des Paiements</h2>
            <div class="table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Membre</th>
                            <th>Type Abonnement</th>
                            <th>Montant</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($paiements) > 0): ?>
                            <?php foreach($paiements as $p): ?>
                            <tr>
                                <td>#<?= $p['id_paiement'] ?></td>
                                <td><?= htmlspecialchars($p['nom'].' '.$p['prenom']) ?></td>
                                <td><?= htmlspecialchars($p['type_abonnement']) ?></td>
                                <td><strong><?= number_format($p['montant'], 2) ?> €</strong></td>
                                <td><?= date('d/m/Y', strtotime($p['date_paiement'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center">Aucun paiement enregistré</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODALS (je garde seulement les déclarations, pas de changements) -->
    
    <!-- Modal Ajouter Membre -->
    <div class="modal fade" id="addMemberModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter un membre</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="api/ajouter_membre_admin.php" method="POST">
                        <div class="mb-3">
                            <label>Nom *</label>
                            <input type="text" class="form-control" name="nom" required>
                        </div>
                        <div class="mb-3">
                            <label>Prénom *</label>
                            <input type="text" class="form-control" name="prenom" required>
                        </div>
                        <div class="mb-3">
                            <label>Email *</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label>Mot de passe *</label>
                            <input type="password" class="form-control" name="password" required minlength="6">
                        </div>
                        <button type="submit" class="btn btn-orange">Ajouter</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Modifier Membre -->
    <div class="modal fade" id="editMemberModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier un membre</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="api/modifier_membre_admin.php" method="POST">
                        <input type="hidden" name="id_membre" id="edit_membre_id">
                        <div class="mb-3">
                            <label>Nom *</label>
                            <input type="text" class="form-control" name="nom" id="edit_membre_nom" required>
                        </div>
                        <div class="mb-3">
                            <label>Prénom *</label>
                            <input type="text" class="form-control" name="prenom" id="edit_membre_prenom" required>
                        </div>
                        <div class="mb-3">
                            <label>Email *</label>
                            <input type="email" class="form-control" name="email" id="edit_membre_email" required>
                        </div>
                        <div class="mb-3">
                            <label>Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                            <input type="password" class="form-control" name="password" minlength="6">
                        </div>
                        <button type="submit" class="btn btn-blue">Modifier</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ajouter Entraîneur -->
    <div class="modal fade" id="addTrainerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter un entraîneur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="api/ajouter_entraineur_admin.php" method="POST">
                        <div class="mb-3">
                            <label>Nom *</label>
                            <input type="text" class="form-control" name="nom" required>
                        </div>
                        <div class="mb-3">
                            <label>Prénom *</label>
                            <input type="text" class="form-control" name="prenom" required>
                        </div>
                        <div class="mb-3">
                            <label>Email *</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label>Spécialité *</label>
                            <input type="text" class="form-control" name="specialite" placeholder="Ex: Yoga, CrossFit, Musculation" required>
                        </div>
                        <div class="mb-3">
                            <label>Mot de passe *</label>
                            <input type="password" class="form-control" name="password" required minlength="6">
                        </div>
                        <button type="submit" class="btn btn-orange">Ajouter</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Modifier Entraîneur -->
    <div class="modal fade" id="editTrainerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier un entraîneur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="api/modifier_entraineur_admin.php" method="POST">
                        <input type="hidden" name="id_entraineur" id="edit_entraineur_id">
                        <div class="mb-3">
                            <label>Nom *</label>
                            <input type="text" class="form-control" name="nom" id="edit_entraineur_nom" required>
                        </div>
                        <div class="mb-3">
                            <label>Prénom *</label>
                            <input type="text" class="form-control" name="prenom" id="edit_entraineur_prenom" required>
                        </div>
                        <div class="mb-3">
                            <label>Email *</label>
                            <input type="email" class="form-control" name="email" id="edit_entraineur_email" required>
                        </div>
                        <div class="mb-3">
                            <label>Spécialité *</label>
                            <input type="text" class="form-control" name="specialite" id="edit_entraineur_specialite" required>
                        </div>
                        <div class="mb-3">
                            <label>Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                            <input type="password" class="form-control" name="password" minlength="6">
                        </div>
                        <button type="submit" class="btn btn-blue">Modifier</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Créer Cours -->
    <div class="modal fade" id="addCoursModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Créer un cours</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="api/ajouter_cours_admin.php" method="POST">
                        <div class="mb-3">
                            <label>Nom du cours *</label>
                            <input type="text" class="form-control" name="nom_cours" placeholder="Ex: Yoga du matin" required>
                        </div>
                        <div class="mb-3">
                            <label>Date et heure *</label>
                            <input type="datetime-local" class="form-control" name="date_heure" required>
                        </div>
                        <div class="mb-3">
                            <label>Entraîneur *</label>
                            <select class="form-control" name="id_entraineur" required>
                                <option value="">-- Sélectionner --</option>
                                <?php foreach($liste_entraineurs as $e): ?>
                                    <option value="<?= $e['id_entraineur'] ?>"><?= htmlspecialchars($e['nom'].' '.$e['prenom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Catégorie *</label>
                            <input type="text" class="form-control" name="categorie" placeholder="Ex: Yoga, CrossFit" required>
                        </div>
                        <div class="mb-3">
                            <label>Salle *</label>
                            <input type="text" class="form-control" name="salle" placeholder="Ex: Salle A" required>
                        </div>
                        <div class="mb-3">
                            <label>Capacité maximale *</label>
                            <input type="number" class="form-control" name="capacite" value="10" min="1" required>
                        </div>
                        <button type="submit" class="btn btn-orange">Créer le cours</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Modifier Cours -->
    <div class="modal fade" id="editCoursModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier un cours</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="api/modifier_cours_admin.php" method="POST">
                        <input type="hidden" name="id_cours" id="edit_cours_id">
                        <div class="mb-3">
                            <label>Nom du cours *</label>
                            <input type="text" class="form-control" name="nom_cours" id="edit_cours_nom" required>
                        </div>
                        <div class="mb-3">
                            <label>Date et heure *</label>
                            <input type="datetime-local" class="form-control" name="date_heure" id="edit_cours_date" required>
                        </div>
                        <div class="mb-3">
                            <label>Entraîneur *</label>
                            <select class="form-control" name="id_entraineur" id="edit_cours_entraineur" required>
                                <option value="">-- Sélectionner --</option>
                                <?php foreach($liste_entraineurs as $e): ?>
                                    <option value="<?= $e['id_entraineur'] ?>"><?= htmlspecialchars($e['nom'].' '.$e['prenom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Catégorie *</label>
                            <input type="text" class="form-control" name="categorie" id="edit_cours_categorie" required>
                        </div>
                        <div class="mb-3">
                            <label>Salle *</label>
                            <input type="text" class="form-control" name="salle" id="edit_cours_salle" required>
                        </div>
                        <div class="mb-3">
                            <label>Capacité maximale *</label>
                            <input type="number" class="form-control" name="capacite" id="edit_cours_capacite" min="1" required>
                        </div>
                        <button type="submit" class="btn btn-blue">Modifier</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Créer Abonnement -->
    <div class="modal fade" id="createAbonnementModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Créer un abonnement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="api/creer_abonnement_admin.php" method="POST">
                        <input type="hidden" name="id_membre" id="abonnement_membre_id">
                        <div class="mb-3">
                            <label>Type d'abonnement *</label>
                            <select class="form-control" name="type" required>
                                <option value="Mensuel">Mensuel</option>
                                <option value="Trimestriel">Trimestriel</option>
                                <option value="Annuel">Annuel</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Prix *</label>
                            <input type="number" step="0.01" class="form-control" name="prix" placeholder="Ex: 29.99" required>
                        </div>
                        <div class="mb-3">
                            <label>Date de début *</label>
                            <input type="date" class="form-control" name="date_debut" required>
                        </div>
                        <div class="mb-3">
                            <label>Date de fin *</label>
                            <input type="date" class="form-control" name="date_fin" required>
                        </div>
                        <button type="submit" class="btn btn-green">Créer l'abonnement</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navigation smooth scroll
        document.querySelectorAll('.sidebar .nav-link').forEach(link => {
            link.addEventListener('click', function(e) {
                const target = this.getAttribute('href');
                if(target.startsWith('#')) {
                    e.preventDefault();
                    document.querySelectorAll('.sidebar .nav-link').forEach(l => l.classList.remove('active'));
                    this.classList.add('active');
                    if(target !== '#dashboard') {
                        document.querySelector(target).scrollIntoView({behavior: 'smooth'});
                    } else {
                        window.scrollTo({top: 0, behavior: 'smooth'});
                    }
                }
            });
        });

        // Supprimer membre
        document.querySelectorAll('.delete-membre').forEach(btn => {
            btn.addEventListener('click', function() {
                if(confirm('⚠️ Êtes-vous sûr de vouloir supprimer ce membre ? Cette action est irréversible.')) {
                    const id = this.dataset.id;
                    window.location.href = 'api/supprimer_membre_admin.php?id=' + id;
                }
            });
        });

        // Modifier membre
        document.querySelectorAll('.edit-membre').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                fetch('api/get_membre_details.php?id=' + id)
                    .then(res => res.json())
                    .then(data => {
                        document.getElementById('edit_membre_id').value = data.id_membre;
                        document.getElementById('edit_membre_nom').value = data.nom;
                        document.getElementById('edit_membre_prenom').value = data.prenom;
                        document.getElementById('edit_membre_email').value = data.email;
                        new bootstrap.Modal(document.getElementById('editMemberModal')).show();
                    });
            });
        });

        // Supprimer entraîneur
        document.querySelectorAll('.delete-entraineur').forEach(btn => {
            btn.addEventListener('click', function() {
                if(confirm('⚠️ Êtes-vous sûr de vouloir supprimer cet entraîneur ? Cette action est irréversible.')) {
                    const id = this.dataset.id;
                    window.location.href = 'api/supprimer_entraineur_admin.php?id=' + id;
                }
            });
        });

        // Modifier entraîneur
        document.querySelectorAll('.edit-entraineur').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                fetch('api/get_entraineur_details.php?id=' + id)
                    .then(res => res.json())
                    .then(data => {
                        document.getElementById('edit_entraineur_id').value = data.id_entraineur;
                        document.getElementById('edit_entraineur_nom').value = data.nom;
                        document.getElementById('edit_entraineur_prenom').value = data.prenom;
                        document.getElementById('edit_entraineur_email').value = data.email;
                        document.getElementById('edit_entraineur_specialite').value = data.specialite;
                        new bootstrap.Modal(document.getElementById('editTrainerModal')).show();
                    });
            });
        });

        // Supprimer cours
        document.querySelectorAll('.delete-cours').forEach(btn => {
            btn.addEventListener('click', function() {
                if(confirm('⚠️ Êtes-vous sûr de vouloir supprimer ce cours ? Cette action est irréversible.')) {
                    const id = this.dataset.id;
                    window.location.href = 'api/supprimer_cours_admin.php?id=' + id;
                }
            });
        });

        // Modifier cours
        document.querySelectorAll('.edit-cours').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                fetch('api/get_cours_details.php?id=' + id)
                    .then(res => res.json())
                    .then(data => {
                        document.getElementById('edit_cours_id').value = data.id_cours;
                        document.getElementById('edit_cours_nom').value = data.nom_cours;
                        document.getElementById('edit_cours_date').value = data.date_heure.replace(' ', 'T');
                        document.getElementById('edit_cours_entraineur').value = data.id_entraineur;
                        document.getElementById('edit_cours_categorie').value = data.categorie;
                        document.getElementById('edit_cours_salle').value = data.salle;
                        document.getElementById('edit_cours_capacite').value = data.capacite;
                        new bootstrap.Modal(document.getElementById('editCoursModal')).show();
                    });
            });
        });

        // Set membre ID pour créer abonnement
        function setMembreId(id) {
            document.getElementById('abonnement_membre_id').value = id;
        }

        // Auto-hide alert après 5 secondes
        setTimeout(() => {
            const alert = document.querySelector('.alert-custom');
            if(alert) {
                alert.classList.remove('show');
                setTimeout(() => alert.remove(), 150);
            }
        }, 5000);
    </script>
</body>
</html>