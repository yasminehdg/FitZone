<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone - Votre Salle de Sport Connectée</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {--orange:#F97316;--vert:#22C55E;--gris-fonce:#1F2937;--gris-clair:#F9FAFB;}
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;color:var(--gris-fonce);overflow-x:hidden;}
        
        /* Hero Section */
        .hero{background:linear-gradient(135deg,var(--orange),#FB923C);color:white;padding:120px 0;text-align:center;position:relative;overflow:hidden;}
        .hero::before{content:'';position:absolute;width:600px;height:600px;background:rgba(255,255,255,0.1);border-radius:50%;top:-250px;right:-250px;animation:float 6s ease-in-out infinite;}
        .hero::after{content:'';position:absolute;width:400px;height:400px;background:rgba(255,255,255,0.08);border-radius:50%;bottom:-150px;left:-150px;animation:float 8s ease-in-out infinite reverse;}
        @keyframes float{0%,100%{transform:translateY(0);}50%{transform:translateY(-20px);}}
        .hero h1{font-size:64px;font-weight:800;margin-bottom:20px;animation:fadeIn 1s;position:relative;z-index:1;}
        .hero p{font-size:22px;margin-bottom:40px;opacity:0.95;animation:fadeIn 1.2s;position:relative;z-index:1;}
        .btn-hero{background:white;color:var(--orange);border:none;padding:18px 45px;border-radius:50px;font-weight:700;font-size:18px;margin:10px;transition:all 0.3s;animation:fadeIn 1.4s;box-shadow:0 8px 25px rgba(0,0,0,0.15);position:relative;z-index:1;}
        .btn-hero:hover{background:var(--vert);color:white;transform:translateY(-5px);box-shadow:0 12px 35px rgba(34,197,94,0.3);}
        
        /* Features */
        .features{padding:100px 0;background:var(--gris-clair);}
        .section-title{text-align:center;font-size:48px;font-weight:800;margin-bottom:20px;color:var(--gris-fonce);}
        .section-subtitle{text-align:center;font-size:20px;color:#6B7280;margin-bottom:60px;}
        .feature-card{background:white;padding:40px;border-radius:20px;box-shadow:0 5px 20px rgba(0,0,0,0.08);margin:20px 0;text-align:center;transition:all 0.4s;height:100%;}
        .feature-card:hover{transform:translateY(-15px);box-shadow:0 20px 50px rgba(0,0,0,0.15);}
        .feature-icon{font-size:70px;margin-bottom:25px;display:inline-block;animation:bounce 2s infinite;}
        @keyframes bounce{0%,100%{transform:translateY(0);}50%{transform:translateY(-10px);}}
        .feature-title{font-size:26px;font-weight:700;color:var(--orange);margin-bottom:15px;}
        .feature-text{font-size:16px;color:#6B7280;line-height:1.6;}
        
        /* Stats */
        .stats{background:linear-gradient(135deg,var(--gris-fonce),#374151);color:white;padding:80px 0;}
        .stat-item{text-align:center;margin:20px 0;}
        .stat-number{font-size:56px;font-weight:800;margin-bottom:10px;color:var(--vert);}
        .stat-label{font-size:18px;opacity:0.9;}
        
        /* CTA */
        .cta{background:linear-gradient(135deg,var(--orange),#FB923C);color:white;padding:100px 0;text-align:center;position:relative;overflow:hidden;}
        .cta::before{content:'💪';position:absolute;font-size:300px;opacity:0.1;top:-80px;right:-80px;animation:rotate 20s linear infinite;}
        @keyframes rotate{from{transform:rotate(0deg);}to{transform:rotate(360deg);}}
        .cta h2{font-size:48px;font-weight:800;margin-bottom:20px;position:relative;z-index:1;}
        .cta p{font-size:22px;margin-bottom:40px;opacity:0.95;position:relative;z-index:1;}
        
        /* Footer */
        footer{background:var(--gris-fonce);color:white;padding:50px 0;text-align:center;}
        footer p{margin:5px 0;opacity:0.8;}
        
        @keyframes fadeIn{from{opacity:0;transform:translateY(30px);}to{opacity:1;transform:translateY(0);}}
        @media (max-width:768px){
            .hero h1{font-size:40px;}
            .hero p{font-size:18px;}
            .section-title{font-size:36px;}
            .stat-number{font-size:42px;}
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>💪 Bienvenue chez FitZone</h1>
            <p>Votre salle de sport connectée nouvelle génération</p>
            <button class="btn-hero" onclick="window.location.href='inscription.php'">🎯 Inscription Gratuite</button>
            <button class="btn-hero" onclick="window.location.href='login.php'">🔓 Connexion</button>
        </div>
    </section>

    <!-- Features -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">Pourquoi choisir FitZone ?</h2>
            <p class="section-subtitle">Des services premium pour atteindre vos objectifs</p>
            <div class="row">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">📅</div>
                        <div class="feature-title">Réservation en ligne</div>
                        <p class="feature-text">Réservez vos cours en quelques clics depuis chez vous, 24h/24</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">🏋️</div>
                        <div class="feature-title">Coachs certifiés</div>
                        <p class="feature-text">Des professionnels diplômés pour vous accompagner et vous motiver</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">📊</div>
                        <div class="feature-title">Suivi personnalisé</div>
                        <p class="feature-text">Suivez vos progrès en temps réel et atteignez vos objectifs</p>
                    </div>
                </div>
            </div>
            <div class="row mt-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">🔥</div>
                        <div class="feature-title">Cours variés</div>
                        <p class="feature-text">Yoga, CrossFit, Cardio, Musculation et bien plus encore</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">💳</div>
                        <div class="feature-title">Tarifs flexibles</div>
                        <p class="feature-text">Des abonnements adaptés à tous les budgets et besoins</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">🏆</div>
                        <div class="feature-title">Équipements modernes</div>
                        <p class="feature-text">Matériel professionnel et installations haut de gamme</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats -->
    <section class="stats">
        <div class="container">
            <div class="row">
                <div class="col-md-3">
                    <div class="stat-item">
                        <div class="stat-number">1000+</div>
                        <div class="stat-label">Membres actifs</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item">
                        <div class="stat-number">50+</div>
                        <div class="stat-label">Cours par semaine</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item">
                        <div class="stat-number">15</div>
                        <div class="stat-label">Coachs certifiés</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item">
                        <div class="stat-number">98%</div>
                        <div class="stat-label">Satisfaction client</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta">
        <div class="container">
            <h2>Prêt à transformer votre vie ?</h2>
            <p>Rejoignez des milliers de membres satisfaits dès aujourd'hui</p>
            <button class="btn-hero" onclick="window.location.href='inscription.php'">🚀 Commencer maintenant</button>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p style="font-size:24px;font-weight:700;margin-bottom:15px;">💪 FitZone</p>
            <p>&copy; 2025 FitZone - Tous droits réservés</p>
            <p style="margin-top:15px;">
                <a href="login.php" style="color:var(--vert);text-decoration:none;margin:0 10px;">Connexion</a> • 
                <a href="inscription.php" style="color:var(--vert);text-decoration:none;margin:0 10px;">Inscription</a>
            </p>
        </div>
    </footer>
</body>
</html>