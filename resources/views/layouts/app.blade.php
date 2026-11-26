@props(['title' => 'Entradas Perú'])

<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | Entradas Perú</title>

    <style>
        :root {
            --red: #c9232b;
            --dark: #111827;
            --muted: #64748b;
            --light: #f8fafc;
            --line: #e5e7eb;
            --green: #15803d;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--dark);
            background: #fff;
        }

        a { text-decoration: none; color: inherit; }

        .container {
            max-width: 1180px;
            margin: auto;
            padding: 0 22px;
        }

        /* ===== NAV ===== */
        .nav {
            height: 78px;
            border-bottom: 1px solid #eee;
            background: #fff;
            display: flex;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 20;
        }

        .nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
        }

        .brand {
            font-weight: 900;
            font-size: 24px;
            line-height: .9;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .brand-mark {
            width: 42px;
            height: 32px;
            background: var(--red);
            border-radius: 8px 3px 3px 8px;
            display: grid;
            place-items: center;
            color: #fff;
            font-size: 19px;
        }

        .navlinks {
            display: flex;
            gap: 28px;
            font-weight: 650;
            color: #374151;
        }

        .navlinks a:hover { color: var(--red); }

        .actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        /* ===== BOTONES ===== */
        .btn {
            border: 0;
            border-radius: 11px;
            padding: 12px 19px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 7px;
        }

        .btn-red { background: var(--red); color: #fff; }
        .btn-outline { background: #fff; color: var(--red); border: 1.5px solid var(--red); }
        .btn-dark { background: #111827; color: #fff; }
        .btn-sm { padding: 8px 12px; border-radius: 8px; font-size: 13px; }
        .btn-danger { background: #991b1b; color: #fff; border: 0; }

        /* ===== HERO ===== */
        .hero {
            background: radial-gradient(circle at 80% 20%, #ffd6d8, transparent 34%),
                        linear-gradient(115deg, #fff 45%, #fff4f4);
            padding: 76px 0 60px;
            overflow: hidden;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            gap: 30px;
            align-items: center;
        }

        .eyebrow {
            color: var(--red);
            font-weight: 900;
            letter-spacing: .08em;
            text-transform: uppercase;
            font-size: 13px;
        }

        .hero h1 {
            font-size: 54px;
            line-height: 1.02;
            margin: 12px 0 20px;
            letter-spacing: -2px;
        }

        .hero p {
            font-size: 18px;
            line-height: 1.55;
            color: #374151;
            max-width: 650px;
        }

        .hero-actions {
            display: flex;
            gap: 12px;
            margin: 28px 0;
        }

        .mini-stats {
            display: flex;
            gap: 28px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .mini-stats b { display: block; font-size: 22px; }
        .mini-stats span { font-size: 13px; color: var(--muted); }

        .hero-art {
            min-height: 410px;
            border-radius: 28px;
            background: linear-gradient(145deg, #2b0b0e, #8f1e25 55%, #e54850);
            position: relative;
            box-shadow: 0 30px 70px rgba(112,24,29,.18);
            overflow: hidden;
        }

        .orb {
            position: absolute;
            border-radius: 50%;
            background: #fff;
            opacity: .95;
        }

        .orb.one { width: 120px; height: 120px; right: 25px; top: 28px; }
        .orb.two { width: 70px; height: 70px; right: 120px; top: 75px; background: #ef9b9f; }

        .crowd {
            position: absolute;
            inset: 120px 0 0;
            background:
                radial-gradient(circle at 15% 70%, #ffd9dc 0 8px, transparent 9px),
                radial-gradient(circle at 35% 62%, #ffd9dc 0 11px, transparent 12px),
                radial-gradient(circle at 56% 70%, #fff 0 10px, transparent 11px),
                radial-gradient(circle at 75% 55%, #ffd9dc 0 9px, transparent 10px),
                linear-gradient(0deg, #17090a, transparent);
            opacity: .95;
        }

        .ticket {
            position: absolute;
            right: 30px;
            bottom: 30px;
            width: 310px;
            background: #fff;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 15px 35px #0005;
            border-left: 7px solid var(--red);
        }

        .ticket small { color: var(--red); font-weight: 900; }
        .ticket h3 { margin: 8px 0; }

        .qr {
            width: 80px;
            height: 80px;
            margin-left: auto;
            background: repeating-conic-gradient(#111 0 25%, #fff 0 50%) 50% / 14px 14px;
            border: 7px solid #fff;
            box-shadow: 0 0 0 1px #ddd;
        }

        /* ===== SECCIONES ===== */
        .section { padding: 62px 0; }
        .section-head { text-align: center; margin-bottom: 35px; }
        .section-head h2 { font-size: 34px; margin: 5px; }
        .section-head p { color: var(--muted); }

        .features, .cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .card {
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 24px;
            background: #fff;
            box-shadow: 0 8px 25px #11100008;
        }

        .icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #fee2e2;
            color: var(--red);
            display: grid;
            place-items: center;
            font-weight: 900;
            margin-bottom: 14px;
        }

        /* ===== EVENTOS ===== */
        .event-card { overflow: hidden; padding: 0; }
        .event-cover {
            height: 145px;
            background: linear-gradient(135deg, #24090c, #d92d36);
            position: relative;
        }

        .event-cover:after {
            content: 'ENTRADAS PERÚ';
            position: absolute;
            right: 14px;
            bottom: 12px;
            color: #fff;
            font-weight: 900;
            font-size: 12px;
        }

        .event-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .event-body { padding: 20px; }
        .event-body h3 { margin: 11px 0 8px; font-size: 20px; }

        .tag {
            display: inline-block;
            background: #fff0f0;
            color: var(--red);
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 900;
        }

        .meta { color: var(--muted); font-size: 13px; margin: 7px 0; }
        .price { font-size: 20px; font-weight: 900; margin-top: 12px; }
        .thumb { width: 72px; height: 48px; object-fit: cover; border-radius: 8px; border: 1px solid var(--line); }
        .detail-cover { width: 100%; height: 320px; object-fit: cover; border-radius: 20px; margin-bottom: 20px; box-shadow: 0 12px 30px #1112; }

        /* ===== FORMULARIOS ===== */
        .form-wrap { max-width: 560px; margin: 55px auto; }
        .form-wrap h1 { font-size: 34px; }
        .form { display: grid; gap: 14px; }
        .label { font-weight: 800; font-size: 14px; }

        .input, .select, .textarea {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #d1d5db;
            border-radius: 9px;
            font: inherit;
        }

        .textarea { min-height: 120px; }

        .alert { padding: 13px 15px; border-radius: 10px; margin: 15px 0; background: #eff6ff; }
        .alert.error { background: #fef2f2; color: #991b1b; }
        .alert.success { background: #f0fdf4; color: #166534; }

        .form-cover { width: 190px; height: 120px; object-fit: cover; border-radius: 14px; border: 1px solid var(--line); }
        .image-preview-wrap { display: grid; grid-template-columns: 190px 1fr; gap: 20px; align-items: center; padding: 15px; background: #fff7f7; border-radius: 14px; }

        /* ===== DASHBOARD ===== */
        .dashboard { padding: 40px 0; }
        .dash-head { display: flex; justify-content: space-between; align-items: center; gap: 15px; margin-bottom: 25px; }
        .stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 25px; }
        .stat b { font-size: 28px; display: block; }
        .stat span { font-size: 13px; color: var(--muted); }
        .table-wrap { overflow: auto; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { text-align: left; padding: 13px; border-bottom: 1px solid var(--line); font-size: 14px; }
        .table th { color: #475569; background: #f8fafc; }
        .badge { padding: 5px 8px; border-radius: 999px; background: #f1f5f9; font-size: 11px; font-weight: 800; }
        .badge.green { background: #dcfce7; color: #166534; }
        .badge.red { background: #fee2e2; color: #991b1b; }
        .split { display: grid; grid-template-columns: 1.4fr .8fr; gap: 22px; }
        .action-row { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
        .searchbar { display: grid; grid-template-columns: 1fr 200px auto; gap: 10px; margin-bottom: 30px; }
        .pagination { display: flex; gap: 8px; justify-content: center; margin-top: 25px; }
        .pagination a, .pagination span { padding: 8px 12px; border: 1px solid #ddd; border-radius: 8px; }
        .pagination .active { background: var(--red); color: #fff; }
        .check { background: #f0fdf4; border: 1px solid #bbf7d0; padding: 15px; border-radius: 12px; }

        .danger-zone {
            margin-top: 16px;
            border: 1px solid #fecaca;
            background: #fff7f7;
            border-radius: 16px;
            padding: 18px;
            display: flex;
            justify-content: space-between;
            gap: 20px;
            align-items: center;
        }

        /* ===== TICKETS ===== */
        .ticket-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 18px; }
        .ticket-row { display: flex; justify-content: space-between; gap: 15px; align-items: center; border-bottom: 1px solid var(--line); padding: 15px 0; }

        .digital-ticket {
            border: 2px dashed #d1d5db;
            border-radius: 18px;
            padding: 22px;
            position: relative;
            background: linear-gradient(135deg, #fff, #fff7f7);
        }

        .digital-ticket:after {
            content: '';
            position: absolute;
            right: -8px;
            top: 50%;
            width: 16px;
            height: 32px;
            background: #fff;
            border-radius: 50%;
            box-shadow: 0 0 0 1px #ddd;
        }

        .code { font-family: monospace; font-size: 19px; font-weight: 900; letter-spacing: 2px; }
        .muted { color: var(--muted); }
        .center { text-align: center; }

        /* ===== FOOTER ===== */
        .footer { background: #111827; color: #e5e7eb; padding: 45px 0; margin-top: 50px; }
        .footer-grid { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 30px; }
        .footer small { color: #9ca3af; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 850px) {
            .navlinks { display: none; }
            .hero-grid, .split, .image-preview-wrap { grid-template-columns: 1fr; }
            .hero h1 { font-size: 42px; }
            .features, .cards { grid-template-columns: 1fr; }
            .stat-grid { grid-template-columns: repeat(2, 1fr); }
            .ticket-grid { grid-template-columns: 1fr; }
            .searchbar { grid-template-columns: 1fr; }
            .footer-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    {{-- HEADER --}}
    <header class="nav">
        <div class="container nav-inner">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">🎟</span>
                <span>Entradas<br>Perú</span>
            </a>

            <nav class="navlinks">
                <a href="{{ route('home') }}">Inicio</a>
                <a href="{{ route('events.index') }}">Eventos</a>
                <a href="{{ route('how') }}">Cómo funciona</a>
                <a href="{{ route('prices') }}">Precios</a>
            </nav>

            <div class="actions">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-outline btn-sm">Mi panel</a>

                    @if(in_array(auth()->user()->role, ['admin', 'organizer', 'staff']))
                        <a href="{{ route('tickets.scanner') }}" class="btn btn-outline btn-sm">Validar</a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-dark btn-sm">Salir</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline btn-sm">Ingresar</a>
                    <a href="{{ route('register') }}" class="btn btn-red">Registrarse</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- ALERTAS --}}
    @if(session('success'))
        <div class="container">
            <div class="alert success">{{ session('success') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="container">
            <div class="alert error">
                <ul style="margin:0; padding-left:20px">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- CONTENIDO - AQUÍ VA LO DE CADA PÁGINA --}}
    @yield('content')

    {{-- FOOTER --}}
    <footer class="footer">
        <div class="container footer-grid">
            <div>
                <div class="brand">🎟 Entradas Perú</div>
                <p>Plataforma académica de reservas y venta de entradas digitales para eventos en Perú.</p>
                <small>Proyecto de Innovación Tecnológica · Laravel</small>
            </div>
            <div>
                <b>Plataforma</b>
                <p><a href="{{ route('events.index') }}">Eventos</a></p>
                <p><a href="{{ route('how') }}">Cómo funciona</a></p>
            </div>
            <div>
                <b>Soporte</b>
                <p>Correo: soporte@entradasperu.test</p>
                <p>Atención: Lima, Perú</p>
            </div>
        </div>
    </footer>

</body>
</html>
 