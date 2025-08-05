<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Abonnement expiré - Cokitana</title>
    <link rel="stylesheet" href="{{ asset('css/tenant-register.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('logo.webp') }}">
    <style>
        .expired-container {
            max-width: 500px;
            margin: 80px auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.08);
            padding: 40px 30px;
            text-align: center;
        }
        .expired-title {
            color: #e3342f;
            font-size: 2rem;
            margin-bottom: 18px;
            font-weight: 700;
        }
        .expired-message {
            color: #333;
            font-size: 1.15rem;
            margin-bottom: 30px;
        }
        .upgrade-btn {
            background: #007bff;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 14px 32px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .upgrade-btn:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <div class="expired-container">
        <div class="expired-title">Votre période d'essai est terminée</div>
        <div class="expired-message">
            Votre abonnement gratuit a expiré.<br>
            Pour continuer à utiliser votre espace professionnel, veuillez mettre à niveau votre plan.
        </div>
        <a href="#" class="upgrade-btn">🔼 Mettre à niveau mon abonnement</a>
    </div>
</body>
</html> 
