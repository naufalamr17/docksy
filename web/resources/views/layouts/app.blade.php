<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Docksy'))</title>
    <meta name="description" content="Docksy is a modern document workspace for grounded AI search, chat, and retrieval.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Manrope', 'sans-serif'],
                        display: ['Space Grotesk', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#ecfeff',
                            100: '#cffafe',
                            200: '#a5f3fc',
                            300: '#67e8f9',
                            400: '#22d3ee',
                            500: '#06b6d4',
                            600: '#0891b2',
                            700: '#0e7490',
                            800: '#155e75',
                            900: '#164e63',
                        },
                        accent: {
                            300: '#fdba74',
                            400: '#fb923c',
                            500: '#f97316',
                        },
                        ink: '#06111f',
                        panel: '#0d1a2a',
                    },
                    boxShadow: {
                        glow: '0 24px 80px rgba(34, 211, 238, 0.18)',
                        panel: '0 30px 80px rgba(2, 8, 23, 0.42)',
                    },
                },
            },
        };
    </script>
    <style>
        :root {
            --bg: #06111f;
            --bg-soft: rgba(8, 20, 37, 0.78);
            --panel: rgba(13, 26, 42, 0.82);
            --panel-soft: rgba(8, 20, 37, 0.58);
            --line: rgba(148, 163, 184, 0.16);
            --line-strong: rgba(148, 163, 184, 0.24);
            --text: #e2e8f0;
            --muted: #93a4bb;
            --brand: #22d3ee;
            --accent: #fb923c;
        }

        html {
            color-scheme: dark;
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Manrope', sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at 12% 18%, rgba(34, 211, 238, 0.18), transparent 26%),
                radial-gradient(circle at 86% 12%, rgba(251, 146, 60, 0.16), transparent 24%),
                linear-gradient(140deg, #06111f 0%, #08182b 48%, #030712 100%);
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            pointer-events: none;
            opacity: 0.18;
            background-image:
                linear-gradient(rgba(148, 163, 184, 0.08) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, 0.08) 1px, transparent 1px);
            background-size: 48px 48px;
            mask-image: linear-gradient(to bottom, rgba(0, 0, 0, 0.55), transparent 92%);
        }

        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.28);
            border-radius: 999px;
            border: 2px solid transparent;
            background-clip: padding-box;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        .ambient-orb {
            position: fixed;
            z-index: 0;
            border-radius: 999px;
            filter: blur(24px);
            pointer-events: none;
            animation: floatOrb 18s ease-in-out infinite;
        }

        .ambient-orb.brand {
            width: 20rem;
            height: 20rem;
            top: 4rem;
            right: -5rem;
            background: radial-gradient(circle, rgba(34, 211, 238, 0.28) 0%, rgba(34, 211, 238, 0) 72%);
        }

        .ambient-orb.accent {
            width: 18rem;
            height: 18rem;
            bottom: -4rem;
            left: -5rem;
            background: radial-gradient(circle, rgba(251, 146, 60, 0.24) 0%, rgba(251, 146, 60, 0) 74%);
            animation-delay: -7s;
        }

        .page-shell {
            position: relative;
            z-index: 1;
            min-height: 100vh;
        }

        .panel {
            background: linear-gradient(180deg, rgba(13, 26, 42, 0.9), rgba(8, 20, 37, 0.74));
            backdrop-filter: blur(24px);
            border: 1px solid var(--line);
            box-shadow: 0 30px 80px rgba(2, 8, 23, 0.42);
        }

        .panel-soft {
            background: rgba(8, 20, 37, 0.6);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(148, 163, 184, 0.12);
        }

        .panel-ghost {
            background: rgba(8, 20, 37, 0.42);
            border: 1px solid rgba(148, 163, 184, 0.12);
        }

        .brand-mark {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 3rem;
            height: 3rem;
            border-radius: 1rem;
            background: linear-gradient(145deg, rgba(34, 211, 238, 0.94), rgba(14, 116, 144, 0.94));
            box-shadow: 0 22px 44px rgba(6, 182, 212, 0.28);
            overflow: hidden;
        }

        .brand-mark::after {
            content: '';
            position: absolute;
            inset: auto -10% -45% 22%;
            height: 70%;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.45), rgba(255, 255, 255, 0));
        }

        .text-gradient {
            background-image: linear-gradient(120deg, #67e8f9, #38bdf8 50%, #fb923c 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .kicker {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            font-size: 0.73rem;
            font-weight: 700;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: #7dd3fc;
        }

        .kicker::before {
            content: '';
            width: 0.6rem;
            height: 0.6rem;
            border-radius: 999px;
            background: linear-gradient(145deg, var(--brand), var(--accent));
            box-shadow: 0 0 0 4px rgba(34, 211, 238, 0.1);
        }

        .dock-input {
            width: 100%;
            border-radius: 1rem;
            border: 1px solid rgba(148, 163, 184, 0.16);
            background: rgba(8, 20, 37, 0.76);
            color: var(--text);
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .dock-input::placeholder {
            color: rgba(148, 163, 184, 0.62);
        }

        .dock-input:focus {
            outline: none;
            border-color: rgba(34, 211, 238, 0.58);
            box-shadow: 0 0 0 4px rgba(34, 211, 238, 0.12);
            background: rgba(8, 20, 37, 0.92);
        }

        .dock-button {
            color: white;
            border-radius: 999px;
            font-weight: 700;
            background: linear-gradient(135deg, #06b6d4 0%, #0ea5e9 48%, #fb923c 100%);
            box-shadow: 0 18px 34px rgba(14, 165, 233, 0.24);
            transition: transform 0.2s ease, box-shadow 0.2s ease, opacity 0.2s ease;
        }

        .dock-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 22px 40px rgba(14, 165, 233, 0.3);
        }

        .dock-button-secondary {
            border-radius: 999px;
            border: 1px solid rgba(148, 163, 184, 0.16);
            background: rgba(148, 163, 184, 0.08);
            color: #dbeafe;
            transition: border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
        }

        .dock-button-secondary:hover {
            border-color: rgba(34, 211, 238, 0.3);
            background: rgba(34, 211, 238, 0.08);
            transform: translateY(-1px);
        }

        .dock-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            border-radius: 999px;
            border: 1px solid rgba(148, 163, 184, 0.14);
            background: rgba(8, 20, 37, 0.56);
            color: #cbd5e1;
        }

        .metric-card {
            border-radius: 1.35rem;
            border: 1px solid rgba(148, 163, 184, 0.12);
            background: rgba(8, 20, 37, 0.58);
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.9rem;
            border-radius: 1rem;
            padding: 0.95rem 1rem;
            color: #94a3b8;
            transition: background 0.2s ease, color 0.2s ease, border-color 0.2s ease;
            border: 1px solid transparent;
        }

        .nav-link:hover {
            color: #e2e8f0;
            background: rgba(148, 163, 184, 0.08);
            border-color: rgba(148, 163, 184, 0.12);
        }

        .nav-link.active {
            color: white;
            background: linear-gradient(135deg, rgba(34, 211, 238, 0.16), rgba(14, 165, 233, 0.08));
            border-color: rgba(34, 211, 238, 0.24);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04);
        }

        .nav-link-icon {
            display: inline-flex;
            width: 2.5rem;
            height: 2.5rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.9rem;
            background: rgba(148, 163, 184, 0.08);
            color: inherit;
        }

        @keyframes floatOrb {
            0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
            50% { transform: translate3d(0, -18px, 0) scale(1.04); }
        }
    </style>
</head>
<body class="antialiased">
    <div class="ambient-orb brand"></div>
    <div class="ambient-orb accent"></div>

    <div class="page-shell">
        <div id="app" class="min-h-screen">
            @yield('content')
        </div>
    </div>

    @stack('scripts')
</body>
</html>
