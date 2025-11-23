<?php
session_start();
require_once 'config_bdd.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'membre') {
    header('Location: login.php');
    exit();
}

// Vérifier si un cours a été envoyé
if (!isset($_POST['id_cours'])) {
    header('Location: planning.php');
    exit();
}

$id_cours = $_POST['id_cours'];
$id_membre = $_SESSION['user_id'];

// Vérifier si le membre est déjà inscrit
$stmt = $pdo->prepare("SELECT * FROM Inscription_Cours WHERE id_membre = :id_membre AND id_cours = :id_cours");
$stmt->execute(['id_membre' => $id_membre, 'id_cours' => $id_cours]);
$deja_inscrit = $stmt->fetch();

// Si pas encore inscrit, inscrire le membre
if (!$deja_inscrit) {
    $stmt = $pdo->prepare("INSERT INTO Inscription_Cours (id_membre, id_cours) VALUES (:id_membre, :id_cours)");
    $stmt->execute(['id_membre' => $id_membre, 'id_cours' => $id_cours]);
}

// Récupérer les informations du cours
$stmt = $pdo->prepare("
    SELECT c.nom_cours, c.date_heure, c.salle, c.capacite, e.prenom AS prenom_coach, e.nom AS nom_coach,
    (SELECT COUNT(*) FROM Inscription_Cours ic WHERE ic.id_cours = c.id_cours) AS places_prises
    FROM Cours c
    JOIN Entraineur e ON c.id_entraineur = e.id_entraineur
    WHERE c.id_cours = :id_cours
");
$stmt->execute(['id_cours' => $id_cours]);
$cours = $stmt->fetch(PDO::FETCH_ASSOC);

// Calcul des places restantes
$places_restantes = $cours['capacite'] - $cours['places_prises'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone - Confirmation de Réservation</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* === Ton CSS exact === */
        :root {
            --orange: #F97316;
            --green: #22C55E;
            --dark-gray: #1F2937;
            --light-gray: #F9FAFB;
        }
        * {margin:0;padding:0;box-sizing:border-box;}
        body {font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: var(--light-gray); color: var(--dark-gray); min-height: 100vh;}
        @keyframes fadeIn {from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
        @keyframes slideUp {from{opacity:0;transform:translateY(30px);}to{opacity:1;transform:translateY(0);}}
        @keyframes successPulse {0%,100%{transform:scale(1);}50%{transform:scale(1.05);}}
        .fade-in {animation: fadeIn 0.6s ease-out;}
        .slide-up {animation: slideUp 0.8s ease-out;}
        .navbar {background-color: var(--dark-gray); padding: 1rem 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1);}
        .navbar-brand {color: var(--orange) !important; font-size:1.8rem; font-weight:bold; letter-spacing:1px;}
        .navbar-brand:hover {color: var(--green) !important; transition: color 0.3s ease;}
        .confirmation-container {max-width: 700px; margin: 3rem auto; padding:0 1rem;}
        .booking-card {background:white; border-radius:20px; padding:3rem 2.5rem; box-shadow:0 10px 40px rgba(0,0,0,0.08); animation: slideUp 0.8s ease-out;}
        .booking-header {text-align:center; margin-bottom:2rem;}
        .booking-header h1 {color:var(--orange); font-size:2rem; font-weight:bold; margin-bottom:0.5rem;}
        .booking-header p {color:#6B7280; font-size:1.1rem;}
        .course-details {background:var(--light-gray); border-radius:15px; padding:1.5rem; margin-bottom:2rem; border-left:5px solid var(--orange);}
        .detail-row {display:flex; justify-content:space-between; align-items:center; padding:0.8rem 0; border-bottom:1px solid #E5E7EB;}
        .detail-row:last-child {border-bottom:none;}
        .detail-label {font-weight:600; color:var(--dark-gray); font-size:0.95rem;}
        .detail-value {color:#4B5563; font-weight:500;}
        .course-name {color:var(--orange); font-size:1.3rem; font-weight:bold; margin-bottom:1rem; text-align:center;}
        .btn-confirm {background-color:var(--green); color:white; border:none; padding:1rem 3rem; font-size:1.1rem; font-weight:bold; border-radius:50px; width:100%; transition:all 0.3s ease; cursor:pointer; box-shadow:0 4px 15px rgba(34,197,94,0.3);}
        .btn-confirm:hover {background-color:#16A34A; transform:translateY(-2px); box-shadow:0 6px 20px rgba(34,197,94,0.4);}
        .btn-confirm:active {transform:translateY(0);}
        .success-message {background:linear-gradient(135deg, var(--green), #16A34A); color:white; padding:2rem; border-radius:15px; text-align:center; margin-top:2rem; display:none; animation: fadeIn 0.5s ease-out, successPulse 0.6s ease-out;}
        .success-message.show {display:block;}
        .success-message h2 {font-size:1.8rem; margin-bottom:0.5rem; font-weight:bold;}
        .success-message p {font-size:1.1rem; opacity:0.95;}
        .success-icon {font-size:3rem; margin-bottom:1rem;}
        footer {background-color:var(--dark-gray); color:white; text-align:center; padding:2rem 0; margin-top:4rem;}
        footer p {margin:0; opacity:0.8;}
        @media (max-width:768px){.booking-card{padding:2rem 1.5rem;}.booking-header h1{font-size:1.6rem;}.course-name{font-size:1.1rem;}.btn-confirm{padding:0.9rem 2rem; font-size:1rem;}}
    </style>
</head>
<body>
<nav class="navbar navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="#">💪 FitZone</a>
    </div>
</nav>

<div class="confirmation-container">
    <div class="booking-card fade-in">
        <div class="booking-header">
            <h1>Confirmation de Réservation</h1>
            <p>Vérifiez les détails de votre cours</p>
        </div>

        <div class="course-details">
            <div class="course-name">🔥 <?= htmlspecialchars($cours['nom_cours']) ?></div>

            <div class="detail-row">
                <span class="detail-label">📅 Date</span>
                <span class="detail-value"><?= date('l d F Y', strtotime($cours['date_heure'])) ?></span>
            </div>

            <div class="detail-row">
                <span class="detail-label">🕐 Horaire</span>
                <span class="detail-value"><?= date('H:i', strtotime($cours['date_heure'])) ?></span>
            </div>

            <div class="detail-row">
                <span class="detail-label">👨‍🏫 Coach</span>
                <span class="detail-value"><?= htmlspecialchars($cours['prenom_coach'].' '.$cours['nom_coach']) ?></span>
            </div>

            <div class="detail-row">
                <span class="detail-label">📍 Salle</span>
                <span class="detail-value"><?= htmlspecialchars($cours['salle']) ?></span>
            </div>

            <div class="detail-row">
                <span class="detail-label">👥 Places disponibles</span>
                <span class="detail-value"><?= $places_restantes ?> / <?= $cours['capacite'] ?></span>
            </div>

            <div class="detail-row">
                <span class="detail-label">💳 Tarif</span>
                <span class="detail-value">Inclus dans votre abonnement</span>
            </div>
        </div>

        <button class="btn-confirm" onclick="confirmBooking(); window.location.href='dashboard_membre.php';">
            ✓ Confirmer la réservation
        </button>

        <div class="success-message" id="successMessage">
            <div class="success-icon">🎉</div>
            <h2>Réservation réussie !</h2>
            <p>Votre place est confirmée. Rendez-vous le <?= date('d/m/Y H:i', strtotime($cours['date_heure'])) ?> !</p>
        </div>
    </div>
</div>

<footer>
    <div class="container">
        <p>&copy; 2025 FitZone - Votre salle de sport connectée</p>
    </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
function confirmBooking() {
    const btn = document.querySelector('.btn-confirm');
    const successMsg = document.getElementById('successMessage');
    
    btn.disabled = true;
    btn.innerHTML = '⏳ Confirmation en cours...';
    
    setTimeout(() => {
        successMsg.classList.add('show');
        btn.style.display = 'none';
    }, 1000);
}
</script>
</body>
</html>
