<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak - Veloxa ERP</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: radial-gradient(ellipse at top right, #1a1a0e, #0f172a 60%);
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
            opacity: 0.15;
            pointer-events: none;
        }
        .orb-1 { width: 500px; height: 500px; background: #eab308; top: -150px; left: -100px; }
        .orb-2 { width: 400px; height: 400px; background: #f59e0b; bottom: -150px; right: -100px; }
        .container {
            text-align: center;
            padding: 3rem 2.5rem;
            border-radius: 1.75rem;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(234, 179, 8, 0.2);
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.05) inset;
            max-width: 30rem;
            width: 90%;
            position: relative;
        }
        .icon {
            font-size: 3.5rem;
            margin-bottom: 0.5rem;
            display: block;
            animation: shake 3s ease-in-out infinite;
        }
        @keyframes shake {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(-5deg); }
            75% { transform: rotate(5deg); }
        }
        h1 {
            font-size: 5.5rem;
            font-weight: 800;
            line-height: 1;
            background: linear-gradient(135deg, #eab308, #f97316);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.25rem;
        }
        h2 { font-size: 1.4rem; font-weight: 600; color: #f8fafc; margin-bottom: 0.75rem; }
        p { font-size: 0.9rem; color: #94a3b8; line-height: 1.7; margin-bottom: 2rem; }
        .btn-group { display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap; }
        a {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
            padding: 0.65rem 1.4rem;
            border-radius: 0.75rem;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s ease;
        }
        .btn-primary {
            background: linear-gradient(135deg, #ca8a04, #d97706);
            color: #fff;
            box-shadow: 0 4px 15px rgba(234, 179, 8, 0.35);
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(234, 179, 8, 0.45); }
        .btn-secondary {
            background: rgba(255,255,255,0.07);
            color: #cbd5e1;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .btn-secondary:hover { background: rgba(255,255,255,0.12); color: #f1f5f9; }
        .badge {
            display: inline-block;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #eab308;
            background: rgba(234, 179, 8, 0.1);
            border: 1px solid rgba(234, 179, 8, 0.25);
            border-radius: 9999px;
            padding: 0.25rem 0.75rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="bg-orb orb-1"></div>
    <div class="bg-orb orb-2"></div>
    <div class="container">
        <span class="badge">Akses Ditolak</span>
        <span class="icon">🔒</span>
        <h1>403</h1>
        <h2>Anda Tidak Memiliki Akses</h2>
        <p>Maaf, Anda tidak memiliki izin untuk mengakses halaman atau fitur ini. Silakan hubungi Administrator jika Anda merasa ini adalah kesalahan.</p>
        <div class="btn-group">
            <a href="javascript:history.back()" class="btn-secondary">← Kembali</a>
            @if(request()->is('velx*'))
                <a href="/velx" class="btn-primary">Ke Dashboard Admin</a>
            @else
                <a href="/client" class="btn-primary">Ke Dashboard Klien</a>
            @endif
        </div>
    </div>
</body>
</html>
