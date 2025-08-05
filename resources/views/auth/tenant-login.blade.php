<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Cokitana</title>
    <link href="https://fonts.googleapis.com/css?family=Montserrat:400,600,700&display=swap" rel="stylesheet">
    <style>
        :root {
            --main-blue: #5273f8;
            --main-purple: #764ba2;
            --primary-gradient: linear-gradient(135deg, #667eea 0%, rgb(83, 134, 201) 100%);
            --shadow-light: 0 4px 16px rgba(47, 47, 202, 0.12);
            --shadow-hover: 0 8px 32px rgba(60, 57, 211, 0.18);
            --input-focus: 0 0 20px rgba(102, 126, 234, 0.3);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', Arial, sans-serif;
            color: #23272f;
            background: #ffffff;
            overflow-x: hidden;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        /* Floating elements */
        body::after {
            content: '';
            position: fixed;
            top: 20%;
            left: 10%;
            width: 60px;
            height: 60px;
            background: var(--primary-gradient);
            border-radius: 50%;
            opacity: 0.1;
            animation: float 6s ease-in-out infinite;
            z-index: -1;
        }

        /* Main Container */
        .main-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            padding: 3rem;
            width: 100%;
            max-width: 450px;
            margin: 2rem;
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.8s ease-out;
            border: 1px solid #f0f0f0;
        }

        .main-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--primary-gradient);
        }

        .main-container h1 {
            font-size: 2.2rem;
            font-weight: 700;
            color: #2d3748;
            text-align: center;
            margin-bottom: 2rem;
            background: linear-gradient(135deg, #2d3748 0%, var(--main-blue) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Form Styles */
        form {
            width: 100%;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        .form-group input {
            width: 100%;
            padding: 1rem 1.2rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            font-family: 'Montserrat', Arial, sans-serif;
            background: #fff;
            transition: all 0.3s ease;
            color: #2d3748;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--main-blue);
            box-shadow: var(--input-focus);
            transform: translateY(-2px);
        }

        .form-group input::placeholder {
            color: #a0aec0;
            font-weight: 400;
        }

        /* Submit Button */
        button[type="submit"] {
            width: 100%;
            background: var(--primary-gradient);
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 1rem 1.5rem;
            font-size: 1rem;
            font-weight: 700;
            font-family: 'Montserrat', Arial, sans-serif;
            cursor: pointer;
            box-shadow: var(--shadow-light);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            letter-spacing: 0.5px;
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
        }

        button[type="submit"]::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s ease;
        }

        button[type="submit"]:hover::before {
            left: 100%;
        }

        button[type="submit"]:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        button[type="submit"]:active {
            transform: translateY(-1px);
        }

        /* Links */
        .main-container > div {
            text-align: center;
            padding-top: 1rem;
            border-top: 1px solid #e2e8f0;
        }

        .main-container > div a {
            color: var(--main-blue);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            position: relative;
        }

        .main-container > div a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-gradient);
            transition: width 0.3s ease;
        }

        .main-container > div a:hover::after {
            width: 100%;
        }

        .main-container > div a:hover {
            color: #3a5a99;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
            }
        }

        /* Header with Cokitana branding */
        .header {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px 5vw;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            position: fixed;
            top: 0;
            z-index: 1000;
            animation: slideDown 0.8s ease-out;
            border-bottom: 1px solid #f0f0f0;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            object-fit: contain;
            animation: logoSpin 2s ease-in-out;
        }

        .company-name {
            font-size: 2rem;
            font-weight: 900;
            color: #23272f;
            letter-spacing: 1px;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header-btn {
            background: var(--primary-gradient);
            color: #fff;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            box-shadow: var(--shadow-light);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-family: 'Montserrat', Arial, sans-serif;
            font-size: 0.9rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            padding: 10px 20px;
            text-decoration: none;
            display: inline-block;
        }

        .header-btn:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: var(--shadow-hover);
        }

        /* Adjust body padding for header */
        body {
            padding-top: 90px;
        }

        /* Additional floating elements */
        .main-container::after {
            content: '';
            position: fixed;
            top: 60%;
            right: 15%;
            width: 40px;
            height: 40px;
            background: var(--primary-gradient);
            border-radius: 50%;
            opacity: 0.1;
            animation: float 6s ease-in-out infinite 2s;
            z-index: -1;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes logoSpin {
            from { transform: rotate(0deg) scale(0); }
            to { transform: rotate(360deg) scale(1); }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .main-container {
                padding: 2rem;
                margin: 1rem;
                max-width: 400px;
            }

            .main-container h1 {
                font-size: 1.8rem;
            }
        }

        @media (max-width: 768px) {
            .header {
                padding: 15px 4vw;
            }

            .company-name {
                font-size: 1.6rem;
            }

            .header-btn {
                font-size: 0.8rem;
                padding: 8px 16px;
            }

            body {
                padding-top: 80px;
            }
        }

        @media (max-width: 480px) {
            .main-container {
                padding: 1.5rem;
                margin: 0.5rem;
            }

            .main-container h1 {
                font-size: 1.6rem;
            }

            .header-btn {
                display: none;
            }

            .company-name {
                font-size: 1.4rem;
            }

            .logo {
                width: 40px;
                height: 40px;
            }

            body::after,
            .main-container::after {
                display: none;
            }
        }

        /* Loading state for button */
        button[type="submit"]:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        /* Focus styles for accessibility */
        input:focus,
        button:focus,
        a:focus {
            outline: 2px solid var(--main-blue);
            outline-offset: 2px;
        }

        /* Smooth transitions for all interactive elements */
        input,
        button,
        a {
            transition: all 0.3s ease;
        }
    </style>
</head>
<body>
    <!-- Header with Cokitana branding -->
    <div class="header">
        <div class="header-left">
            <img src="https://cokitana.ddnsfree.com/logo.webp" alt="cokitana logo" class="logo">
            <span class="company-name">Cokitana</span>
        </div>
        <a href="#" class="header-btn" onclick="window.history.back()">← Retour</a>
    </div>
    
    <div class="main-container">
        <h1>Connexion à votre espace</h1>
        
        {{-- Affichage des erreurs générales --}}
        @if(session('error') || $errors->any())
            <div class="alert alert-danger">
                {{-- Erreur de session --}}
                @if(session('error'))
                    <div class="error-item">{{ session('error') }}</div>
                @endif
                
                {{-- Erreurs de validation générales --}}
                @if($errors->has('general'))
                    <div class="error-item">{{ $errors->first('general') }}</div>
                @endif
                
                {{-- Erreurs d'abonnement --}}
                @if($errors->has('subscription'))
                    <div class="error-item">{{ $errors->first('subscription') }}</div>
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('tenant.login.submit') }}">
            @csrf
            
            <div class="form-group {{ $errors->has('email') ? 'has-error' : '' }}">
                <label for="email">Adresse email</label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       value="{{ old('email') }}" 
                       required>
                @if($errors->has('email'))
                    <div class="field-error">{{ $errors->first('email') }}</div>
                @endif
            </div>
            
            <div class="form-group {{ $errors->has('password') ? 'has-error' : '' }}">
                <label for="password">Mot de passe</label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       required>
                @if($errors->has('password'))
                    <div class="field-error">{{ $errors->first('password') }}</div>
                @endif
            </div>
            
            <button type="submit">Se connecter</button>
        </form>
        
        <div>
            <a href="{{ route('tenant.register') }}">Créer un compte</a>
        </div>
    </div>

    {{-- Debug des erreurs en mode développement --}}
    @if(config('app.debug') && $errors->any())
        <div style="margin-top: 20px; padding: 10px; background: #f5f5f5; border: 1px solid #ddd; font-family: monospace; font-size: 12px;">
            <strong>Debug - Toutes les erreurs :</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <strong>Erreurs par champ :</strong>
            <ul>
                @foreach($errors->keys() as $field)
                    <li><strong>{{ $field }}:</strong> {{ $errors->first($field) }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</body>
</html>
