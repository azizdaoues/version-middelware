<!DOCTYPE html>
<html>
<head>
    <title>Inscription Réussie ! - Laravel Multi-Tenant</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body { 
            font-family: 'Segoe UI', sans-serif; 
            background: url('/hero-bg.webp') center/cover no-repeat; 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
        }
        
        .main-container {
            width: 100%;
            max-width: 800px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 10px;
            position: relative;
        }

        /* Logo en haut à gauche */
        .cokitana-header-logo {
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            padding: 15px 20px;
            border-bottom-right-radius: 16px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
        }
        
        .cokitana-header-logo img {
            width: 40px;
            height: auto;
            display: block;
        }
        
        .cokitana-header-logo span {
            font-size: 1.5rem;
            font-weight: 700;
            color: #222;
            letter-spacing: 1px;
            margin-left: 10px;
        }

        /* Animation du check */
        .check-container {
            position: relative;
            width: 110px;
            height: 110px;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #34D399, #10B981);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: scaleIn 0.8s ease-out;
        }

        .check-mark {
            width: 60px;
            height: 30px;
            border: 4px solid white;
            border-top: none;
            border-right: none;
            transform: rotate(-45deg);
            animation: checkDraw 0.8s ease-out 0.3s both;
        }

        @keyframes scaleIn {
            0% { transform: scale(0); opacity: 0; }
            50% { transform: scale(1.1); opacity: 1; }
            100% { transform: scale(1); opacity: 1; }
        }

        @keyframes checkDraw {
            0% { width: 0; height: 0; }
            50% { width: 60px; height: 0; }
            100% { width: 60px; height: 30px; }
        }

        /* Conteneur principal pour le contenu centré */
        .content-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 23px 30px;
            text-align: center;
            border: 1px solid #e9ecef;
            width: 100%;
            max-width: 700px;
            animation: fadeInUp 0.8s ease-out 0.5s both;
        }

        h1 { 
            color: #333; 
            font-size: 2.5rem; 
            margin-bottom: 15px; 
            font-weight: 600;
            line-height: 1.2;
        }

        .subtitle {
            color: #666; 
            font-size: 1.3rem; 
            margin-bottom: 30px;
            line-height: 1.4;
        }

        @keyframes fadeInUp {
            0% { opacity: 0; transform: translateY(30px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        /* Résumé rapide */
        .quick-summary {
            background: linear-gradient(135deg, #e8f5e8, #d4edda);
            border-radius: 12px;
            padding: 25px;
            margin: 25px 0;
            border: 1px solid #c3e6cb;
        }

        .quick-summary h3 {
            color: #155724;
            margin-bottom: 20px;
            font-size: 1.4rem;
        }

        .summary-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            list-style: none;
        }

        .summary-list li {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 1rem;
            color: #155724;
            padding: 10px;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 8px;
        }

        .summary-list li::before {
            content: "✅";
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        /* Message email */
        .email-message {
            margin: 25px 0;
            padding: 25px;
            background: rgba(255, 255, 255, 0.97);
            border-radius: 16px;
            border: 2px solid #007bff;
            font-size: 1.1rem;
            color: #222;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
        }

        .email-message .emoji {
            font-size: 2rem;
            margin-bottom: 10px;
            display: block;
        }

        .email-message strong {
            color: #007bff;
        }

        .password-warning {
            background: rgba(255, 243, 205, 0.97);
            border: 2px solid #ffeaa7;
            color: #856404;
            padding: 15px 20px;
            border-radius: 8px;
            margin: 20px 0;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Boutons */
        .button-group {
            margin-top: 30px;
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: nowrap;
        }

        .btn {
            display: inline-block;
            padding: 18px 35px;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 600;
            min-width: 220px;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            background: #5a6268;
            box-shadow: 0 8px 20px rgba(108, 117, 125, 0.4);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .main-container {
                padding: 15px;
                min-height: 100vh;
            }
            
            .content-container {
                padding: 30px 20px;
                border-radius: 16px;
            }
            
            h1 {
                font-size: 2.2rem;
            }
            
            .subtitle {
                font-size: 1.2rem;
            }
            
            .quick-summary {
                padding: 20px;
            }
            
            .summary-list {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .summary-list li {
                font-size: 0.95rem;
                padding: 12px;
            }
            
            .email-message {
                padding: 20px;
                font-size: 1rem;
            }
            
            .button-group {
                flex-direction: column;
                align-items: center;
                gap: 15px;
                flex-wrap: nowrap;
            }
            
            .btn {
                min-width: 100%;
                max-width: 300px;
                padding: 16px 30px;
            }
            
            .cokitana-header-logo {
                padding: 10px 15px;
            }
            
            .cokitana-header-logo img {
                width: 32px;
            }
            
            .cokitana-header-logo span {
                font-size: 1.2rem;
                margin-left: 8px;
            }
        }

        @media (max-width: 480px) {
            .main-container {
                padding: 10px;
            }
            
            .content-container {
                padding: 25px 15px;
            }
            
            h1 {
                font-size: 1.9rem;
                margin-bottom: 10px;
            }
            
            .subtitle {
                font-size: 1.1rem;
                margin-bottom: 20px;
            }
            
            .check-container {
                width: 100px;
                height: 100px;
                margin-bottom: 15px;
            }
            
            .check-mark {
                width: 50px;
                height: 25px;
            }
            
            .quick-summary {
                padding: 15px;
                margin: 15px 0;
            }
            
            .quick-summary h3 {
                font-size: 1.2rem;
                margin-bottom: 15px;
            }
            
            .summary-list li {
                font-size: 0.9rem;
                padding: 10px;
            }
            
            .email-message {
                padding: 15px;
                font-size: 0.95rem;
            }
            
            .email-message .emoji {
                font-size: 1.5rem;
            }
            
            .password-warning {
                padding: 12px 15px;
                font-size: 0.9rem;
            }
            
            .btn {
                padding: 14px 25px;
                font-size: 1rem;
            }
            
            .cokitana-header-logo {
                padding: 8px 12px;
            }
            
            .cokitana-header-logo img {
                width: 28px;
            }
            
            .cokitana-header-logo span {
                font-size: 1rem;
                margin-left: 6px;
            }
        }
        
        /* Très petits écrans */
        @media (max-width: 320px) {
            h1 {
                font-size: 1.6rem;
            }
            
            .subtitle {
                font-size: 1rem;
            }
            
            .content-container {
                padding: 20px 12px;
            }
            
            .btn {
                padding: 12px 20px;
                font-size: 0.9rem;
                min-width: 100%;
            }
        }
    </style>
    <link rel="icon" type="image/png" href="/logo.webp">
</head>
<body>
    <!-- Logo en haut à gauche -->
    <div class="cokitana-header-logo">
        <img src="/logo.webp" alt="Logo Cokitana" />
        <span>Cokitana</span>
    </div>

    <!-- Conteneur principal centré -->
    <div class="main-container">
        <!-- Animation du check -->
        <div class="check-container">
            <div class="check-mark"></div>
        </div>

        <!-- Conteneur du contenu -->
        <div class="content-container">
            <h1>Félicitations, {{ $tenant_name }} !</h1>
            <p class="subtitle">Votre espace d'entreprise a été créé avec succès</p>

            <!-- Résumé rapide -->
            <div class="quick-summary">
                <h3>🎯 Ce qui a été configuré</h3>
                <ul class="summary-list">
                    <li>Base de données créée</li>
                    <li>Utilisateur administrateur créé</li>
                    <li>Environnement isolé configuré</li>
                    <li>Accès SSH sécurisé</li>
                    <li>Email de vérification envoyé</li>
                </ul>
            </div>

            <!-- Message de consultation d'email -->
            <div class="email-message">
                <span class="emoji">📧</span>
                <strong>Consultez votre boîte mail</strong> pour retrouver toutes les informations de connexion et d'accès à votre espace.<br>
                <span style="color:#007bff;">Un email détaillé vient de vous être envoyé !</span>
            </div>

         

            <!-- Boutons d'action -->
            <div class="button-group">
                <a href="{{ $login_url }}" class="btn btn-primary">🚀 Accéder à mon espace</a>
                <a href="{{ route('tenant.register') }}" class="btn btn-secondary">➕ Créer un autre espace</a>
            </div>
        </div>
    </div>
</body>
</html>