<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Terjadi Kesalahan') - Trois Dinamika Sentosa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Script Inisialisasi Tema Instan (Mencegah Layar Berkedip / FOUC) -->
    <script>
        (function() {
            const storedTheme = localStorage.getItem('color-theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (storedTheme === 'dark' || (!storedTheme && prefersDark)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <style>
        :root {
            /* Light Mode Variables */
            --bg-body: #f8fafc;
            --text-body: #0f172a;
            --grid-line: rgba(0, 0, 0, 0.04);
            --card-bg: rgba(255, 255, 255, 0.94);
            --card-border: #e2e8f0;
            --card-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
            --header-border: #e2e8f0;
            --brand-text: #0f172a;
            --brand-logo-filter: invert(0.85) brightness(0.15);
            --code-badge: #64748b;
            --title-color: #0f172a;
            --desc-color: #475569;
            --btn-sec-bg: #f1f5f9;
            --btn-sec-color: #334155;
            --btn-sec-border: #cbd5e1;
            --btn-sec-hover-bg: #e2e8f0;
            --btn-sec-hover-color: #0f172a;
            --footer-border: #e2e8f0;
            --footer-text: #64748b;
            --theme-btn-bg: rgba(255, 255, 255, 0.9);
            --theme-btn-border: #cbd5e1;
            --theme-btn-color: #475569;
            --progress-track: #e2e8f0;
            --progress-bar: #9333ea;
        }

        html.dark {
            /* Dark Mode Variables */
            --bg-body: #030712;
            --text-body: #f3f4f6;
            --grid-line: rgba(255, 255, 255, 0.02);
            --card-bg: rgba(15, 23, 42, 0.92);
            --card-border: #1e293b;
            --card-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7), 0 0 0 1px rgba(255, 255, 255, 0.04) inset;
            --header-border: #1e293b;
            --brand-text: #e2e8f0;
            --brand-logo-filter: none;
            --code-badge: #64748b;
            --title-color: #ffffff;
            --desc-color: #94a3b8;
            --btn-sec-bg: #1e293b;
            --btn-sec-color: #cbd5e1;
            --btn-sec-border: #334155;
            --btn-sec-hover-bg: #334155;
            --btn-sec-hover-color: #ffffff;
            --footer-border: #1e293b;
            --footer-text: #64748b;
            --theme-btn-bg: rgba(15, 23, 42, 0.85);
            --theme-btn-border: #334155;
            --theme-btn-color: #94a3b8;
            --progress-track: #1e293b;
            --progress-bar: #a855f7;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background-color: var(--bg-body);
            color: var(--text-body);
            font-family: 'Figtree', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 1.5rem;
            -webkit-font-smoothing: antialiased;
            overflow: hidden;
            position: relative;
            transition: background-color 0.25s ease, color 0.25s ease;
        }

        /* Clean Background Grid Texture */
        .bg-grid {
            position: fixed;
            inset: 0;
            background-image: 
                linear-gradient(var(--grid-line) 1px, transparent 1px),
                linear-gradient(90deg, var(--grid-line) 1px, transparent 1px);
            background-size: 40px 40px;
            pointer-events: none;
            z-index: 0;
        }

        /* Pixelated T-Rex Desert Canvas */
        #dino-canvas {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            pointer-events: none;
            image-rendering: pixelated;
        }

        /* Theme Switcher Button */
        .theme-toggle {
            position: fixed;
            top: 1.25rem;
            right: 1.25rem;
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 0.625rem;
            background-color: var(--theme-btn-bg);
            border: 1px solid var(--theme-btn-border);
            color: var(--theme-btn-color);
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .theme-toggle:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            filter: brightness(1.05);
        }

        .theme-toggle svg {
            width: 1.125rem;
            height: 1.125rem;
            stroke-width: 2;
        }

        /* Sun / Moon Icon Visibility */
        html.dark .sun-icon { display: block; }
        html.dark .moon-icon { display: none; }
        html:not(.dark) .sun-icon { display: none; }
        html:not(.dark) .moon-icon { display: block; }

        /* Main Error Card */
        .error-card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 28rem;
            background-color: var(--card-bg);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid var(--card-border);
            border-radius: 1rem;
            padding: 2.25rem 2rem;
            box-shadow: var(--card-shadow);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            transition: background-color 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
        }

        /* Brand Header */
        .brand-header {
            display: flex;
            align-items: center;
            gap: 0.625rem;
            margin-bottom: 2rem;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid var(--header-border);
            width: 100%;
            justify-content: center;
            transition: border-color 0.25s ease;
        }

        .brand-logo {
            width: 1.75rem;
            height: 1.75rem;
            object-fit: contain;
            filter: var(--brand-logo-filter);
            transition: filter 0.25s ease;
        }

        .brand-text {
            font-size: 0.8125rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--brand-text);
            transition: color 0.25s ease;
        }

        /* Icon Container */
        .icon-box {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 3.5rem;
            height: 3.5rem;
            border-radius: 0.75rem;
            margin-bottom: 1.25rem;
            border: 1px solid transparent;
            transition: all 0.25s ease;
        }

        .icon-box svg {
            width: 1.75rem;
            height: 1.75rem;
            stroke-width: 2;
        }

        /* Status Colors - Light Mode */
        .status-401 { background: #fef3c7; color: #d97706; border-color: #fde68a; }
        .status-403 { background: #fef3c7; color: #d97706; border-color: #fde68a; }
        .status-404 { background: #eff6ff; color: #2563eb; border-color: #bfdbfe; }
        .status-419 { background: #f0f9ff; color: #0284c7; border-color: #bae6fd; }
        .status-429 { background: #fff7ed; color: #ea580c; border-color: #fed7aa; }
        .status-500 { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
        .status-503 { background: #faf5ff; color: #9333ea; border-color: #e9d5ff; }

        /* Status Colors - Dark Mode */
        html.dark .status-401 { background: rgba(245, 158, 11, 0.1); color: #fbbf24; border-color: rgba(245, 158, 11, 0.25); }
        html.dark .status-403 { background: rgba(245, 158, 11, 0.1); color: #fbbf24; border-color: rgba(245, 158, 11, 0.25); }
        html.dark .status-404 { background: rgba(59, 130, 246, 0.1); color: #60a5fa; border-color: rgba(59, 130, 246, 0.25); }
        html.dark .status-419 { background: rgba(14, 165, 233, 0.1); color: #38bdf8; border-color: rgba(14, 165, 233, 0.25); }
        html.dark .status-429 { background: rgba(249, 115, 22, 0.1); color: #fb923c; border-color: rgba(249, 115, 22, 0.25); }
        html.dark .status-500 { background: rgba(239, 68, 68, 0.1); color: #f87171; border-color: rgba(239, 68, 68, 0.25); }
        html.dark .status-503 { background: rgba(168, 85, 247, 0.1); color: #c084fc; border-color: rgba(168, 85, 247, 0.25); }

        /* Code & Badge */
        .code-badge {
            font-size: 0.75rem;
            font-weight: 600;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--code-badge);
            margin-bottom: 0.5rem;
        }

        /* Title & Message */
        .error-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--title-color);
            margin-bottom: 0.5rem;
            line-height: 1.4;
            transition: color 0.25s ease;
        }

        .error-desc {
            font-size: 0.875rem;
            color: var(--desc-color);
            line-height: 1.6;
            margin-bottom: 1.75rem;
            max-width: 22rem;
            transition: color 0.25s ease;
        }

        /* Extra Section (Tips, Progress Bar) */
        .extra-section {
            width: 100%;
            margin-bottom: 1.75rem;
        }

        /* Progress Bar (For 503) */
        .progress-track {
            width: 100%;
            height: 4px;
            background: var(--progress-track);
            border-radius: 9999px;
            overflow: hidden;
            transition: background-color 0.25s ease;
        }
        .progress-bar {
            height: 100%;
            background: var(--progress-bar);
            border-radius: 9999px;
            width: 50%;
            animation: progressPulse 2.2s ease-in-out infinite;
        }
        @keyframes progressPulse {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(200%); }
        }

        /* Button Group */
        .btn-group {
            display: flex;
            gap: 0.625rem;
            width: 100%;
            justify-content: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.5625rem 1rem;
            font-size: 0.8125rem;
            font-weight: 600;
            font-family: inherit;
            border-radius: 0.5rem;
            text-decoration: none;
            transition: all 0.15s ease-in-out;
            cursor: pointer;
            border: 1px solid transparent;
            line-height: 1.25rem;
        }

        .btn svg {
            width: 1rem;
            height: 1rem;
            stroke-width: 2;
        }

        .btn-secondary {
            background-color: var(--btn-sec-bg);
            color: var(--btn-sec-color);
            border-color: var(--btn-sec-border);
        }

        .btn-secondary:hover {
            background-color: var(--btn-sec-hover-bg);
            color: var(--btn-sec-hover-color);
        }

        .btn-primary {
            background-color: #2563eb;
            color: #ffffff;
        }

        .btn-primary:hover {
            background-color: #1d4ed8;
        }

        /* Footer */
        .error-footer {
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid var(--footer-border);
            width: 100%;
            font-size: 0.6875rem;
            color: var(--footer-text);
            letter-spacing: 0.02em;
            transition: border-color 0.25s ease, color 0.25s ease;
        }

        @media (max-width: 480px) {
            .error-card {
                padding: 2rem 1.5rem;
            }
            .btn-group {
                flex-direction: column;
            }
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="bg-grid"></div>

    <!-- Tombol Pengalih Mode Terang / Gelap (Theme Switcher) -->
    <button id="theme-toggle" class="theme-toggle" type="button" aria-label="Ganti Tema" title="Ganti Mode Terang / Gelap">
        <!-- Moon Icon (aktif saat mode terang, untuk beralih ke gelap) -->
        <svg class="moon-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
        </svg>
        <!-- Sun Icon (aktif saat mode gelap, untuk beralih ke terang) -->
        <svg class="sun-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v2"/>
            <path d="M12 20v2"/>
            <path d="m4.93 4.93 1.41 1.41"/>
            <path d="m17.66 17.66 1.41 1.41"/>
            <path d="M2 12h2"/>
            <path d="M20 12h2"/>
            <path d="m6.34 17.66-1.41 1.41"/>
            <path d="m19.07 4.93-1.41 1.41"/>
        </svg>
    </button>

    <!-- Canvas Animasi Pixelated Desert T-Rex -->
    <canvas id="dino-canvas"></canvas>

    <div class="error-card">
        <!-- Brand Header -->
        <div class="brand-header">
            <img src="/images/TDS-Logo-White.svg" alt="TDS Logo" class="brand-logo" />
            <span class="brand-text">Trois Dinamika Sentosa</span>
        </div>

        <!-- Center Icon Box -->
        <div class="icon-box status-@yield('code', '500')">
            @yield('icon')
        </div>

        <!-- Error Code -->
        <div class="code-badge">Status @yield('code', '500') &middot; @yield('badge', 'Error')</div>

        <!-- Title & Message -->
        <h1 class="error-title">@yield('title')</h1>
        <p class="error-desc">@yield('message')</p>

        @hasSection('extra')
            <div class="extra-section">
                @yield('extra')
            </div>
        @endif

        <!-- Action Buttons -->
        <div class="btn-group">
            @hasSection('custom-buttons')
                @yield('custom-buttons')
            @else
                <a href="javascript:history.back()" class="btn btn-secondary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
                    </svg>
                    <span>Kembali</span>
                </a>

                @php
                    $host = request()->getHost();
                    $clientDomain = env('CLIENT_DOMAIN');
                    $adminDomain = env('ADMIN_DOMAIN');

                    $isClient = request()->is('client*') 
                        || ($clientDomain && $host === $clientDomain) 
                        || str_starts_with($host, 'client.');

                    $isAdmin = request()->is('velx*') 
                        || ($adminDomain && $host === $adminDomain) 
                        || str_starts_with($host, 'admin.');

                    if ($isClient) {
                        $homeUrl = Route::has('client.dashboard') ? route('client.dashboard') : (Route::has('client.login') ? route('client.login') : '/client');
                        $homeLabel = 'Portal Klien';
                    } elseif ($isAdmin) {
                        $homeUrl = Route::has('admin.dashboard') ? route('admin.dashboard') : (Route::has('admin.login') ? route('admin.login') : '/velx');
                        $homeLabel = 'Dashboard Admin';
                    } else {
                        $homeUrl = Route::has('home') ? route('home') : '/';
                        $homeLabel = 'Beranda Utama';
                    }
                @endphp

                <a href="{{ $homeUrl }}" class="btn btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    <span>{{ $homeLabel }}</span>
                </a>
            @endif
        </div>

        <div class="error-footer">
            Trois Dinamika Sentosa &middot; Hak Cipta &copy; {{ date('Y') }}
        </div>
    </div>

    <!-- Script Pixelated Desert T-Rex Engine & Theme Toggle -->
    <script>
        (function() {
            // Theme Switcher Event Listener
            const themeBtn = document.getElementById('theme-toggle');
            if (themeBtn) {
                themeBtn.addEventListener('click', () => {
                    const isDark = document.documentElement.classList.toggle('dark');
                    localStorage.setItem('color-theme', isDark ? 'dark' : 'light');
                });
            }

            const canvas = document.getElementById('dino-canvas');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            if (!ctx) return;

            let width = canvas.width = window.innerWidth;
            let height = canvas.height = window.innerHeight;

            window.addEventListener('resize', () => {
                width = canvas.width = window.innerWidth;
                height = canvas.height = window.innerHeight;
                initGround();
            });

            // Pixel Scale (2 = sharp 2x2 pixels)
            const P = 2;

            // Fungsi penyesuaian palet warna canvas sesuai tema (Dark vs Light)
            function getThemeColors() {
                const isDark = document.documentElement.classList.contains('dark');
                return {
                    sprite: isDark ? 'rgba(148, 163, 184, 0.42)' : 'rgba(71, 85, 105, 0.45)', // Slate-500 di light mode
                    ground: isDark ? 'rgba(71, 85, 105, 0.35)' : 'rgba(148, 163, 184, 0.65)',
                    cloud: isDark ? 'rgba(51, 65, 85, 0.28)' : 'rgba(203, 213, 225, 0.75)',
                    star: isDark ? 'rgba(148, 163, 184, 0.3)' : 'transparent' // Bintang hanya tampak di malam hari
                };
            }

            // Pixel Art Matrices
            const DINO_BODY = [
                "           XXXXXXXX ",
                "          XXXX XXXXX",
                "          XXXXXXXXXX",
                "          XXXXXXXXXX",
                "          XXXXX     ",
                "          XXXXXXXX  ",
                "X        XXXXX      ",
                "XX      XXXXXXXX    ",
                "XXX    XXXXXXXXXX   ",
                "XXXX  XXXXXXXXXXXX  ",
                "XXXXXXXXXXXXXXXXXX  ",
                " XXXXXXXXXXXXXXXXX  ",
                "  XXXXXXXXXXXXXXXX  ",
                "   XXXXXXXXXXXXXX   ",
                "    XXXXXXXXXXXX    ",
                "     XXXXXXXXXX     ",
                "      XXXXXXXX      "
            ];

            const DINO_LEGS_1 = [
                "      XXXX  XXX     ",
                "      XXXX   XX     ",
                "      XX            "
            ];

            const DINO_LEGS_2 = [
                "      XXXX  XXXX    ",
                "       XX   XXXX    ",
                "             XX     "
            ];

            const DINO_LEGS_JUMP = [
                "      XXXX  XXXX    ",
                "      XX     XX     ",
                "                    "
            ];

            const CACTUS_SMALL = [
                "   XX   ",
                "   XX   ",
                " X XX   ",
                " X XX X ",
                " X XX X ",
                " XXXXXX ",
                "   XX   ",
                "   XX   ",
                "   XX   ",
                "   XX   ",
                "   XX   "
            ];

            const CACTUS_LARGE = [
                "   XX     XX   ",
                "   XX     XX   ",
                " X XX   X XX X ",
                " X XX X X XX X ",
                " XXXXXX XXXXXX ",
                "   XX     XX   ",
                "   XX     XX   ",
                "   XX     XX   ",
                "   XX     XX   "
            ];

            const CLOUD = [
                "       XXXXXX       ",
                "   XXXXXXXXXXXXXX   ",
                " XXXXXXXXXXXXXXXXXX ",
                "XXXXXXXXXXXXXXXXXXXX"
            ];

            function drawMatrix(matrix, x, y, color) {
                ctx.fillStyle = color;
                for (let r = 0; r < matrix.length; r++) {
                    const row = matrix[r];
                    for (let c = 0; c < row.length; c++) {
                        if (row[c] === 'X') {
                            ctx.fillRect(Math.round(x + c * P), Math.round(y + r * P), P, P);
                        }
                    }
                }
            }

            // Game State - Kalibrasi Akurat Sesuai Google Dino (Score Rendah / Initial Pace)
            const SPEED = 230; // Kecepatan horizontal: 230 px/detik
            const GRAVITY = 950; // Gravitasi stabil (px/detik^2)
            const JUMP_VELOCITY = -420; // Kecepatan awal lompat
            
            let groundY = height - 55;
            const dinoHeight = 20 * P; // ~40px

            const dino = {
                x: 60,
                y: groundY - dinoHeight,
                vy: 0,
                isGrounded: true,
                frame: 0,
                legTimer: 0,
                jump: function() {
                    if (this.isGrounded) {
                        this.vy = JUMP_VELOCITY;
                        this.isGrounded = false;
                    }
                },
                update: function(dt) {
                    if (!this.isGrounded) {
                        this.vy += GRAVITY * dt;
                        this.y += this.vy * dt;

                        if (this.y >= groundY - dinoHeight) {
                            this.y = groundY - dinoHeight;
                            this.vy = 0;
                            this.isGrounded = true;
                        }
                    }

                    // Ayunan langkah kaki sinkron waktu (berganti tiap 0.12 detik, persis Google Dino)
                    if (this.isGrounded) {
                        this.legTimer += dt;
                        if (this.legTimer >= 0.12) {
                            this.legTimer = 0;
                            this.frame = (this.frame + 1) % 2;
                        }
                    }
                },
                draw: function(color) {
                    const drawX = Math.round(this.x);
                    const drawY = Math.round(this.y);
                    drawMatrix(DINO_BODY, drawX, drawY, color);
                    const legsY = drawY + DINO_BODY.length * P;
                    if (!this.isGrounded) {
                        drawMatrix(DINO_LEGS_JUMP, drawX, legsY, color);
                    } else if (this.frame === 0) {
                        drawMatrix(DINO_LEGS_1, drawX, legsY, color);
                    } else {
                        drawMatrix(DINO_LEGS_2, drawX, legsY, color);
                    }
                }
            };

            // Ground Dots/Bumps
            let groundDots = [];
            function initGround() {
                groundY = height - 55;
                groundDots = [];
                for (let x = 0; x < width + 100; x += 22) {
                    if (Math.random() > 0.35) {
                        groundDots.push({
                            x: x,
                            y: groundY + (Math.random() > 0.5 ? 4 : 8),
                            w: Math.random() > 0.5 ? 4 : 8
                        });
                    }
                }
            }
            initGround();

            // Cacti Obstacles
            let cacti = [
                { x: width + 300, matrix: CACTUS_SMALL },
                { x: width + 850, matrix: CACTUS_LARGE }
            ];

            // Clouds - Drifting slowly
            let clouds = [
                { x: width * 0.15, y: height * 0.22, speed: 12 },
                { x: width * 0.55, y: height * 0.16, speed: 16 },
                { x: width * 0.85, y: height * 0.26, speed: 14 }
            ];

            // Subtle Stars (Hanya aktif di dark mode)
            const stars = Array.from({ length: 25 }, () => ({
                x: Math.random() * width,
                y: Math.random() * (height * 0.7),
                twinkle: Math.random() * 6
            }));

            // User Interaction (Press Space / Click background to jump)
            window.addEventListener('keydown', (e) => {
                if (e.code === 'Space' || e.code === 'ArrowUp') {
                    dino.jump();
                }
            });
            window.addEventListener('pointerdown', (e) => {
                if (!e.target.closest('a, button, input')) {
                    dino.jump();
                }
            });

            // Main Loop with Delta Time
            let lastTime = performance.now();
            function loop(now) {
                const dt = Math.min((now - lastTime) / 1000, 0.05);
                lastTime = now;

                ctx.clearRect(0, 0, width, height);
                const colors = getThemeColors();

                // 1. Draw Stars (Di mode malam)
                if (colors.star !== 'transparent') {
                    stars.forEach(s => {
                        s.twinkle += dt * 1.8;
                        const alpha = 0.15 + Math.sin(s.twinkle) * 0.12;
                        ctx.fillStyle = `rgba(148, 163, 184, ${alpha})`;
                        ctx.fillRect(Math.round(s.x), Math.round(s.y), P, P);
                    });
                }

                // 2. Draw Clouds
                clouds.forEach(c => {
                    c.x -= c.speed * dt;
                    if (c.x < -100) c.x = width + 60;
                    drawMatrix(CLOUD, Math.round(c.x), Math.round(c.y), colors.cloud);
                });

                // 3. Draw Ground Line
                ctx.fillStyle = colors.ground;
                ctx.fillRect(0, groundY, width, 2);

                // Ground bumps scrolling
                groundDots.forEach(d => {
                    d.x -= SPEED * dt;
                    if (d.x < -20) d.x = width + Math.random() * 40;
                    ctx.fillRect(Math.round(d.x), Math.round(d.y), d.w, P);
                });

                // 4. Update & Draw Cacti
                cacti.forEach(c => {
                    c.x -= SPEED * dt;
                    const cactusH = c.matrix.length * P;
                    drawMatrix(c.matrix, Math.round(c.x), groundY - cactusH, colors.sprite);

                    // Auto-Jump Easter Egg
                    const dist = c.x - dino.x;
                    if (dist > 75 && dist < 105 && dino.isGrounded) {
                        dino.jump();
                    }
                });

                // Remove off-screen cacti & spawn new ones
                cacti = cacti.filter(c => c.x > -80);
                const rightmostCactus = cacti.reduce((max, c) => Math.max(max, c.x), 0);
                if (rightmostCactus < width - 400) {
                    cacti.push({
                        x: width + Math.random() * 300 + 200,
                        matrix: Math.random() > 0.4 ? CACTUS_LARGE : CACTUS_SMALL
                    });
                }

                // 5. Update & Draw T-Rex
                dino.update(dt);
                dino.draw(colors.sprite);

                requestAnimationFrame(loop);
            }

            requestAnimationFrame(loop);
        })();
    </script>
</body>
</html>
