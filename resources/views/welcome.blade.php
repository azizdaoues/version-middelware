<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cokitana - Welcome</title>
    <link rel="stylesheet" href="{{ asset('css/welcome.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('logo.webp') }}">
    <link href="https://fonts.googleapis.com/css?family=Montserrat:400,700&display=swap" rel="stylesheet">
</head>
<body class="fade-in">
    <div class="header">
        <div class="header-left">
            <img src="{{ asset('logo.webp') }}" alt="cokitana logo" class="logo">
            <span class="company-name">Cokitana</span>
        </div>
        <button class="header-btn" onclick="window.location.href='/register/tenant'">Subscribe now</button>
    </div>
    <div class="main-content">
        <div class="left-col">
            <h1 class="fade-in-up fade-delay-1">We offer modern solutions for growing your business</h1>
            <p class="fade-in-up fade-delay-2">
                We are team of talented developers and designers who offer IT services to boost your business
            </p>
            <button class="header-btn animated-btn" onclick="window.location.href='/register/tenant'">
                Subscribe now
                <span class="arrow">→</span>
            </button>
        </div>
        <div class="right-col">
            <div class="split-container">
                <div class="left-side">
                    <!-- (optionnel) contenu à gauche -->
                </div>
                <div class="right-side">
                    <img src="{{ asset('ezgif.com-gif-maker-10.gif') }}" alt="Why choose us" class="gif-full fade-in-up fade-delay-3">
                </div>
            </div>
        </div>
    </div>
    <script src="{{ asset('js/welcome.js') }}"></script>
</body>
</html>
