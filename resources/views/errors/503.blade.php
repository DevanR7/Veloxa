<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sedang Maintenance - Veloxa ERP</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: radial-gradient(ellipse at center, #0a1628, #0f172a 70%);
            color: #f1f5f9;
            font-family: 'Outfit', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            overflow: hidden;
        }
        .bg-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.12;
            pointer-events: none;
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
        .orb-1 { width: 600px; height: 600px; background: #8b5cf6; top: -200px; left: -200px; animation-delay: 0s; }
        .orb-2 { width: 500px; height: 500px; background: #06b6d4; bottom: -200px; right: -200px; animation-delay: 3s; }
        .container {
            text-align: center;
            padding: 3rem 2.5rem;
            border-radius: 1.75rem;
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(139, 92, 246, 0.2);
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.05) inset;
            max-width: 30rem;
            width: 90%;
            position: relative;
        }
        .icon {
            font-size: 4rem;
            margin-bottom: 0.5rem;
            display: block;
            animation: bounce 2s ease infinite;
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        h1 {
            font-size: 5.5rem;
            font-weight: 800;
            line-height: 1;
            background: linear-gradient(135deg, #8b5cf6, #06b6d4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.25rem;
        }
        h2 { font-size: 1.4rem; font-weight: 600; color: #f8fafc; margin-bottom: 0.75rem; }
        p { font-size: 0.9rem; color: #94a3b8; line-height: 1.7; margin-bottom: 2rem; }
        .btn-group { display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap; }
        a, button {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
            padding: 0.65rem 1.4rem;
            border-radius: 0.75rem;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #7c3aed, #0891b2);
            color: #fff;
            box-shadow: 0 4px 15px rgba(139, 92, 246, 0.35);
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(139, 92, 246, 0.45); }
        .badge {
            display: inline-block;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #a78bfa;
            background: rgba(139, 92, 246, 0.1);
            border: 1px solid rgba(139, 92, 246, 0.25);
            border-radius: 9999px;
            padding: 0.25rem 0.75rem;
            margin-bottom: 1rem;
        }
        .progress-bar {
            width: 100%;
            height: 4px;
            background: rgba(255,255,255,0.08);
            border-radius: 9999px;
            overflow: hidden;
            margin-top: 2rem;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #8b5cf6, #06b6d4);
            border-radius: 9999px;
            animation: progress 3s ease-in-out infinite;
            width: 60%;
        }
        @keyframes progress {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(200%); }
        }
    </style>
</head>
<body>
    <div class="bg-orb orb-1"></div>
    <div class="bg-orb orb-2"></div>
    <div class="container">
        <span class="badge">Sedang Maintenance</span>
        <span class="icon">🛠️</span>
        <h1>503</h1>
        <h2>Sistem Sedang Dalam Pemeliharaan</h2>
        <p>Veloxa ERP sedang menjalani pembaruan rutin untuk meningkatkan performa. Layanan akan kembali dalam waktu singkat. Terima kasih atas kesabarannya!</p>
        <div class="btn-group">
            <button onclick="location.reload()" class="btn-primary">🔄 Coba Lagi</button>
        </div>
        <div class="progress-bar">
            <div class="progress-fill"></div>
        </div>
    </div>
</body>
</html>
