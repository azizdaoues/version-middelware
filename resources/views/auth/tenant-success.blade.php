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
            padding: 20px; 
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
</head>
<body>
    <div class="container">
        <!-- Animation du check -->
        <div class="check-container">
            <div class="check-mark"></div>
        </div>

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

        <!-- Informations détaillées -->
        <div class="info-grid">
            <div class="info-card">
                <h3>🗄️ Base de données</h3>
                <div class="info-item">
                    <span class="info-label">Nom de la base :</span>
                    <span class="info-value">tenant_{{ $subdomain }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Administrateur :</span>
                    <span class="info-value">{{ $admin_email }}</span>
                </div>
            </div>

            <div class="info-card">
                <h3>📁 Structure des dossiers</h3>
                <div class="info-item">
                    <span class="info-label">Dossier principal :</span>
                    <span class="info-value">{{ $folder_path ?? 'N/A' }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Environnement chroot :</span>
                    <span class="info-value">{{ $chroot_path ?? 'N/A' }}</span>
                </div>
            </div>

            <div class="info-card">
                <h3>🔐 Accès SSH</h3>
                <div class="info-item">
                    <span class="info-label">Utilisateur :</span>
                    <span class="info-value">{{ $ssh_username ?? 'N/A' }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Mot de passe :</span>
                    <span class="info-value ssh-password">{{ $ssh_password ?? 'N/A' }}</span>
                </div>
               
            </div>
        </div>

        <div class="password-warning">
            <span>⚠️</span>
            <span><strong>Important :</strong> Conservez ce mot de passe en lieu sûr ! Il ne sera plus affiché.</span>
        </div>

        <!-- Boutons d'action -->
        <div class="button-group">
            <a href="{{ $login_url }}" class="btn btn-primary">🚀 Accéder à mon espace</a>
            <a href="{{ route('tenant.register') }}" class="btn btn-secondary">➕ Créer un autre espace</a>
        </div>
    </div>
</body>
</html>