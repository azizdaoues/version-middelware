<!DOCTYPE html>
<html>
<head>
    <title>Inscription Réussie ! - Laravel Multi-Tenant</title>
    <meta name="robots" content="noindex, nofollow">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', sans-serif; 
            background: #ffffff; 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
        }
        
        .container { 
            background: white; 
            border-radius: 20px; 
            box-shadow: 0 20px 40px rgba(0,0,0,0.1); 
            max-width: 1400px; 
            width: 100%; 
            overflow: hidden; 
            text-align: center; 
            padding: 2rem; 
            position: relative;
            border: 1px solid #e9ecef;
        }

        /* Animation du check */
        .check-container {
            position: relative;
            width: 120px;
            height: 120px;
            margin: 0 auto 2rem;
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

        h1 { 
            color: #333; 
            font-size: 2.5rem; 
            margin-bottom: 1rem; 
            font-weight: 600;
            animation: fadeInUp 0.8s ease-out 0.5s both;
        }

        .subtitle {
            color: #666; 
            font-size: 1.2rem; 
            margin-bottom: 2rem;
            animation: fadeInUp 0.8s ease-out 0.7s both;
        }

        @keyframes fadeInUp {
            0% { opacity: 0; transform: translateY(30px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        /* Sections d'informations */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1.5rem;
            margin: 2rem 0;
            animation: fadeInUp 0.8s ease-out 0.9s both;
        }

        .info-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.2rem;
            text-align: left;
            border: 1px solid #dee2e6;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            min-height: 180px;
        }

        .info-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        .info-card h3 {
            color: #333;
            font-size: 1rem;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-card h3::before {
            content: '';
            width: 8px;
            height: 8px;
            background: #34D399;
            border-radius: 50%;
        }

        .info-item {
            margin-bottom: 0.6rem;
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }

        .info-label {
            font-weight: 600;
            color: #555;
            font-size: 0.9rem;
        }

        .info-value {
            color: #007bff;
            font-family: 'Courier New', monospace;
            background: #e9ecef;
            padding: 0.3rem 0.6rem;
            border-radius: 6px;
            font-size: 0.8rem;
            word-break: break-all;
        }

        /* Section SSH spéciale */
        .ssh-section {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 12px;
            padding: 2rem;
            margin: 2rem 0;
            border: 1px solid #dee2e6;
            animation: fadeInUp 0.8s ease-out 1.1s both;
        }

        .ssh-section h3 {
            color: #333;
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .ssh-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }

        .ssh-password {
            background: #fff3cd !important;
            border: 2px solid #ffeaa7 !important;
            color: #856404 !important;
        }

        .password-warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 0.6rem;
            border-radius: 6px;
            margin: 1rem 0;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Résumé rapide */
        .quick-summary {
            background: linear-gradient(135deg, #e8f5e8, #d4edda);
            border-radius: 12px;
            padding: 1.2rem;
            margin: 1.5rem 0;
            border: 1px solid #c3e6cb;
            animation: fadeInUp 0.8s ease-out 1.3s both;
        }

        .quick-summary h3 {
            color: #155724;
            margin-bottom: 0.8rem;
            text-align: center;
        }

        .summary-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.6rem;
            list-style: none;
        }

        .summary-list li {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: #155724;
        }

        .summary-list li::before {
            content: "✅";
            font-size: 1.2rem;
        }

        /* Boutons */
        .button-group {
            margin-top: 1.5rem;
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            animation: fadeInUp 0.8s ease-out 1.5s both;
        }

        .btn {
            display: inline-block;
            padding: 15px 30px;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 600;
            min-width: 200px;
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

        /* Responsive */
        @media (max-width: 1200px) {
            .info-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .summary-list {
                grid-template-columns: 1fr;
            }
            
            .button-group {
                flex-direction: column;
                align-items: center;
            }
            
            h1 {
                font-size: 2rem;
            }
            
            .container {
                padding: 1.5rem;
            }
        }
    </style>
        <link rel="icon" type="image/png" href="{{ asset('logo.webp') }}">

</head>
<body style="background: url('/hero-bg.webp') center/cover no-repeat; min-height: 100vh; margin:0;">
    <div style="min-height:100vh; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:2vw;">
        <!-- Logo + texte Cokitana en haut à gauche, responsive -->
        <div class="cokitana-header-logo">
            <img src="/logo.webp" alt="Logo Cokitana" />
            <span>Cokitana</span>
        </div>
        <style>
        .cokitana-header-logo {
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            padding: 10px 18px;
            border-bottom-right-radius: 16px;
        }
        .cokitana-header-logo img {
            width: 38px;
            height: auto;
            display: block;
            margin: 0;
            padding: 0;
        }
        .cokitana-header-logo span {
            font-size: 1.4rem;
            font-weight: 700;
            color: #222;
            letter-spacing: 1px;
            margin-left: 8px;
        }
        @media (max-width: 600px) {
            .cokitana-header-logo {
                padding: 6px 10px;
                border-bottom-right-radius: 10px;
            }
            .cokitana-header-logo img {
                width: 28px;
            }
            .cokitana-header-logo span {
                font-size: 1rem;
                margin-left: 6px;
            }
        }
        </style>

        <!-- Animation du check -->
        <div class="check-container" style="margin-bottom:0.5rem;"><div class="check-mark"></div></div>

        <h1 style="max-width:700px; border-radius:12px; padding:0.5rem 1rem; margin-bottom:0.2rem;">Félicitations, {{ $tenant_name }} !</h1>
        <p class="subtitle" style="max-width:700px; border-radius:12px; padding:0.3rem 1rem 0.6rem 1rem; margin-bottom:0.5rem;">Votre espace d'entreprise a été créé avec succès</p>

        <!-- Résumé rapide -->
        <div class="quick-summary" style="width:600px; max-width:95vw; background:rgba(255,255,255,0.92); border-radius:12px; padding:0.5rem 1rem; margin-bottom:0.5rem; border:1px solid #c3e6cb; margin-left:auto; margin-right:auto;">
            <h3>🎯 Ce qui a été configuré</h3>
            <ul class="summary-list" style="display:flex; flex-wrap:wrap; justify-content:center; gap:1.2rem; list-style:none; margin:0; padding:0;">
                <li style="min-width:180px; text-align:center;">Base de données créée</li>
                <li style="min-width:180px; text-align:center;">Utilisateur administrateur créé</li>
                <li style="min-width:180px; text-align:center;">Environnement isolé configuré</li>
                <li style="min-width:180px; text-align:center;">Accès SSH sécurisé</li>
                <li style="min-width:180px; text-align:center;">Email de vérification envoyé</li>
            </ul>
        </div>

        <!-- Message de consultation d'email -->
        <div style="width:600px; max-width:95vw; margin:0.5rem 0; padding:0.8rem 1rem; background:rgba(255,255,255,0.97); border-radius:16px; border:2px solid #007bff; font-size:1.1rem; color:#222; box-shadow:0 4px 24px rgba(0,0,0,0.08); text-align:center; margin-left:auto; margin-right:auto;">
            <span style="font-size:2rem;">📧</span><br>
            <strong>Consultez votre boîte mail</strong> pour retrouver toutes les informations de connexion et d'accès à votre espace.<br>
            <span style="color:#007bff; font-size:1rem;">Un email détaillé vient de vous être envoyé !</span>
        </div>

        <div class="password-warning" style="max-width:600px; background:rgba(255,243,205,0.97); border-radius:8px; margin:0.5rem 0; padding:0.5rem 1rem;">
            <span>⚠️</span>
            <span><strong>Important :</strong> Conservez ce mot de passe en lieu sûr ! Il ne sera plus affiché.</span>
        </div>

        <!-- Boutons d'action -->
        <div class="button-group" style="max-width:600px; margin-bottom:0.7rem; display:flex; flex-direction:row; flex-wrap:nowrap; justify-content:center; gap:1rem;">
            <a href="{{ $login_url }}" class="btn btn-primary" style="font-size:0.95rem; padding:12px 22px;">🚀 Accéder à mon espace</a>
            <a href="{{ route('tenant.register') }}" class="btn btn-secondary" style="font-size:0.95rem; padding:12px 22px;">➕ Créer un autre espace</a>
        </div>
    </div>
</body>
</html>