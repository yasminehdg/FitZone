<?php
session_start();
require_once 'config_bdd.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'membre') {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// ════════════════════════════════════════════════
// TRAITER LE PAIEMENT QUAND LE FORMULAIRE EST SOUMIS (VERSION CORRIGÉE)
// ════════════════════════════════════════════════
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'payer') {
    $plan = $_POST['plan'];
    $methode = $_POST['methode'];
    
    // ✅ CORRECTION 3 : Recalcul du prix côté serveur (sécurité)
    $tarifs = [
        '1 mois' => 49.90,
        '3 mois' => 129.90,
        '6 mois' => 239.90
    ];
    
    // Vérifier que le plan existe
    if (!isset($tarifs[$plan])) {
        error_log("Plan invalide tenté : " . $plan);
        die("Plan d'abonnement invalide");
    }
    
    $montant = $tarifs[$plan]; // Prix calculé côté serveur, pas du client !
    
    // Récupérer les infos de carte (juste pour la simulation)
    $carte_numero = $_POST['carte_numero'] ?? '';
    $carte_nom = $_POST['carte_nom'] ?? '';
    
    try {
        // Calculer la date de fin selon le plan choisi
        $duree_mois = 1;
        if ($plan === '3 mois') {
            $duree_mois = 3;
        } elseif ($plan === '6 mois') {
            $duree_mois = 6;
        }
        
        $date_debut = date('Y-m-d');
        $date_fin = date('Y-m-d', strtotime("+$duree_mois months"));
        
        // Insérer l'abonnement dans la base de données
        $stmt = $pdo->prepare("INSERT INTO Abonnement (id_membre, type, prix, date_debut, date_fin) VALUES (:id_membre, :type, :prix, :date_debut, :date_fin)");
        $stmt->execute([
            'id_membre' => $user_id,
            'type' => $plan,
            'prix' => $montant,
            'date_debut' => $date_debut,
            'date_fin' => $date_fin
        ]);
        
        // Récupérer l'ID de l'abonnement créé
        $id_abonnement = $pdo->lastInsertId();
        
        // Enregistrer dans la table Paiement
        if ($pdo->query("SHOW TABLES LIKE 'Paiement'")->rowCount() > 0) {
            $stmt = $pdo->prepare("INSERT INTO Paiement (id_membre, id_abonnement, montant, date_paiement) VALUES (:id_membre, :id_abonnement, :montant, NOW())");
            $stmt->execute([
                'id_membre' => $user_id,
                'id_abonnement' => $id_abonnement,
                'montant' => $montant
            ]);
        }
        
        // Rediriger vers le dashboard avec un message de succès
        $_SESSION['payment_success'] = true;
        $_SESSION['payment_plan'] = $plan;
        $_SESSION['payment_methode'] = $methode;
        header('Location: dashboard_membre.php');
        exit();
        
    } catch (PDOException $e) {
        // ✅ CORRECTION 2 : Message générique
        error_log("Erreur paiement : " . $e->getMessage());
        $error_message = "Une erreur s'est produite lors du paiement. Veuillez réessayer.";
    }
}

// Récupérer les infos du membre
$stmt = $pdo->prepare("SELECT nom, prenom FROM Membre WHERE id_membre = :id");
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$user_nom = $user['prenom'] . ' ' . $user['nom'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone - Paiement d'Abonnement</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --orange: #F97316;
            --green: #22C55E;
            --dark-gray: #1F2937;
            --light-gray: #F9FAFB;
        }

        * {margin: 0;padding: 0;box-sizing: border-box;}

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-gray);
            color: var(--dark-gray);
            min-height: 100vh;
        }

        /* Animations */
        @keyframes fadeIn {from {opacity: 0;transform: translateY(20px);} to {opacity: 1;transform: translateY(0);}}
        @keyframes slideUp {from {opacity: 0;transform: translateY(30px);} to {opacity: 1;transform: translateY(0);}}
        @keyframes pulse {
            0%, 100% {transform: scale(1);box-shadow: 0 4px 20px rgba(249, 115, 22, 0.3);}
            50% {transform: scale(1.05);box-shadow: 0 6px 30px rgba(249, 115, 22, 0.5);}
        }

        .fade-in {animation: fadeIn 0.6s ease-out;}
        .slide-up {animation: slideUp 0.8s ease-out;}

        /* Header */
        .navbar {background-color: var(--dark-gray);padding: 1rem 0;box-shadow: 0 2px 10px rgba(0,0,0,0.1);}
        .navbar-brand {color: var(--orange) !important;font-size: 1.8rem;font-weight: bold;letter-spacing: 1px;}
        .navbar-brand:hover {color: var(--green) !important;transition: color 0.3s ease;}

        /* Main Container */
        .payment-container {max-width: 900px;margin: 3rem auto;padding: 0 1rem;}

        /* Card */
        .payment-card {background: white;border-radius: 20px;padding: 3rem 2.5rem;box-shadow: 0 10px 40px rgba(0,0,0,0.08);animation: slideUp 0.8s ease-out;}

        .payment-header {text-align: center;margin-bottom: 3rem;}
        .payment-header h1 {color: var(--orange);font-size: 2.2rem;font-weight: bold;margin-bottom: 0.5rem;}
        .payment-header p {color: #6B7280;font-size: 1.1rem;}

        /* Section Titles */
        .section-title {color: var(--dark-gray);font-size: 1.3rem;font-weight: bold;margin-bottom: 1.5rem;padding-bottom: 0.5rem;border-bottom: 3px solid var(--orange);display: inline-block;}

        /* Subscription Plans */
        .plans-grid {display: grid;grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));gap: 1.5rem;margin-bottom: 3rem;}

        .plan-card {background: var(--light-gray);border: 3px solid transparent;border-radius: 15px;padding: 2rem 1.5rem;cursor: pointer;transition: all 0.3s ease;text-align: center;position: relative;}
        .plan-card:hover {transform: translateY(-5px);box-shadow: 0 8px 25px rgba(0,0,0,0.1);}
        .plan-card.selected {border-color: var(--orange);background: linear-gradient(135deg, rgba(249, 115, 22, 0.05), rgba(34, 197, 94, 0.05));box-shadow: 0 8px 25px rgba(249, 115, 22, 0.2);}

        .plan-badge {position: absolute;top: -12px;right: 20px;background: var(--green);color: white;padding: 0.3rem 1rem;border-radius: 20px;font-size: 0.8rem;font-weight: bold;}
        .plan-duration {font-size: 1.5rem;font-weight: bold;color: var(--dark-gray);margin-bottom: 0.5rem;}
        .plan-price {font-size: 2.5rem;font-weight: bold;color: var(--orange);margin-bottom: 0.5rem;}
        .plan-price-unit {font-size: 1rem;color: #6B7280;}
        .plan-savings {color: var(--green);font-weight: 600;font-size: 0.95rem;margin-top: 0.5rem;}
        .plan-features {list-style: none;padding: 0;margin-top: 1rem;}
        .plan-features li {padding: 0.4rem 0;color: #4B5563;font-size: 0.9rem;}

        /* Payment Methods */
        .payment-methods {margin-bottom: 3rem;}
        .method-grid {display: grid;grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));gap: 1rem;}
        .method-card {background: var(--light-gray);border: 3px solid transparent;border-radius: 12px;padding: 1.5rem;cursor: pointer;transition: all 0.3s ease;text-align: center;}
        .method-card:hover {transform: translateY(-3px);box-shadow: 0 5px 20px rgba(0,0,0,0.08);}
        .method-card.selected {border-color: var(--green);background: linear-gradient(135deg, rgba(34, 197, 94, 0.05), rgba(249, 115, 22, 0.05));}
        .method-icon {font-size: 2.5rem;margin-bottom: 0.5rem;}
        .method-name {font-weight: 600;color: var(--dark-gray);}

        /* Formulaire de carte bancaire */
        .card-form {
            display: none;
            background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
            border-radius: 15px;
            padding: 2rem;
            margin-top: 2rem;
            border: 2px solid var(--green);
            animation: slideUp 0.5s ease-out;
        }
        
        .card-form.show {
            display: block;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            font-weight: 600;
            color: var(--dark-gray);
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #D1D5DB;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--orange);
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
        }

        .card-visual {
            background: linear-gradient(135deg, var(--orange), #ea580c);
            border-radius: 15px;
            padding: 20px;
            color: white;
            margin-bottom: 20px;
            min-height: 180px;
            position: relative;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        .card-chip {
            width: 50px;
            height: 40px;
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .card-number-display {
            font-size: 24px;
            letter-spacing: 4px;
            margin-bottom: 20px;
            font-family: 'Courier New', monospace;
        }

        .card-info-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .card-holder {
            font-size: 14px;
            opacity: 0.8;
        }

        .card-expiry {
            font-size: 16px;
        }

        .row-2cols {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1rem;
        }

        /* Summary */
        .payment-summary {background: linear-gradient(135deg, var(--light-gray), #E5E7EB);border-radius: 15px;padding: 2rem;margin-bottom: 2rem;border-left: 5px solid var(--orange);}
        .summary-row {display: flex;justify-content: space-between;padding: 0.8rem 0;color: var(--dark-gray);}
        .summary-row.total {border-top: 2px solid #D1D5DB;margin-top: 0.5rem;padding-top: 1rem;font-size: 1.3rem;font-weight: bold;}
        .summary-row.total .amount {color: var(--orange);}

        /* Pay Button */
        .btn-pay {background: linear-gradient(135deg, var(--orange), #EA580C);color: white;border: none;padding: 1.2rem 3rem;font-size: 1.2rem;font-weight: bold;border-radius: 50px;width: 100%;transition: all 0.3s ease;cursor: pointer;box-shadow: 0 4px 20px rgba(249, 115, 22, 0.3);}
        .btn-pay:hover:not(:disabled) {animation: pulse 1s infinite;}
        .btn-pay:active {transform: scale(0.98);}
        .btn-pay:disabled {background: #D1D5DB;cursor: not-allowed;animation: none;}

        /* Security Badge */
        .security-info {text-align: center;margin-top: 1.5rem;color: #6B7280;font-size: 0.9rem;}
        .security-info span {color: var(--green);font-weight: 600;}

        /* Footer */
        footer {background-color: var(--dark-gray);color: white;text-align: center;padding: 2rem 0;margin-top: 4rem;}
        footer p {margin: 0;opacity: 0.8;}

        /* Error Message */
        .error-message {
            background: #FEE2E2;
            border-left: 4px solid #EF4444;
            color: #991B1B;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .payment-card {padding: 2rem 1.5rem;}
            .payment-header h1 {font-size: 1.8rem;}
            .plans-grid, .method-grid {grid-template-columns: 1fr;}
            .btn-pay {padding: 1rem 2rem;font-size: 1.1rem;}
            .row-2cols {grid-template-columns: 1fr;}
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard_membre.php">💪 FitZone</a>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="payment-container">
        <div class="payment-card fade-in">
            <div class="payment-header">
                <h1>🎯 Choisissez Votre Abonnement</h1>
                <p>Démarrez votre transformation dès aujourd'hui</p>
            </div>

            <?php if(isset($error_message)): ?>
                <div class="error-message">
                    ❌ <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>

            <!-- Formulaire de paiement -->
            <form id="paymentForm" method="POST">
                <input type="hidden" name="action" value="payer">
                <input type="hidden" name="plan" id="hiddenPlan">
                <input type="hidden" name="methode" id="hiddenMethode">

                <!-- Subscription Plans -->
                <section class="mb-5">
                    <h2 class="section-title">📅 Durée d'abonnement</h2>
                    <div class="plans-grid">
                        <div class="plan-card" onclick="selectPlan(this, '1 mois', 49.90)">
                            <div class="plan-duration">1 Mois</div>
                            <div class="plan-price">49,90€<span class="plan-price-unit">/mois</span></div>
                            <ul class="plan-features">
                                <li>✓ Accès illimité</li>
                                <li>✓ Tous les cours collectifs</li>
                                <li>✓ Espace cardio & musculation</li>
                            </ul>
                        </div>

                        <div class="plan-card" onclick="selectPlan(this, '3 mois', 129.90)">
                            <span class="plan-badge">Populaire</span>
                            <div class="plan-duration">3 Mois</div>
                            <div class="plan-price">129,90€<span class="plan-price-unit">/total</span></div>
                            <div class="plan-savings">💰 Économisez 20€</div>
                            <ul class="plan-features">
                                <li>✓ Accès illimité</li>
                                <li>✓ Tous les cours collectifs</li>
                                <li>✓ 1 séance coaching offerte</li>
                                <li>✓ Programme personnalisé</li>
                            </ul>
                        </div>

                        <div class="plan-card" onclick="selectPlan(this, '6 mois', 239.90)">
                            <span class="plan-badge" style="background: var(--orange);">Meilleure offre</span>
                            <div class="plan-duration">6 Mois</div>
                            <div class="plan-price">239,90€<span class="plan-price-unit">/total</span></div>
                            <div class="plan-savings">💰 Économisez 60€</div>
                            <ul class="plan-features">
                                <li>✓ Accès illimité</li>
                                <li>✓ Tous les cours collectifs</li>
                                <li>✓ 3 séances coaching offertes</li>
                                <li>✓ Programme personnalisé</li>
                                <li>✓ Suivi nutritionnel inclus</li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- Payment Methods -->
                <section class="payment-methods">
                    <h2 class="section-title">💳 Mode de paiement</h2>
                    <div class="method-grid">
                        <div class="method-card" onclick="selectMethod(this, 'Carte bancaire')">
                            <div class="method-icon">💳</div>
                            <div class="method-name">Carte bancaire</div>
                        </div>
                        <div class="method-card" onclick="selectMethod(this, 'PayPal')">
                            <div class="method-icon">🅿️</div>
                            <div class="method-name">PayPal</div>
                        </div>
                        <div class="method-card" onclick="selectMethod(this, 'Apple Pay')">
                            <div class="method-icon">🍎</div>
                            <div class="method-name">Apple Pay</div>
                        </div>
                        <div class="method-card" onclick="selectMethod(this, 'Google Pay')">
                            <div class="method-icon">🔵</div>
                            <div class="method-name">Google Pay</div>
                        </div>
                    </div>
                </section>

                <!-- Formulaire de carte bancaire (apparaît quand on sélectionne Carte bancaire) -->
                <div class="card-form" id="cardForm">
                    <h3 style="color: var(--orange); margin-bottom: 1.5rem;">💳 Informations de paiement</h3>
                    
                    <!-- Carte visuelle -->
                    <div class="card-visual">
                        <div class="card-chip"></div>
                        <div class="card-number-display" id="cardNumberDisplay">•••• •••• •••• ••••</div>
                        <div class="card-info-row">
                            <div>
                                <div class="card-holder" style="font-size: 11px; opacity: 0.7;">TITULAIRE</div>
                                <div id="cardHolderDisplay" style="font-size: 16px;">VOTRE NOM</div>
                            </div>
                            <div>
                                <div class="card-holder" style="font-size: 11px; opacity: 0.7;">EXPIRE</div>
                                <div class="card-expiry" id="cardExpiryDisplay">MM/AA</div>
                            </div>
                        </div>
                    </div>

                    <!-- Champs du formulaire -->
                    <div class="form-group">
                        <label class="form-label">Numéro de carte</label>
                        <input type="text" name="carte_numero" class="form-input" placeholder="1234 5678 9012 3456" maxlength="19" id="cardNumber" oninput="formatCardNumber(this)" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nom sur la carte</label>
                        <input type="text" name="carte_nom" class="form-input" placeholder="Jean Dupont" id="cardHolder" oninput="updateCardHolder(this)" required>
                    </div>

                    <div class="row-2cols">
                        <div class="form-group">
                            <label class="form-label">Date d'expiration</label>
                            <input type="text" class="form-input" placeholder="MM/AA" maxlength="5" id="cardExpiry" oninput="formatExpiry(this)" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">CVV</label>
                            <input type="text" class="form-input" placeholder="123" maxlength="3" pattern="[0-9]{3}" required>
                        </div>
                    </div>
                </div>

                <!-- Payment Summary -->
                <div class="payment-summary">
                    <div class="summary-row">
                        <span>Abonnement sélectionné :</span>
                        <span id="selectedPlan">-</span>
                    </div>
                    <div class="summary-row">
                        <span>Mode de paiement :</span>
                        <span id="selectedMethod">-</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total à payer :</span>
                        <span class="amount" id="totalAmount">0,00€</span>
                    </div>
                </div>

                <!-- Pay Button -->
                <button type="button" class="btn-pay" id="payBtn" onclick="processPayment()" disabled>
                    🔒 Payer maintenant
                </button>
            </form>

            <div class="security-info">
                🔒 Paiement <span>100% sécurisé</span> - Vos données sont protégées
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2025 FitZone - Votre salle de sport connectée</p>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedPlanData = null;
        let selectedMethodData = null;

        function selectPlan(element, planName, price) {
            document.querySelectorAll('.plan-card').forEach(card => {
                card.classList.remove('selected');
            });
            element.classList.add('selected');
            
            selectedPlanData = { name: planName, price: price };
            document.getElementById('selectedPlan').textContent = planName;
            document.getElementById('totalAmount').textContent = price.toFixed(2).replace('.', ',') + '€';
            
            // Mettre à jour les champs cachés
            document.getElementById('hiddenPlan').value = planName;
            
            updatePayButton();
        }

        function selectMethod(element, methodName) {
            document.querySelectorAll('.method-card').forEach(card => {
                card.classList.remove('selected');
            });
            element.classList.add('selected');
            
            selectedMethodData = methodName;
            document.getElementById('selectedMethod').textContent = methodName;
            
            // Mettre à jour le champ caché
            document.getElementById('hiddenMethode').value = methodName;
            
            // Afficher le formulaire de carte uniquement si "Carte bancaire" est sélectionnée
            const cardForm = document.getElementById('cardForm');
            if (methodName === 'Carte bancaire') {
                cardForm.classList.add('show');
            } else {
                cardForm.classList.remove('show');
            }
            
            updatePayButton();
        }

        function updatePayButton() {
            const payBtn = document.getElementById('payBtn');
            if (selectedPlanData && selectedMethodData) {
                payBtn.disabled = false;
            } else {
                payBtn.disabled = true;
            }
        }

        function processPayment() {
            const payBtn = document.getElementById('payBtn');
            payBtn.disabled = true;
            payBtn.innerHTML = '⏳ Traitement en cours...';
            
            // Simuler un délai de traitement puis soumettre le formulaire
            setTimeout(() => {
                document.getElementById('paymentForm').submit();
            }, 1500);
        }

        // Formater le numéro de carte
        function formatCardNumber(input) {
            let value = input.value.replace(/\s/g, '');
            let formattedValue = value.match(/.{1,4}/g)?.join(' ') || value;
            input.value = formattedValue;
            
            // Afficher sur la carte visuelle
            document.getElementById('cardNumberDisplay').textContent = formattedValue || '•••• •••• •••• ••••';
        }

        // Mettre à jour le nom sur la carte
        function updateCardHolder(input) {
            document.getElementById('cardHolderDisplay').textContent = input.value.toUpperCase() || 'VOTRE NOM';
        }

        // Formater la date d'expiration
        function formatExpiry(input) {
            let value = input.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.slice(0, 2) + '/' + value.slice(2, 4);
            }
            input.value = value;
            
            // Afficher sur la carte visuelle
            document.getElementById('cardExpiryDisplay').textContent = value || 'MM/AA';
        }
    </script>
</body>
</html>