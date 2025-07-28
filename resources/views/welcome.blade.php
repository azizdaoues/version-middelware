<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cokitana - Welcome</title>
    <link rel="icon" type="image/png" href="logo.webp">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f1f5fd 0%, #e3ebfa 30%, #d4e2f7 70%, #c5d9f4 100%);
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        /* Animated background elements */
        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(73, 102, 247, 0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: backgroundMove 20s linear infinite;
            z-index: -1;
        }

        @keyframes backgroundMove {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(-50px, -50px) rotate(360deg); }
        }

        /* Floating shapes */
        .floating-shape {
            position: absolute;
            background: rgba(73, 102, 247, 0.2);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
            z-index: -1;
        }

        .floating-shape:nth-child(1) {
            width: 100px;
            height: 100px;
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }

        .floating-shape:nth-child(2) {
            width: 60px;
            height: 60px;
            top: 60%;
            right: 10%;
            animation-delay: 2s;
        }

        .floating-shape:nth-child(3) {
            width: 80px;
            height: 80px;
            bottom: 20%;
            left: 20%;
            animation-delay: 4s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        /* Header */
        .header {
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(73, 102, 247, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            padding: 1rem 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.8s ease-out;
        }

        @keyframes slideDown {
            from { transform: translateY(-100%); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo {
            height: 40px;
            border-radius: 12px;
        }

        .company-name {
            font-size: 1.8rem;
            font-weight: 800;
            color: #4966f7;
            text-shadow: none;
        }

        .header-right {
            display: flex;
            gap: 1rem;
        }

        .header-btn {
            padding: 0.8rem 1rem;
            border: none;
            border-radius: 50px;
            background: rgba(73, 102, 247, 0.1);
            backdrop-filter: blur(10px);
            color: #4966f7;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid rgba(73, 102, 247, 0.2);
        }

        .header-btn:hover {
            background: rgba(73, 102, 247, 0.2);
            transform: translateY(-2px);
        }

        .header-btn:last-child {
            background: #4966f7;
            color: white;
            border: none;
        }

        .header-btn:last-child:hover {
            background: #3b4de8;
            color: white;
        }

        /* Mobile buttons container */
        .mobile-buttons {
            display: none;
            flex-direction: column;
            gap: 1rem;
            margin-top: 2rem;
            width: 100%;
        }

        .mobile-btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
        }

        .mobile-login-btn {
            background: rgba(73, 102, 247, 0.1);
            backdrop-filter: blur(10px);
            color: #4966f7;
            border: 1px solid rgba(73, 102, 247, 0.2);
            box-shadow: 0 8px 30px rgba(73, 102, 247, 0.2);
        }

        .mobile-login-btn:hover {
            background: rgba(73, 102, 247, 0.2);
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(73, 102, 247, 0.3);
        }

        .mobile-subscribe-btn {
            background: #4966f7;
            color: white;
            border: none;
            box-shadow: 0 8px 30px rgba(73, 102, 247, 0.3);
        }

        .mobile-subscribe-btn:hover {
            background: #3b4de8;
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(73, 102, 247, 0.4);
        }

        /* Main Content */
        .main-content {
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 70vh;
            gap: 3rem;
        }

        .left-col {
            flex: 1;
            max-width: 600px;
            animation: slideInLeft 1s ease-out;
        }

        @keyframes slideInLeft {
            from { transform: translateX(-50px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .hero-title {
            font-size: 3rem;
            font-weight: 800;
            color: #2d3748;
            line-height: 1.2;
            margin-bottom: 1.5rem;
            text-shadow: none;
        }

        .hero-subtitle {
            font-size: 1.2rem;
            color: #4a5568;
            line-height: 1.6;
            margin-bottom: 2.5rem;
            font-weight: 400;
        }

        .main-btn {
            background: #4966f7;
            color: white;
            border: none;
            padding: 1rem 2.5rem;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 8px 30px rgba(73, 102, 247, 0.3);
        }

        .main-btn:hover {
            background: #3b4de8;
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(73, 102, 247, 0.4);
        }

        .arrow {
            transition: transform 0.3s ease;
        }

        .main-btn:hover .arrow {
            transform: translateX(5px);
        }

        .right-col {
            flex: 1;
            max-width: 600px;
            display: flex;
            justify-content: center;
            animation: slideInRight 1s ease-out;
        }

        @keyframes slideInRight {
            from { transform: translateX(50px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .hero-image {
            max-width: 85%;
            width: 85%;
            height: auto;
            object-fit: cover;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(73, 102, 247, 0.2);
            transform: perspective(1000px) rotateY(-5deg);
            transition: transform 0.3s ease;
            border: 2px solid rgba(255, 255, 255, 0.8);
        }

        .hero-image:hover {
            transform: perspective(1000px) rotateY(0deg) scale(1.02);
            box-shadow: 0 25px 80px rgba(73, 102, 247, 0.3);
        }

        /* Projects Section */
        .projects-section {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(20px);
            margin: 1.5rem;
            border-radius: 30px;
            padding: 3rem 2rem;
            border: 1px solid rgba(73, 102, 247, 0.1);
        }

        .projects-title {
            font-size: 2.5rem;
            font-weight: 800;
            text-align: center;
            color: #2d3748;
            margin-bottom: 2.5rem;
            text-shadow: none;
        }

        .project-cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .project-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(73, 102, 247, 0.1);
            border-radius: 24px;
            overflow: hidden;
            transition: all 0.4s ease;
            position: relative;
            box-shadow: 0 10px 30px rgba(73, 102, 247, 0.1);
            height: 300px;
            cursor: pointer;
        }

        .project-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(73, 102, 247, 0.05), transparent);
            transition: left 0.6s;
            z-index: 1;
        }

        .project-card:hover::before {
            left: 100%;
        }

        .project-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 25px 80px rgba(73, 102, 247, 0.2);
            background: rgba(255, 255, 255, 0.95);
        }

        .card-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: all 0.4s ease;
        }

        .project-card:hover .card-image {
            transform: scale(1.05);
            filter: brightness(0.2) blur(2px);
        }

        /* Enhanced Card Overlay */
        .card-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(73, 102, 247, 0.95), rgba(59, 77, 232, 0.95));
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: all 0.4s ease;
            z-index: 10;
            padding: 2rem;
            text-align: center;
        }

        .project-card:hover .card-overlay {
            opacity: 1;
        }

        .overlay-title {
            color: white;
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 1rem;
            transform: translateY(30px);
            transition: all 0.4s ease 0.1s;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .project-card:hover .overlay-title {
            transform: translateY(0);
        }

        .overlay-desc {
            color: rgba(255, 255, 255, 0.95);
            font-size: 1rem;
            line-height: 1.6;
            margin-bottom: 2rem;
            transform: translateY(30px);
            transition: all 0.4s ease 0.2s;
            max-height: 100px;
            overflow-y: auto;
            padding-right: 5px;
        }

        .project-card:hover .overlay-desc {
            transform: translateY(0);
        }

        /* Custom scrollbar for description */
        .overlay-desc::-webkit-scrollbar {
            width: 3px;
        }

        .overlay-desc::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        .overlay-desc::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 10px;
        }

        .overlay-desc::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }

        .overlay-btn {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
            padding: 1rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
            transform: translateY(30px);
            opacity: 0;
            position: relative;
            overflow: hidden;
        }

        .overlay-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .overlay-btn:hover::before {
            left: 100%;
        }

        .project-card:hover .overlay-btn {
            transform: translateY(0);
            opacity: 1;
            transition: all 0.4s ease 0.3s;
        }

        .overlay-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .overlay-tags {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            justify-content: center;
            transform: translateY(30px);
            transition: all 0.4s ease 0.15s;
        }

        .project-card:hover .overlay-tags {
            transform: translateY(0);
        }

        .overlay-tag {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
        }

        .overlay-tag:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.05);
        }

        /* Normal card content (hidden on hover) */
        .card-content {
            padding: 1.5rem;
            position: relative;
            z-index: 2;
            transition: opacity 0.3s ease;
        }

        .project-card:hover .card-content {
            opacity: 0;
        }

        .card-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 0.8rem;
            line-height: 1.3;
        }

        .project-desc {
            color: #4a5568;
            line-height: 1.7;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
            height: 50px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .card-tags {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .tag {
            background: rgba(73, 102, 247, 0.1);
            color: #4966f7;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .try-btn {
            background: linear-gradient(135deg, #4966f7, #3b4de8);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s ease;
            font-size: 1rem;
            position: relative;
            overflow: hidden;
        }

        .try-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .try-btn:hover::before {
            left: 100%;
        }

        .try-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px rgba(73, 102, 247, 0.4);
        }

        /* Features Section */
        .features-section {
            padding: 3rem 2rem;
            text-align: center;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 3rem auto 0;
        }

        .feature-item {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(73, 102, 247, 0.1);
            border-radius: 24px;
            padding: 2rem 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .feature-item::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(73, 102, 247, 0.05) 0%, transparent 70%);
            transform: scale(0);
            transition: transform 0.5s ease;
        }

        .feature-item:hover::before {
            transform: scale(1);
        }

        .feature-item:hover {
            transform: translateY(-8px);
            background: rgba(255, 255, 255, 0.9);
            box-shadow: 0 20px 60px rgba(73, 102, 247, 0.15);
        }

        .feature-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #4966f7, #3b4de8);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
            color: white;
            position: relative;
            z-index: 2;
            box-shadow: 0 10px 30px rgba(73, 102, 247, 0.3);
        }

        .feature-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 1rem;
            position: relative;
            z-index: 2;
        }

        .feature-desc {
            color: #4a5568;
            line-height: 1.7;
            font-size: 1rem;
            position: relative;
            z-index: 2;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }

            .main-content {
                flex-direction: column;
                padding: 2rem 1rem;
                gap: 2rem;
            }

            .header {
                padding: 1rem;
                position: relative;
            }

            .header-right {
                display: none;
            }

            .mobile-buttons {
                display: flex;
            }

            .main-btn {
                display: none;
            }

            .company-name {
                font-size: 1.5rem;
            }

            .projects-title {
                font-size: 2.2rem;
            }

            .project-cards-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .projects-section {
                margin: 1rem;
                padding: 3rem 1.5rem;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }

            .features-section {
                padding: 3rem 1rem;
            }

            .hero-subtitle {
                font-size: 1.1rem;
            }

            .overlay-title {
                font-size: 1.5rem;
            }

            .overlay-desc {
                font-size: 0.9rem;
                max-height: 80px;
            }
        }

        @media (max-width: 480px) {
            .hero-title {
                font-size: 2rem;
            }

            .projects-title {
                font-size: 1.8rem;
            }

            .project-cards-container {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .card-content {
                padding: 1.5rem;
            }

            .card-title {
                font-size: 1.4rem;
            }

            .overlay-title {
                font-size: 1.3rem;
            }

            .overlay-desc {
                font-size: 0.85rem;
                max-height: 70px;
            }
        }

        /* Animation delays */
        .fade-delay-1 { animation-delay: 0.2s; }
        .fade-delay-2 { animation-delay: 0.4s; }
        .fade-delay-3 { animation-delay: 0.6s; }
    </style>
</head>
<body>
    <!-- Floating shapes -->
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>

    <!-- Header -->
    <header class="header">
        <div class="header-left">
            <img src="{{ asset('logo.webp') }}" alt="cokitana logo" class="logo">
            <span class="company-name">Cokitana</span>
        </div>
        <div class="header-right">
            <button class="header-btn" onclick="window.location.href='/tenant/login'">Login</button>
            <button class="header-btn" onclick="window.location.href='/register/tenant'">Subscribe now</button>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="left-col">
            <h1 class="hero-title fade-delay-1">We offer modern solutions for growing your business</h1>
            <p class="hero-subtitle fade-delay-2">
                We are a team of talented developers and designers who offer IT services to boost your business with cutting-edge technology and innovative solutions.
            </p>
            <button class="main-btn fade-delay-3" onclick="window.location.href='/register/tenant'">
                Get Started Today
                <span class="arrow">→</span>
            </button>
            <div class="mobile-buttons">
                <button class="mobile-btn mobile-subscribe-btn"  onclick="window.location.href='/register/tenant'">
                    Get Started Today
                    <span class="arrow">→</span>
                </button>
                <button class="mobile-btn mobile-login-btn"  onclick="window.location.href='/tenant/login'">
                    Login
                </button>
            </div>
        </div>
        <div class="right-col">
            <img src="{{ asset('ezgif.com-gif-maker-10.gif') }}"  alt="Modern Business Solutions" class="hero-image">
        </div>
    </main>

    <!-- Projects Section -->
    <section class="projects-section">
        <h2 class="projects-title">Our Projects</h2>
        <div class="project-cards-container">
            
            @foreach($projets as $projet)
            <!-- Project Card -->
            <div class="project-card">
                <img src="https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=500&h=300&fit=crop&crop=center&auto=format&q=80" alt="E-commerce Platform" class="card-image">

                <!-- Normal card content -->
                <div class="card-content">
                    <div class="card-tags">
                        <span class="tag">E-commerce</span>
                        <span class="tag">React</span>
                        <span class="tag">Modern</span>
                    </div>
                    <h3 class="card-title">{{ $projet->nom_projet }}</h3>
                    <p class="project-desc">
                        {{ $projet->description ?? 'Discover this amazing project and see how it can transform your business operations with cutting-edge technology and innovative features.' }}
                    </p>
                    <button class="try-btn" onclick="window.location.href='{{ route('tenant.register', ['projet_id' => $projet->id]) }}'">
                        Try for Free
                    </button>
                </div>

                <!-- Hover overlay -->
                <div class="card-overlay">
                    <div class="overlay-tags">
                        <span class="overlay-tag">E-commerce</span>
                        <span class="overlay-tag">React</span>
                        <span class="overlay-tag">Modern</span>
                    </div>
                    <h3 class="overlay-title">{{ $projet->nom_projet }}</h3>
                    <p class="overlay-desc">
                        {{ $projet->description ?? 'Discover this amazing project and see how it can transform your business operations with cutting-edge technology and innovative features. Built with cutting-edge technologies to provide seamless shopping experiences, inventory management, and analytics tools.' }}
                    </p>
                    <button class="overlay-btn" onclick="window.location.href='{{ route('tenant.register', ['projet_id' => $projet->id]) }}'">
                        Try for Free
                    </button>
                </div>
            </div>
            @endforeach

        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section">
        <h2 class="projects-title">Why Choose Us</h2>
        <div class="features-grid">
            <div class="feature-item">
                <div class="feature-icon">🚀</div>
                <h3 class="feature-title">Fast & Reliable</h3>
                <p class="feature-desc">Lightning-fast solutions that scale with your business needs and deliver exceptional performance</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon">🎨</div>
                <h3 class="feature-title">Modern Design</h3>
                <p class="feature-desc">Beautiful, intuitive interfaces that your users will love and find easy to navigate</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon">🔒</div>
                <h3 class="feature-title">Secure & Safe</h3>
                <p class="feature-desc">Enterprise-grade security to protect your valuable data with the latest encryption standards</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon">💬</div>
                <h3 class="feature-title">24/7 Support</h3>
                <p class="feature-desc">Round-the-clock assistance whenever you need help from our dedicated support team</p>
            </div>
        </div>
    </section>

    <script>
        // Add scroll effect to header
        window.addEventListener('scroll', function() {
            const header = document.querySelector('.header');
            if (window.scrollY > 50) {
                header.style.background = 'rgba(255, 255, 255, 0.95)';
            } else {
                header.style.background = 'transparent';
            }
        });
    </script>
</body>
</html>
