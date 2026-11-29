<?php
@error_reporting(E_ALL);
@ini_set('display_errors', 0);
if (!file_exists('config.php')) {
    die("<div style='font-family:sans-serif;background:#0f172a;color:#f87171;padding:30px;border-radius:12px;margin:50px auto;max-width:600px;border:1px solid #ef444430;'><h3>Arquivo de Configuração Ausente</h3><p>O arquivo <strong>config.php</strong> não foi encontrado na mesma pasta raiz.</p></div>");
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>PHPlayer Mobile</title>
    <!-- Tailwind CSS -->
    <script>
        const originalWarn = console.warn;
        console.warn = function() {
            if (arguments[0] && typeof arguments[0] === 'string' && arguments[0].includes('cdn.tailwindcss.com should not be used in production')) return;
            originalWarn.apply(console, arguments);
        };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // TOAST NOTIFICATIONS
        window.showToast = function(message, type = 'info') {
            const container = document.getElementById('toast-container');
            if (!container) return;
            
            const toast = document.createElement('div');
            
            // Base styles
            toast.className = 'w-full p-4 rounded-2xl shadow-2xl backdrop-blur-md border text-sm font-bold flex items-center gap-3 transform transition-all duration-300 translate-y-8 opacity-0 pointer-events-auto';
            
            // Icons & Colors
            let iconStr = '<i data-lucide="info" class="w-5 h-5 shrink-0"></i>';
            if (type === 'success') {
                toast.classList.add('bg-emerald-950/95', 'border-emerald-800', 'text-emerald-400');
                iconStr = '<i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>';
            } else if (type === 'error') {
                toast.classList.add('bg-red-950/95', 'border-red-800', 'text-red-400');
                iconStr = '<i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>';
            } else if (type === 'warning') {
                toast.classList.add('bg-amber-950/95', 'border-amber-800', 'text-amber-400');
                iconStr = '<i data-lucide="alert-triangle" class="w-5 h-5 shrink-0"></i>';
            } else {
                toast.classList.add('bg-sky-950/95', 'border-sky-800', 'text-sky-400');
            }
            
            toast.innerHTML = `
                ${iconStr}
                <div class="flex-1 break-words whitespace-pre-wrap">${message}</div>
            `;
            
            container.appendChild(toast);
            if (window.lucide) lucide.createIcons();
            
            // Animate in
            requestAnimationFrame(() => {
                toast.classList.remove('translate-y-8', 'opacity-0');
            });
            
            // Remove after 3.5s
            setTimeout(() => {
                toast.classList.add('translate-y-8', 'opacity-0');
                setTimeout(() => {
                    if (toast.parentNode === container) {
                        container.removeChild(toast);
                    }
                }, 300);
            }, 3500);
        };

    </script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sky: {
                            300: 'var(--theme-sky-300)',
                            400: 'var(--theme-sky-400)',
                            450: 'var(--theme-sky-450)',
                            500: 'var(--theme-sky-500)',
                            600: 'var(--theme-sky-600)'
                        },
                        indigo: {
                            500: 'var(--theme-indigo-500)',
                            600: 'var(--theme-indigo-600)'
                        },
                        slate: {
                            950: '#020617',
                            900: '#0f172a',
                            800: '#1e293b',
                            700: '#334155'
                        }
                    }
                }
            }
        }
    </script>
    <!-- Lucide Icons -->
    <script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500&display=swap');
        
        :root {
            --theme-sky-300: #7dd3fc;
            --theme-sky-400: #38bdf8;
            --theme-sky-450: #38bdf8;
            --theme-sky-500: #0ea5e9;
            --theme-sky-600: #0284c7;
            --theme-indigo-500: #6366f1;
            --theme-indigo-600: #4f46e5;
            --theme-bg: #070b13;
        }
        :root[data-theme="emerald"] {
            --theme-sky-300: #6ee7b7;
            --theme-sky-400: #34d399;
            --theme-sky-450: #34d399;
            --theme-sky-500: #10b981;
            --theme-sky-600: #059669;
            --theme-indigo-500: #10b981;
            --theme-indigo-600: #047857;
            --theme-bg: #02140e;
        }
        :root[data-theme="rose"] {
            --theme-sky-300: #fca5a5;
            --theme-sky-400: #fb7185;
            --theme-sky-450: #fb7185;
            --theme-sky-500: #f43f5e;
            --theme-sky-600: #e11d48;
            --theme-indigo-500: #ec4899;
            --theme-indigo-600: #db2777;
            --theme-bg: #140307;
        }
        :root[data-theme="amber"] {
            --theme-sky-300: #fde047;
            --theme-sky-400: #fbbf24;
            --theme-sky-450: #fbbf24;
            --theme-sky-500: #f59e0b;
            --theme-sky-600: #d97706;
            --theme-indigo-500: #f97316;
            --theme-indigo-600: #ea580c;
            --theme-bg: #110902;
        }
        :root[data-theme="violet"] {
            --theme-sky-300: #c084fc;
            --theme-sky-400: #a78bfa;
            --theme-sky-450: #a78bfa;
            --theme-sky-500: #8b5cf6;
            --theme-sky-600: #7c3aed;
            --theme-indigo-500: #6366f1;
            --theme-indigo-600: #4f46e5;
            --theme-bg: #0a0414;
        }
        :root[data-theme="crimson"] {
            --theme-sky-300: #fca5a5;
            --theme-sky-400: #f87171;
            --theme-sky-450: #f87171;
            --theme-sky-500: #ef4444;
            --theme-sky-600: #dc2626;
            --theme-indigo-500: #b91c1c;
            --theme-indigo-600: #991b1b;
            --theme-bg: #140203;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--theme-bg, #070b13);
            color: #f1f5f9;
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
            user-select: none;
        }

        /* Safe margins for mobile display with notch */
        .safe-pb {
            padding-bottom: env(safe-area-inset-bottom);
        }

        .safe-bottom-nav {
            padding-bottom: env(safe-area-inset-bottom);
        }

        /* Custom scrollbar for clean visual aesthetic */
        ::-webkit-scrollbar {
            width: 4px;
            height: 4px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(2, 6, 23, 0.4);
        }
        ::-webkit-scrollbar-thumb {
            background: #1e293b;
            border-radius: 99px;
        }
        #mobile-video-el.mob-video-contain { object-fit: contain !important; }
        #mobile-video-el.mob-video-stretch { object-fit: fill !important; }
        #mobile-video-el.mob-video-cover { object-fit: cover !important; }
        #mobile-video-modal.mob-video-expanded {
            padding: 0 !important;
        }
        #mobile-video-modal.mob-video-expanded #mobile-video-header {
            padding: 8px 12px !important;
        }
        #mobile-video-modal.mob-video-expanded #mobile-video-stage {
            border-radius: 0 !important;
        }
        #mobile-video-modal.mob-video-expanded #mobile-video-el {
            max-height: 68vh !important;
            border-radius: 0 !important;
        }
        #mobile-video-stage:fullscreen,
        #mobile-video-stage:-webkit-full-screen {
            width: 100vw !important;
            height: 100vh !important;
            max-height: none !important;
            background: #000 !important;
            border-radius: 0 !important;
        }
        #mobile-video-stage:fullscreen #mobile-video-el,
        #mobile-video-stage:-webkit-full-screen #mobile-video-el {
            width: 100% !important;
            height: 100% !important;
            max-height: none !important;
            border-radius: 0 !important;
        }
        #mobile-video-el.mob-video-stretch:fullscreen,
        #mobile-video-el.mob-video-stretch:-webkit-full-screen {
            width: 100% !important;
            height: 100% !important;
            object-fit: fill !important;
        }
        #mobile-video-el.mob-video-cover:fullscreen,
        #mobile-video-el.mob-video-cover:-webkit-full-screen {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
        }
        /* Efeito MTV Lower-Third para exibição do nome do capítulo no player mobile */
        @keyframes mobMtvBarIn {
            0% { transform: scaleY(0); opacity: 0; }
            100% { transform: scaleY(1); opacity: 1; }
        }
        @keyframes mobMtvWipeIn {
            0% { clip-path: inset(0 100% 0 0); transform: translateX(-14px); opacity: 0; }
            100% { clip-path: inset(0 0 0 0); transform: translateX(0); opacity: 1; }
        }
        @keyframes mobMtvSweep {
            0% { transform: translateX(-110%) skewX(-18deg); opacity: 0; }
            25% { opacity: 0.7; }
            100% { transform: translateX(260%) skewX(-18deg); opacity: 0; }
        }
        @keyframes mobMtvEqBounce {
            0%, 100% { transform: scaleY(0.32); }
            50% { transform: scaleY(1); }
        }
        @keyframes mobMtvCardOut {
            0% { clip-path: inset(0 0 0 0); transform: translateX(0); opacity: 1; }
            100% { clip-path: inset(0 100% 0 0); transform: translateX(-18px); opacity: 0; }
        }
        #mobile-video-mtv-card {
            position: absolute;
            left: 12px;
            bottom: 50px;
            z-index: 25;
            pointer-events: none;
            max-width: 86%;
            font-family: "Helvetica Neue", Helvetica, Arial, "Inter", sans-serif;
            will-change: transform, opacity, clip-path;
        }
        #mobile-video-stage:fullscreen #mobile-video-mtv-card,
        #mobile-video-stage:-webkit-full-screen #mobile-video-mtv-card {
            left: 28px;
            bottom: 68px;
            max-width: min(72%, 520px);
        }
        .mob-mtv-shell {
            position: relative;
            display: flex;
            align-items: stretch;
            gap: 9px;
            padding: 7px 16px 7px 8px;
            background: linear-gradient(90deg, rgba(0, 0, 0, 0.85) 0%, rgba(0, 0, 0, 0.65) 75%, rgba(0, 0, 0, 0) 100%);
            overflow: hidden;
        }
        .mob-mtv-shell::after {
            content: "";
            position: absolute;
            inset: 0;
            width: 38%;
            background: linear-gradient(90deg, transparent, rgba(255, 230, 0, 0.45), rgba(255, 255, 255, 0.7), transparent);
            pointer-events: none;
            opacity: 0;
        }
        .mob-mtv-bar {
            width: 4.5px;
            flex-shrink: 0;
            background: linear-gradient(180deg, #ffe600 0%, #facc15 65%, #f59e0b 100%);
            box-shadow: 0 0 10px rgba(255, 230, 0, 0.55), 1.5px 1.5px 0 rgba(0, 0, 0, 0.9);
            transform-origin: bottom center;
        }
        .mob-mtv-lines {
            display: flex;
            flex-direction: column;
            gap: 1px;
            min-width: 0;
            text-shadow: 1.5px 1.5px 0 rgba(0, 0, 0, 0.95), 0 2px 8px rgba(0, 0, 0, 0.95);
        }
        .mob-mtv-kicker {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 1px;
        }
        .mob-mtv-tag {
            background: #ffe600;
            color: #050505;
            font-size: 9px;
            font-weight: 900;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            padding: 1px 5px;
            line-height: 1.25;
            text-shadow: none;
            box-shadow: 1.5px 1.5px 0 rgba(0, 0, 0, 0.85);
        }
        .mob-mtv-time {
            color: rgba(255, 255, 255, 0.85);
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 10px;
            font-weight: 700;
        }
        .mob-mtv-eq {
            display: inline-flex;
            align-items: flex-end;
            gap: 1.5px;
            height: 8px;
        }
        .mob-mtv-eq span {
            width: 2px;
            height: 100%;
            background: #ffe600;
            transform-origin: bottom;
            animation: mobMtvEqBounce 0.65s ease-in-out infinite;
        }
        .mob-mtv-eq span:nth-child(2) { animation-delay: 0.18s; }
        .mob-mtv-eq span:nth-child(3) { animation-delay: 0.34s; }
        .mob-mtv-artist {
            color: #ffffff;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .mob-mtv-title {
            color: #ffe600;
            font-size: 15px;
            font-weight: 900;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .mob-mtv-show {
            color: rgba(241, 245, 249, 0.86);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #mobile-video-stage:fullscreen .mob-mtv-artist,
        #mobile-video-stage:-webkit-full-screen .mob-mtv-artist { font-size: 14px; }
        #mobile-video-stage:fullscreen .mob-mtv-title,
        #mobile-video-stage:-webkit-full-screen .mob-mtv-title { font-size: 20px; }
        #mobile-video-mtv-card.mtv-enter .mob-mtv-bar {
            animation: mobMtvBarIn 0.28s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        #mobile-video-mtv-card.mtv-enter .mob-mtv-shell::after {
            animation: mobMtvSweep 0.85s ease-out 0.14s forwards;
        }
        #mobile-video-mtv-card.mtv-enter .mob-mtv-kicker {
            animation: mobMtvWipeIn 0.32s cubic-bezier(0.22, 1, 0.36, 1) 0.06s both;
        }
        #mobile-video-mtv-card.mtv-enter .mob-mtv-artist {
            animation: mobMtvWipeIn 0.38s cubic-bezier(0.22, 1, 0.36, 1) 0.12s both;
        }
        #mobile-video-mtv-card.mtv-enter .mob-mtv-title {
            animation: mobMtvWipeIn 0.44s cubic-bezier(0.22, 1, 0.36, 1) 0.2s both;
        }
        #mobile-video-mtv-card.mtv-enter .mob-mtv-show {
            animation: mobMtvWipeIn 0.44s cubic-bezier(0.22, 1, 0.36, 1) 0.28s both;
        }
        #mobile-video-mtv-card.mtv-exit {
            animation: mobMtvCardOut 0.4s cubic-bezier(0.55, 0.06, 0.68, 0.19) forwards;
        }

        /* Ambient rotating vinyl effect when playing */
        @keyframes rotate-vinyl {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .animate-vinyl {
            animation: rotate-vinyl 20s linear infinite;
        }
        .paused-vinyl {
            animation-play-state: paused;
        }
        @keyframes rotate-slow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .animate-spin-slow {
            animation: rotate-slow 10s linear infinite;
        }

        /* Input Range styling override to fit Spotify/modern sliders */
        input[type="range"] {
            -webkit-appearance: none;
            width: 100%;
            height: 4px;
            background: #1e293b;
            border-radius: 99px;
            outline: none;
        }
        input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #38bdf8;
            cursor: pointer;
            transition: transform 0.1s ease;
        }
        input[type="range"]::-webkit-slider-thumb:hover {
            transform: scale(1.3);
        }

        /* Bottom Sheet Transition classes */
        .bottom-sheet {
            transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .bottom-sheet-hidden {
            transform: translateY(100%);
        }
        .bottom-sheet-visible {
            transform: translateY(0);
        }

    </style>
</head>
<body class="h-screen w-full flex flex-col justify-between overflow-hidden select-none safe-pb">

    <!-- INITIAL SPLASH / LOGIN LOADER -->
    <div id="login-screen" class="fixed inset-0 z-50 flex flex-col items-center justify-center p-6 hidden" style="background-color: var(--theme-bg, #070b13);">
        <div class="w-full max-w-sm space-y-8 text-center">
            <div class="flex flex-col items-center gap-4">
                <div class="p-4 bg-sky-500/10 rounded-3xl border border-sky-500/20 text-sky-450 animate-bounce">
                    <i data-lucide="music" class="w-12 h-12"></i>
                </div>
                <h1 class="text-2xl font-black tracking-tight text-white">Subsonic PHP</h1>
                <p class="text-xs text-slate-400">Entre na sua conta para iniciar reprodutor de áudio</p>
            </div>

            <form id="login-form" class="space-y-4 text-left">
                <div class="space-y-2">
                    <label class="text-[10px] uppercase tracking-wider font-bold text-sky-400 pl-1">Usuário ou E-mail</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500">
                            <i data-lucide="user" class="w-4 h-4"></i>
                        </span>
                        <input type="text" id="username" required placeholder="Ex: admin@admin.com" class="w-full bg-slate-950 border border-slate-900 rounded-2xl py-3 pl-11 pr-4 text-sm text-white placeholder-slate-600 focus:border-sky-500 outline-none transition">
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] uppercase tracking-wider font-bold text-sky-400 pl-1">Senha</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                        </span>
                        <input type="password" id="password" required placeholder="• • • • • •" class="w-full bg-slate-950 border border-slate-900 rounded-2xl py-3 pl-11 pr-4 text-sm text-white placeholder-slate-600 focus:border-sky-500 outline-none transition">
                    </div>
                </div>

                <div id="login-error" class="hidden text-xs text-rose-500 font-semibold bg-rose-500/5 border border-rose-500/10 p-3 rounded-xl">
                    Usuário ou senha incorretos!
                </div>

                <button type="submit" class="w-full py-3.5 bg-sky-500 hover:bg-sky-600 text-white rounded-2xl font-black text-xs uppercase tracking-wider transition shadow-lg shadow-sky-500/10">
                    Acessar Biblioteca
                </button>
            </form>
        </div>
    </div>

    <!-- MAIN APP STRUCTURE -->
    
    <!-- TOP APP BAR -->
    <header class="bg-slate-950/40 border-b border-slate-900/60 p-4 shrink-0 flex items-center justify-between z-10">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-sky-500/10 flex items-center justify-center border border-sky-500/2s text-sky-400">
                <i data-lucide="disc" class="w-4 h-4 text-sky-400"></i>
            </div>
            <div>
                <h1 class="text-xs font-black tracking-tight text-white leading-none">PHPlayer Mobile</h1>
                <p id="top-greeting" class="text-[9px] text-slate-500 font-medium font-mono mt-0.5 uppercase tracking-wide">Olá, Ouvinte</p>
            </div>
        </div>

        <div class="flex items-center gap-1.5">
            <!-- Search Button -->
            <button onclick="switchTab('buscar')" class="p-2 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-400 hover:text-white rounded-xl transition cursor-pointer" title="Buscar">
                <i data-lucide="search" class="w-3.5 h-3.5 text-sky-450"></i>
            </button>
            <!-- Settings Button -->
            <button onclick="openConfigSheet()" class="p-2 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-400 hover:text-white rounded-xl transition cursor-pointer" title="Configurações">
                <i data-lucide="settings" class="w-3.5 h-3.5 text-sky-400"></i>
            </button>
            <!-- Admin Scan button -->
            <button id="admin-scan-btn" onclick="triggerLibraryScan()" class="hidden p-2 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-400 hover:text-white rounded-xl transition cursor-pointer" title="Sincronizar Músicas do Servidor">
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
            </button>
            <!-- Logout Button -->
            <button onclick="handleLogout()" class="p-2 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-rose-400 hover:text-rose-300 rounded-xl transition cursor-pointer" title="Desconectar">
                <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    </header>

    <!-- TOP TAB NAVIGATION BAR -->
    <nav class="bg-slate-950/80 border-b border-slate-900/80 p-2 shrink-0 flex items-center justify-around z-15 select-none overflow-x-auto gap-1 no-scrollbar scroll-smooth">
        
        <!-- Tab Início -->
        <button id="navbtn-inicio" onclick="switchTab('inicio')" class="flex flex-col items-center justify-center p-1.5 px-2.5 text-sky-450 cursor-pointer shrink-0">
            <i data-lucide="home" class="w-4 h-4"></i>
            <span class="text-[9px] font-bold mt-1" data-i18n="m-nav-start">Início</span>
        </button>

        <!-- Tab Álbuns -->
        <button id="navbtn-albuns" onclick="switchTab('albuns')" class="flex flex-col items-center justify-center p-1.5 px-2.5 text-slate-500 hover:text-white cursor-pointer shrink-0">
            <i data-lucide="disc" class="w-4 h-4"></i>
            <span class="text-[9px] font-bold mt-1" data-i18n="m-nav-albums">Álbuns</span>
        </button>

        <!-- Tab Artistas -->
        <button id="navbtn-artistas" onclick="switchTab('artistas')" class="flex flex-col items-center justify-center p-1.5 px-2.5 text-slate-500 hover:text-white cursor-pointer select-none shrink-0">
            <i data-lucide="users" class="w-4 h-4"></i>
            <span class="text-[9px] font-bold mt-1" data-i18n="m-nav-artists">Artistas</span>
        </button>

        <!-- Tab Podcasts -->
        <button id="navbtn-podcast" onclick="switchTab('podcast')" class="flex flex-col items-center justify-center p-1.5 px-2.5 text-slate-500 hover:text-white cursor-pointer shrink-0">
            <i data-lucide="mic" class="w-4 h-4"></i>
            <span class="text-[9px] font-bold mt-1" data-i18n="m-nav-podcasts">Podcasts</span>
        </button>

        <!-- Tab Rádios -->
        <button id="navbtn-radios" onclick="switchTab('radios')" class="flex flex-col items-center justify-center p-1.5 px-2.5 text-slate-500 hover:text-white cursor-pointer shrink-0">
            <i data-lucide="radio" class="w-4 h-4"></i>
            <span class="text-[9px] font-bold mt-1" data-i18n="m-nav-radios">Rádios</span>
        </button>

        <!-- Tab Shows (dinâmica via Configurações → Vídeos) -->
        <button id="navbtn-shows" onclick="switchTab('shows')" class="flex flex-col items-center justify-center p-1.5 px-2.5 text-slate-500 hover:text-white cursor-pointer shrink-0 hidden">
            <i data-lucide="tv" class="w-4 h-4"></i>
            <span class="text-[9px] font-bold mt-1">Shows</span>
        </button>

        <!-- Tab Clipes (dinâmica via Configurações → Vídeos) -->
        <button id="navbtn-clipes" onclick="switchTab('clipes')" class="flex flex-col items-center justify-center p-1.5 px-2.5 text-slate-500 hover:text-white cursor-pointer shrink-0 hidden">
            <i data-lucide="clapperboard" class="w-4 h-4"></i>
            <span class="text-[9px] font-bold mt-1">Clipes</span>
        </button>

        <!-- Tab Favoritos -->
        <button id="navbtn-favoritos" onclick="switchTab('favoritos')" class="flex flex-col items-center justify-center p-1.5 px-2.5 text-slate-500 hover:text-white cursor-pointer shrink-0">
            <i data-lucide="heart" class="w-4 h-4"></i>
            <span class="text-[9px] font-bold mt-1" data-i18n="m-nav-favorites">Favoritos</span>
        </button>

    </nav>

    <!-- CONTENT WORKSPACE CONTAINER (SCROLLABLE) -->
    <main class="flex-grow overflow-y-auto px-4 pb-24 pt-2 space-y-6 custom-scroll">
        
        <!-- SECTION 1: INÍCIO (GREETINGS, STATS & RECENT ADDS) -->
        <section id="pane-inicio" class="pane space-y-6">

            <!-- Library Summary stats -->
            <div id="mobile-home-stats" class="grid grid-cols-3 gap-2">
                <div class="bg-[#0b1322]/40 border border-slate-900/80 p-2.5 rounded-2xl text-center">
                    <span id="stat-tracks-count" class="block font-black text-[#ffffff] text-sm font-mono">0</span>
                    <span class="text-[8px] text-slate-500 uppercase tracking-widest font-bold">Músicas</span>
                </div>
                <div class="bg-[#0b1322]/40 border border-slate-900/80 p-2.5 rounded-2xl text-center">
                    <span id="stat-albums-count" class="block font-black text-[#ffffff] text-sm font-mono">0</span>
                    <span class="text-[8px] text-slate-500 uppercase tracking-widest font-bold">Álbuns</span>
                </div>
                <div class="bg-[#0b1322]/40 border border-slate-900/80 p-2.5 rounded-2xl text-center">
                    <span id="stat-artists-count" class="block font-black text-[#ffffff] text-sm font-mono">0</span>
                    <span class="text-[8px] text-slate-500 uppercase tracking-widest font-bold">Artistas</span>
                </div>
            </div>

            <!-- Recommendations container (10 random albums) -->
            <div id="mobile-random-albums-section" class="space-y-3 pb-4">
                <div class="flex items-center justify-between border-b border-slate-900 pb-1.5 select-none">
                    <div>
                        <h4 class="text-[10px] font-black uppercase text-sky-400 tracking-wider">Recomendações</h4>
                        <p class="text-[8px] text-slate-500 uppercase tracking-wider mt-0.5">10 Álbuns Aleatórios</p>
                    </div>
                    <button onclick="play50RandomTracksMobile()" class="px-2.5 py-1.5 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-500 hover:to-indigo-500 text-white rounded-xl text-[9px] font-black uppercase tracking-wider transition active:scale-95 flex items-center gap-1 shadow-md shadow-purple-500/10 cursor-pointer" title="Tocar 50 músicas aleatórias">
                        <i data-lucide="shuffle" class="w-3 h-3"></i> 50 Aleatórias
                    </button>
                </div>
                <div id="mobile-random-albums-grid" class="grid grid-cols-2 gap-3">
                    <!-- Updated dynamically every 10 seconds -->
                </div>
            </div>

            <!-- Fila de Reprodução (Visible only when playing) -->
            <div id="mobile-queue-section" class="bg-[#0a111e]/80 border border-slate-900/80 p-3.5 rounded-2xl space-y-2.5 hidden">
                <div class="flex items-center justify-between border-b border-slate-900 pb-2">
                    <div class="flex items-center gap-1.5">
                        <span class="flex h-1.5 w-1.5 relative">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-sky-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-sky-500"></span>
                        </span>
                        <h4 class="text-[10px] font-black uppercase text-sky-400 tracking-wider" data-i18n="m-sec-queue">Fila de Reprodução</h4>
                    </div>
                    <button onclick="clearMobileQueue()" class="text-[9px] text-slate-500 hover:text-rose-400 font-extrabold uppercase tracking-wider flex items-center gap-1 transition cursor-pointer" data-i18n="m-btn-clear-queue">
                        <i data-lucide="trash-2" class="w-3 h-3"></i> Limpar
                    </button>
                </div>
                <div id="mobile-queue-container" class="max-h-64 overflow-y-auto divide-y divide-slate-900/30 custom-scroll space-y-1 pr-1">
                    <!-- Dynamic Queue list via js -->
                </div>
            </div>

            <!-- Sleep Timer & Equalizer Controls for Mobile -->
            <div id="mobile-addons-section" class="pt-2 space-y-2">
                <button onclick="toggleMobileAddons()" class="w-full flex items-center justify-between p-3.5 bg-[#0a111e]/90 border border-slate-900/80 rounded-2xl text-[10px] font-black uppercase tracking-wider text-sky-400 hover:text-white transition cursor-pointer select-none">
                    <div class="flex items-center gap-2">
                        <i data-lucide="sliders" class="w-4 h-4 text-sky-400 animate-pulse"></i>
                        <span>Sleep & Equalizador</span>
                    </div>
                    <i id="mobile-addons-chevron" data-lucide="chevron-down" class="w-4 h-4 text-slate-400 transition-transform duration-300"></i>
                </button>

                <div id="mobile-addons-content" class="hidden space-y-4 pt-1">
                    <!-- Sleep Timer Container -->
                    <div class="bg-[#0a111e]/80 border border-slate-900/80 p-3.5 rounded-2xl space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-900 pb-2 shadow-sm">
                            <div class="flex items-center gap-1.5">
                                <i id="mobile-sleep-icon" data-lucide="moon" class="w-4 h-4 text-slate-500 transition-all duration-300"></i>
                                <h4 class="text-[10px] font-black uppercase text-sky-450 tracking-wider">Temporizador para Dormir (Sleep)</h4>
                            </div>
                            <div id="mobile-sleep-status" class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Desativado</div>
                        </div>
                        
                        <div class="grid grid-cols-5 gap-1.5 pt-0.5">
                            <button onclick="setMobileSleepTimer(5)" class="py-1.5 px-0.5 bg-slate-950/60 border border-slate-900 hover:border-sky-500/50 hover:bg-slate-900 text-white rounded-xl text-[9px] font-black uppercase tracking-wider transition cursor-pointer text-center">
                                5 min
                            </button>
                            <button onclick="setMobileSleepTimer(15)" class="py-1.5 px-0.5 bg-slate-950/60 border border-slate-900 hover:border-sky-500/50 hover:bg-slate-900 text-white rounded-xl text-[9px] font-black uppercase tracking-wider transition cursor-pointer text-center">
                                15 min
                            </button>
                            <button onclick="setMobileSleepTimer(30)" class="py-1.5 px-0.5 bg-slate-950/60 border border-slate-900 hover:border-sky-500/50 hover:bg-slate-900 text-white rounded-xl text-[9px] font-black uppercase tracking-wider transition cursor-pointer text-center">
                                30 min
                            </button>
                            <button onclick="setMobileSleepTimer(60)" class="py-1.5 px-0.5 bg-slate-950/60 border border-slate-900 hover:border-sky-500/50 hover:bg-slate-900 text-white rounded-xl text-[9px] font-black uppercase tracking-wider transition cursor-pointer text-center">
                                1h
                            </button>
                            <button onclick="setMobileSleepTimer(null)" class="py-1.5 px-0.5 bg-rose-500/10 border border-rose-500/20 hover:bg-rose-500/20 text-rose-450 rounded-xl text-[9px] font-black uppercase tracking-wider transition cursor-pointer text-center font-extrabold pb-1">
                                Parar
                            </button>
                        </div>
                    </div>

                    <!-- Mobile Crossfade Container -->
                    <div class="bg-[#0a111e]/80 border border-slate-900/80 p-3.5 rounded-2xl space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-900 pb-2 shadow-sm">
                            <div class="flex items-center gap-1.5">
                                <i id="mobile-crossfade-icon" data-lucide="layers" class="w-4 h-4 text-slate-500 transition-all duration-300"></i>
                                <h4 class="text-[10px] font-black uppercase text-sky-450 tracking-wider">Efeito de Crossfade (Transição)</h4>
                            </div>
                            <div id="mobile-crossfade-status" class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Desativado</div>
                        </div>
                        
                        <div class="grid grid-cols-5 gap-1.5 pt-0.5">
                            <button onclick="setMobileCrossfade(2)" class="py-1.5 px-0.5 bg-slate-950/60 border border-slate-900 hover:border-sky-500/50 hover:bg-slate-900 text-white rounded-xl text-[9px] font-black uppercase tracking-wider transition cursor-pointer text-center">
                                2s
                            </button>
                            <button onclick="setMobileCrossfade(4)" class="py-1.5 px-0.5 bg-slate-950/60 border border-slate-900 hover:border-sky-500/50 hover:bg-slate-900 text-white rounded-xl text-[9px] font-black uppercase tracking-wider transition cursor-pointer text-center">
                                4s
                            </button>
                            <button onclick="setMobileCrossfade(7)" class="py-1.5 px-0.5 bg-slate-950/60 border border-slate-900 hover:border-sky-500/50 hover:bg-slate-900 text-white rounded-xl text-[9px] font-black uppercase tracking-wider transition cursor-pointer text-center">
                                7s
                            </button>
                            <button onclick="setMobileCrossfade(10)" class="py-1.5 px-0.5 bg-slate-950/60 border border-slate-900 hover:border-sky-500/50 hover:bg-slate-900 text-white rounded-xl text-[9px] font-black uppercase tracking-wider transition cursor-pointer text-center">
                                10s
                            </button>
                            <button onclick="setMobileCrossfade(0)" class="py-1.5 px-0.5 bg-[#ef4444]/15 border border-[#ef4444]/35 hover:bg-rose-500/20 text-[#f87171] rounded-xl text-[9px] font-black uppercase tracking-wider transition cursor-pointer text-center">
                                Parar
                            </button>
                        </div>
                    </div>

                    <!-- Mobile Audio Visualizer Container (WMP Style) -->
                    <div class="bg-[#0a111e]/80 border border-slate-900/80 p-3.5 rounded-2xl space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-900 pb-2">
                            <div class="flex items-center gap-1.5 animate-pulse">
                                <i data-lucide="activity" class="w-4 h-4 text-sky-400"></i>
                                <h4 class="text-[10px] font-black uppercase text-sky-455 tracking-wider">Visualizador de Música</h4>
                            </div>
                            <!-- Style Switcher -->
                            <div class="flex items-center gap-1 bg-slate-950/80 border border-slate-900/50 p-0.5 rounded-lg shrink-0">
                                <button onclick="setMobileStyle('bars')" id="m-v-bars" class="px-1.5 py-0.5 bg-sky-500/10 text-sky-400 text-[8px] font-black uppercase rounded tracking-wider cursor-pointer">Barras</button>
                                <button onclick="setMobileStyle('scope')" id="m-v-scope" class="px-1.5 py-0.5 text-slate-400 hover:text-white text-[8px] font-black uppercase rounded tracking-wider cursor-pointer">Onda</button>
                                <button onclick="setMobileStyle('beat')" id="m-v-beat" class="px-1.5 py-0.5 text-slate-400 hover:text-white text-[8px] font-black uppercase rounded tracking-wider cursor-pointer">Batida</button>
                            </div>
                        </div>
                        
                        <!-- Mobile Canvas -->
                        <div class="h-40 w-full relative bg-slate-950/95 border border-slate-900/40 rounded-xl overflow-hidden shadow-inner flex items-center justify-center p-0.5">
                            <canvas id="mobile-visualizer-canvas" class="w-full h-full block rounded-lg"></canvas>
                        </div>

                        <!-- Palette Selector -->
                        <div class="flex justify-between items-center gap-2 pt-0.5">
                            <span class="text-[8px] font-black text-slate-500 uppercase tracking-widest leading-none">Paleta:</span>
                            <div class="flex items-center gap-1 bg-slate-950 p-0.5 rounded-lg border border-slate-900/40 shrink-0">
                                <button onclick="setMobileColor('wmp')" id="m-c-wmp" class="px-1.5 py-0.5 text-[8px] font-black uppercase rounded bg-cyan-500/10 text-cyan-405 border border-cyan-500/10 cursor-pointer">WMP</button>
                                <button onclick="setMobileColor('neon')" id="m-c-neon" class="px-1.5 py-0.5 text-[8px] font-black uppercase rounded text-slate-400 hover:text-white cursor-pointer">Neon</button>
                                <button onclick="setMobileColor('fire')" id="m-c-fire" class="px-1.5 py-0.5 text-[8px] font-black uppercase rounded text-slate-400 hover:text-white cursor-pointer">Fogo</button>
                                <button onclick="setMobileColor('cyber')" id="m-c-cyber" class="px-1.5 py-0.5 text-[8px] font-black uppercase rounded text-slate-400 hover:text-white cursor-pointer">Cyber</button>
                            </div>
                        </div>
                    </div>

                    <!-- Equalizer Container (Horizontal Rows) -->
                    <div class="bg-[#0a111e]/80 border border-slate-900/80 p-3.5 rounded-2xl space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-900 pb-2">
                            <div class="flex items-center gap-1.5">
                                <i data-lucide="sliders" class="w-4 h-4 text-sky-400"></i>
                                <h4 class="text-[10px] font-black uppercase text-sky-450 tracking-wider">Equalizador de Áudio</h4>
                            </div>
                            <div class="relative inline-block text-left">
                                <select id="mobile-eq-preset-select" onchange="applyMobilePreset(this.value)" class="bg-slate-950 border border-slate-900 text-slate-300 text-[9px] font-extrabold uppercase tracking-wider rounded-lg px-2 py-1 outline-none focus:border-sky-500 transition pr-4 appearance-none cursor-pointer">
                                    <option value="flat">PRESET: FLAT</option>
                                    <option value="bass">BASS BOOST</option>
                                    <option value="pop">POP</option>
                                    <option value="rock">ROCK</option>
                                    <option value="vocal">VOCAL</option>
                                    <option value="electronic">ELECTRONIC</option>
                                    <option value="suave">SUAVE</option>
                                    <option value="classical">CLASSICAL</option>
                                </select>
                                <span class="absolute inset-y-0 right-1.5 flex items-center pointer-events-none text-slate-500">
                                    <i data-lucide="chevron-down" class="w-2.5 h-2.5"></i>
                                </span>
                            </div>
                        </div>
                        
                        <!-- 5 Band Sliders -->
                        <div class="space-y-2 pt-1">
                            <!-- Band 0 -->
                            <div class="flex items-center gap-3">
                                <span class="w-12 text-[9px] font-bold text-slate-400 uppercase tracking-wider">60 Hz</span>
                                <input type="range" min="-12" max="12" step="1" value="0" id="mobile-eq-band-0" oninput="onMobileEqChange(0, this.value)" class="flex-grow accent-sky-400 h-1.5 bg-slate-950 border border-slate-900 rounded-lg outline-none cursor-pointer">
                                <span id="mobile-eq-gain-val-0" class="w-8 text-[9px] font-mono font-bold text-right text-sky-400">0dB</span>
                            </div>
                            <!-- Band 1 -->
                            <div class="flex items-center gap-3">
                                <span class="w-12 text-[9px] font-bold text-slate-400 uppercase tracking-wider">230 Hz</span>
                                <input type="range" min="-12" max="12" step="1" value="0" id="mobile-eq-band-1" oninput="onMobileEqChange(1, this.value)" class="flex-grow accent-sky-400 h-1.5 bg-slate-950 border border-slate-900 rounded-lg outline-none cursor-pointer">
                                <span id="mobile-eq-gain-val-1" class="w-8 text-[9px] font-mono font-bold text-right text-sky-400">0dB</span>
                            </div>
                            <!-- Band 2 -->
                            <div class="flex items-center gap-3">
                                <span class="w-12 text-[9px] font-bold text-slate-400 uppercase tracking-wider">910 Hz</span>
                                <input type="range" min="-12" max="12" step="1" value="0" id="mobile-eq-band-2" oninput="onMobileEqChange(2, this.value)" class="flex-grow accent-sky-400 h-1.5 bg-slate-950 border border-slate-900 rounded-lg outline-none cursor-pointer">
                                <span id="mobile-eq-gain-val-2" class="w-8 text-[9px] font-mono font-bold text-right text-sky-400">0dB</span>
                            </div>
                            <!-- Band 3 -->
                            <div class="flex items-center gap-3">
                                <span class="w-12 text-[9px] font-bold text-slate-400 uppercase tracking-wider">4 kHz</span>
                                <input type="range" min="-12" max="12" step="1" value="0" id="mobile-eq-band-3" oninput="onMobileEqChange(3, this.value)" class="flex-grow accent-sky-400 h-1.5 bg-slate-950 border border-slate-900 rounded-lg outline-none cursor-pointer">
                                <span id="mobile-eq-gain-val-3" class="w-8 text-[9px] font-mono font-bold text-right text-sky-400">0dB</span>
                            </div>
                            <!-- Band 4 -->
                            <div class="flex items-center gap-3">
                                <span class="w-12 text-[9px] font-bold text-slate-400 uppercase tracking-wider">14 kHz</span>
                                <input type="range" min="-12" max="12" step="1" value="0" id="mobile-eq-band-4" oninput="onMobileEqChange(4, this.value)" class="flex-grow accent-sky-400 h-1.5 bg-slate-950 border border-slate-900 rounded-lg outline-none cursor-pointer">
                                <span id="mobile-eq-gain-val-4" class="w-8 text-[9px] font-mono font-bold text-right text-sky-400">0dB</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hidden Recent tracks container to prevent JS errors -->
            <div id="recent-tracks-container" class="hidden"></div>
        </section>

        <!-- SECTION 2: ÁLBUNS (BENTO ALBUM GRID) -->
        <section id="pane-albuns" class="pane space-y-4 hidden">
            <div class="flex items-center justify-between border-b border-slate-900 pb-2">
                <div>
                    <h4 class="text-[10px] font-black uppercase text-slate-300 tracking-wider" data-i18n="m-sec-avail-albums">Álbuns Disponíveis</h4>
                    <p class="text-[9px] text-slate-500" data-i18n="m-sec-avail-sub">Selecione um álbum para reproduzir sua lista de faixas</p>
                </div>
                <button onclick="playRandomMobileAlbum()" class="px-2.5 py-1.5 bg-sky-500 hover:bg-sky-600 active:scale-95 text-white rounded-xl text-[9px] font-black uppercase tracking-wider transition flex items-center gap-1 shadow-lg shadow-sky-500/10 cursor-pointer shrink-0" data-i18n="m-btn-random-album">
                    <i data-lucide="shuffle" class="w-3 h-3"></i> Álbum Aleatório
                </button>
            </div>
            
            <div id="albums-grid-container" class="grid grid-cols-2 gap-3.5">
                <!-- Loaded dynamically via JS -->
            </div>
        </section>

        <!-- SECTION 3: BUSCAR (LIVE FILTER TEXT BAR) -->
        <section id="pane-buscar" class="pane space-y-4 hidden">
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
                <input type="text" id="search-input" oninput="performSearch()" placeholder="Buscar por música, artista ou álbum..." class="w-full bg-slate-950 border border-slate-900 rounded-2xl py-3 pl-11 pr-10 text-xs text-white placeholder-slate-600 focus:border-sky-500 outline-none transition" data-i18n-placeholder="m-search-placeholder">
                <button onclick="clearSearch()" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-500 hover:text-white">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div id="search-results-container" class="space-y-2">
                <div class="text-center text-xs text-slate-600 py-8" data-i18n="m-search-empty">Digite termos para encontrar faixas.</div>
            </div>
        </section>

        <!-- SECTION 4: FAVORITOS -->
        <section id="pane-favoritos" class="pane space-y-4 hidden">
            <div class="border-b border-slate-900 pb-1.5 flex items-center justify-between">
                <div>
                    <h4 class="text-[10px] font-black uppercase text-rose-400 tracking-wider" data-i18n="m-sec-likes">Suas Curtidas</h4>
                    <p class="text-[9px] text-slate-500" data-i18n="m-sec-likes-sub">Músicas adicionadas aos favoritos</p>
                </div>
                <div class="p-1 px-2.5 bg-rose-500/10 border border-rose-500/20 text-rose-400 rounded-lg text-[9px] font-bold font-mono" data-i18n="m-tag-favs">
                    FAVORITAS
                </div>
            </div>

            <!-- Play & Shuffle Actions on Favorites -->
            <div id="favorites-actions-mobile" class="flex gap-2 hidden">
                <button onclick="playAllMobileFavorites()" class="flex-1 py-2 bg-rose-500 hover:bg-rose-600 font-bold text-white rounded-xl text-[10px] uppercase tracking-wider flex items-center justify-center gap-1.5 cursor-pointer transition select-none h-9" data-i18n="m-btn-play-all">
                    <i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i> Tocar Todas
                </button>
                <button onclick="shuffleAllMobileFavorites()" class="flex-1 py-2 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 font-bold rounded-xl text-[10px] uppercase tracking-wider flex items-center justify-center gap-1.5 cursor-pointer transition select-none h-9" data-i18n="m-btn-shuffle">
                    <i data-lucide="shuffle" class="w-3.5 h-3.5 text-sky-400"></i> Ordem Aleatória
                </button>
            </div>

            <div id="favorites-container" class="space-y-1">
                <!-- Loaded dynamically via JS -->
            </div>
        </section>

        <!-- SECTION 5: ARTISTAS -->
        <section id="pane-artistas" class="pane space-y-4 hidden">
            <div class="border-b border-slate-900 pb-1.5 flex items-center justify-between">
                <div>
                    <h4 class="text-[10px] font-black uppercase text-sky-400 tracking-wider" data-i18n="m-sec-artists">Artistas</h4>
                    <p class="text-[9px] text-slate-500" data-i18n="m-sec-artists-sub">Seus artistas e discografias</p>
                </div>
                <div class="p-1 px-2.5 bg-sky-500/10 border border-sky-500/20 text-sky-400 rounded-lg text-[9px] font-bold font-mono" data-i18n="m-tag-catalog">
                    CATÁLOGO
                </div>
            </div>

            <!-- Dynamic Search Bar for Artists -->
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
                <input type="text" id="artists-search-input" oninput="performArtistsSearch()" placeholder="Buscar artista..." class="w-full bg-slate-950 border border-slate-900 rounded-2xl py-3 pl-11 pr-10 text-xs text-white placeholder-slate-600 focus:border-sky-500 outline-none transition">
                <button onclick="clearArtistsSearch()" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-500 hover:text-white">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Barra Alfabética A-Z (Pular para letra) -->
            <div id="mobile-artists-alpha-bar" class="flex items-center gap-1 overflow-x-auto pb-1 no-scrollbar"></div>

            <!-- Bento Artists List -->
            <div id="artists-grid-container" class="grid grid-cols-2 gap-3 pb-6">
                <!-- Loaded dynamically via JS -->
            </div>
        </section>

        <!-- SECTION 6: PODCASTS -->
        <section id="pane-podcast" class="pane space-y-4 hidden">
            <div class="border-b border-slate-900 pb-1.5 flex items-center justify-between">
                <div>
                    <h4 class="text-[10px] font-black uppercase text-orange-400 tracking-wider">Podcasts</h4>
                    <p class="text-[9px] text-slate-500">Canais sincronizados via feed RSS</p>
                </div>
                <div class="p-1 px-2.5 bg-orange-500/10 border border-orange-500/20 text-orange-400 rounded-lg text-[9px] font-bold font-mono">
                    RSS FEED
                </div>
            </div>

            <!-- Admin Podcast Auto-Sync Card -->
            <div class="admin-only bg-slate-950/40 p-4 border border-slate-900/60 rounded-2xl space-y-3 shadow-md">
                <div class="flex items-center justify-between">
                    <h5 class="text-[10px] font-bold text-orange-400 tracking-widest uppercase flex items-center gap-1.5">
                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i> Atualização Automática
                    </h5>
                    <span id="podcast-auto-status-badge-m" class="text-[8px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wider bg-slate-800 text-slate-400">
                        Inativo
                    </span>
                </div>
                
                <div class="space-y-2">
                    <div class="flex items-center justify-between bg-slate-900/70 border border-slate-800/80 rounded-xl px-3 py-2 text-xs">
                        <span class="text-white font-semibold text-[11px]">Sincronização Ativa:</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="podcast-auto-sync-toggle-m" onchange="savePodcastAutoSyncSettingsMobile()" class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-orange-500"></div>
                        </label>
                    </div>

                    <div class="flex items-center justify-between bg-slate-900/70 border border-slate-800/80 rounded-xl px-3 py-2 text-xs">
                        <span class="text-[10px] text-slate-400 font-bold uppercase">Intervalo:</span>
                        <select id="podcast-auto-interval-m" onchange="savePodcastAutoSyncSettingsMobile()" class="bg-transparent text-xs font-bold text-white outline-none">
                            <option value="1800" class="bg-slate-950 text-white">30 min</option>
                            <option value="3600" selected class="bg-slate-950 text-white">1 hora</option>
                            <option value="10800" class="bg-slate-950 text-white">3 horas</option>
                            <option value="21600" class="bg-slate-950 text-white">6 horas</option>
                            <option value="43200" class="bg-slate-950 text-white">12 horas</option>
                            <option value="86400" class="bg-slate-950 text-white">24 horas</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-between bg-slate-900/70 border border-slate-800/80 rounded-xl px-3 py-2 text-xs">
                        <span class="text-[10px] text-slate-400 font-bold uppercase">Retenção Padrão:</span>
                        <select id="podcast-auto-retention-m" onchange="savePodcastAutoSyncSettingsMobile()" class="bg-transparent text-xs font-bold text-white outline-none">
                            <option value="5" selected class="bg-slate-950 text-white">5 últimos</option>
                            <option value="10" class="bg-slate-950 text-white">10 últimos</option>
                            <option value="15" class="bg-slate-950 text-white">15 últimos</option>
                            <option value="all" class="bg-slate-950 text-white">Todos</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <span class="text-[9px] text-slate-500" id="podcast-last-sync-time-m">Última checagem: Nunca</span>
                        <button
                            id="btn-auto-sync-now-m"
                            onclick="runPodcastAutoSyncNowMobile(this)"
                            class="px-2.5 py-1.5 bg-orange-500/10 border border-orange-500/20 hover:bg-orange-500/20 text-orange-400 font-bold rounded-lg text-[10px] flex items-center gap-1 cursor-pointer transition active:scale-95"
                        >
                            <i data-lucide="refresh-cw" class="w-3 h-3"></i> Sincronizar Todos
                        </button>
                    </div>
                </div>
                <div id="podcast-auto-sync-feedback-m" class="p-2.5 rounded-xl text-[10px] border border-emerald-500/20 bg-emerald-500/10 text-emerald-300 hidden"></div>
            </div>

            <!-- Admin Podcast Synchronizer Card -->
            <div class="admin-only bg-slate-950/40 p-4 border border-slate-900/60 rounded-2xl space-y-3 shadow-md">
                <h5 class="text-[10px] font-bold text-orange-400 tracking-widest uppercase flex items-center gap-1.5">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Sincronizar Novo Feed
                </h5>
                <div class="space-y-2">
                    <div class="flex flex-col gap-2">
                        <input
                            id="podcast-feed-input"
                            type="text"
                            placeholder="Endereço RSS..."
                            class="w-full bg-slate-900 border border-slate-800/80 focus:border-orange-500 rounded-xl px-3 py-2.5 text-xs outline-none transition font-semibold text-white placeholder-slate-500"
                        />
                        <div class="flex gap-2">
                            <div class="flex-1 flex items-center justify-between gap-2 bg-slate-900 border border-slate-800/80 rounded-xl px-3 py-2 text-xs">
                                <span class="text-[9px] text-slate-500 uppercase font-black tracking-wider whitespace-nowrap">Retenção:</span>
                                <select id="podcast-max-episodes" class="bg-transparent text-xs font-bold text-white outline-none">
                                    <option value="5" selected class="bg-slate-950 text-white">5 últimos</option>
                                    <option value="10" class="bg-slate-950 text-white">10 últimos</option>
                                    <option value="15" class="bg-slate-950 text-white">15 últimos</option>
                                    <option value="all" class="bg-slate-950 text-white">Todos</option>
                                </select>
                            </div>
                            <button
                                id="btn-sync-podcast"
                                onclick="runPodcastSync()"
                                class="bg-gradient-to-r from-orange-500 to-amber-600 px-4 font-extrabold text-white rounded-xl text-xs transition flex items-center justify-center cursor-pointer shadow-md"
                            >
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5 mr-1"></i> Sincronizar
                            </button>
                        </div>
                    </div>
                </div>
                <!-- Suggestions -->
                <div class="space-y-1.5 pt-1">
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-widest block pl-0.5">Sugestões (Podcast Addict):</span>
                    <div class="flex flex-wrap gap-1.5" id="mobile-podcast-suggestions">
                    </div>
                </div>
                <div id="podcast-status-msg" class="p-3 rounded-xl text-[10px] flex items-start gap-2 transition border border-yellow-500/20 bg-yellow-500/5 text-yellow-400 hidden"></div>
            </div>

            <!-- Library of Podcasts -->
            <div class="space-y-3">
                <h5 class="text-[10px] font-black tracking-widest uppercase text-slate-500 pl-1">Biblioteca</h5>
                <div id="podcasts-loading" class="py-10 text-center text-xs text-slate-500 flex flex-col items-center gap-1.5 font-mono">
                    <i data-lucide="loader" class="w-5 h-5 animate-spin text-orange-500"></i>
                    Carregando biblioteca...
                </div>
                <div id="podcasts-empty" class="text-center py-10 bg-slate-950/20 border border-slate-900 border-dashed rounded-2xl space-y-2.5 hidden">
                    <i data-lucide="headphones" class="w-10 h-10 text-slate-700 mx-auto"></i>
                    <p class="text-[11px] text-slate-500">Nenhum canal de Podcast sincronizado ainda.</p>
                </div>
                <div id="podcasts-grid" class="grid grid-cols-2 gap-3 pb-4"></div>
            </div>

            <!-- Detalhes do Canal -->
            <div id="podcast-details" class="bg-slate-950/65 p-4 rounded-2xl border border-slate-900/80 shadow-md space-y-4 hidden animate-fade-in">
                <div class="flex flex-col gap-3 pb-3 border-b border-slate-900/60">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-lg bg-slate-950 overflow-hidden shrink-0 border border-slate-900">
                            <img id="pod-detail-img" src="" class="w-full h-full object-cover">
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="text-[8px] bg-orange-500/15 text-orange-400 px-2 py-0.5 rounded-full font-bold uppercase tracking-wider">Episódios</span>
                            <h5 id="pod-detail-name" class="text-xs font-black text-white mt-0.5 truncate">Podcast</h5>
                        </div>
                        <button id="pod-play-all-btn" class="p-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl transition cursor-pointer flex items-center justify-center shrink-0">
                            <i data-lucide="play" class="w-3.5 h-3.5 fill-white text-white"></i>
                        </button>
                    </div>
                    <div class="admin-only flex items-center gap-2">
                        <div class="flex-1 flex items-center justify-between gap-2 bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-[10px]">
                            <span class="text-[9px] text-slate-500 uppercase font-black tracking-wider whitespace-nowrap">Retenção:</span>
                            <select id="pod-detail-limit" class="bg-transparent font-bold text-white outline-none">
                                <option value="5" class="bg-slate-950 text-white">5 últimos</option>
                                <option value="10" class="bg-slate-950 text-white">10 últimos</option>
                                <option value="15" class="bg-slate-950 text-white">15 últimos</option>
                                <option value="all" class="bg-slate-950 text-white">Todos</option>
                            </select>
                        </div>
                        <button id="pod-detail-update-btn" class="py-2 px-3 bg-slate-900 hover:bg-slate-850 border border-slate-800 text-orange-400 font-bold rounded-xl text-[10px] flex items-center justify-center gap-1 cursor-pointer transition select-none">
                            <i data-lucide="refresh-cw" class="w-3 h-3"></i> Atualizar
                        </button>
                        <button id="pod-detail-delete-btn" class="py-2 px-2.5 bg-slate-900 hover:bg-red-950/40 border border-slate-800 hover:border-red-900/50 text-slate-400 hover:text-red-400 font-bold rounded-xl text-[10px] flex items-center justify-center gap-1 cursor-pointer transition select-none" title="Excluir canal">
                            <i data-lucide="trash-2" class="w-3 h-3"></i>
                        </button>
                    </div>
                </div>
                <div id="pod-episodes-list" class="space-y-2 max-h-96 overflow-y-auto no-scrollbar"></div>
            </div>
        </section>

        <!-- SECTION 7: RADIOS -->
        <section id="pane-radios" class="pane space-y-4 hidden">
            <div class="border-b border-slate-900 pb-1.5 flex items-center justify-between">
                <div>
                    <h4 class="text-[10px] font-black uppercase text-emerald-400 tracking-wider">Rádios</h4>
                    <p class="text-[9px] text-slate-500">Estações de rádio on-line compiladas</p>
                </div>
                <div class="p-1 px-2.5 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 rounded-lg text-[9px] font-bold font-mono">
                    LIVE STREAM
                </div>
            </div>

            <!-- Admin Emissora Creator Card -->
            <div class="admin-only bg-slate-950/40 p-4 border border-slate-900/60 rounded-2xl space-y-3 shadow-md">
                <h5 class="text-[10px] font-bold text-emerald-400 tracking-widest uppercase flex items-center gap-1.5">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Cadastrar Nova Emissora
                </h5>
                <form onsubmit="handleAddRadioPhp(event)" class="space-y-2.5">
                    <div class="grid grid-cols-2 gap-2">
                        <input
                            id="radio-name-input"
                            type="text"
                            required
                            placeholder="Nome..."
                            class="w-full bg-slate-900 border border-slate-800/80 focus:border-emerald-500 rounded-xl px-2.5 py-2 text-xs outline-none transition font-semibold text-white placeholder-slate-500"
                        />
                        <input
                            id="radio-url-input"
                            type="text"
                            required
                            placeholder="Stream M3U..."
                            class="w-full bg-slate-900 border border-slate-800/80 focus:border-emerald-500 rounded-xl px-2.5 py-2 text-xs outline-none transition font-semibold text-white placeholder-slate-500"
                        />
                    </div>
                    <button
                        type="submit"
                        id="btn-add-radio"
                        class="w-full bg-gradient-to-r from-emerald-500 to-teal-600 font-extrabold text-white rounded-xl py-2 text-xs tracking-wide transition flex items-center justify-center gap-1.5 cursor-pointer shadow-md"
                    >
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i> Adicionar Rádio
                    </button>
                </form>
                
                <!-- Suggestions -->
                <div class="space-y-1.5 pt-1">
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-widest block pl-0.5">Sugestões (M3U - radios.com.br):</span>
                    <div class="flex flex-wrap gap-1.5" id="mobile-radio-suggestions">
                    </div>
                </div>
                
                <div id="radio-status-msg" class="p-3 rounded-xl text-[10px] flex items-start gap-2.5 transition border border-yellow-500/20 bg-yellow-500/5 text-yellow-400 hidden"></div>
            </div>

            <!-- Radios Grid -->
            <div class="space-y-3">
                <h5 class="text-[10px] font-black tracking-widest uppercase text-slate-500 pl-1">Emissoras Cadastradas</h5>
                <div id="radios-loading" class="py-10 text-center text-xs text-slate-500 flex flex-col items-center gap-1.5 font-mono">
                    <i data-lucide="loader" class="w-5 h-5 animate-spin text-emerald-500"></i>
                    Carregando emissoras...
                </div>
                <div id="radios-empty" class="text-center py-10 bg-slate-950/20 border border-slate-900 border-dashed rounded-2xl space-y-2.5 hidden">
                    <i data-lucide="radio" class="w-10 h-10 text-slate-700 mx-auto animate-pulse"></i>
                    <p class="text-[11px] text-slate-500">Nenhuma emissora cadastrada ainda.</p>
                </div>
                <div id="radios-grid" class="grid grid-cols-1 gap-3 pb-6"></div>
            </div>
        </section>

        <!-- SECTION: SHOWS (MOBILE) -->
        <section id="pane-shows" class="pane space-y-4 hidden">
            <div class="flex items-center justify-between gap-2 bg-slate-950/60 border border-slate-900 rounded-2xl p-3.5">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-violet-500/15 text-violet-400 flex items-center justify-center">
                        <i data-lucide="tv" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-white">Shows</h3>
                        <p id="m-shows-stats" class="text-[10px] text-slate-400">Carregando...</p>
                    </div>
                </div>
                <button type="button" onclick="loadMobileVideos('shows', true)" class="p-2 bg-slate-900 border border-slate-800 rounded-xl text-slate-300 cursor-pointer">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                </button>
            </div>
            <div id="m-shows-breadcrumb" class="hidden flex items-center justify-between gap-2 bg-violet-500/10 border border-violet-500/20 px-3 py-2 rounded-xl">
                <button type="button" onclick="clearMobileVideoArtist('shows')" class="text-xs font-bold text-violet-300 flex items-center gap-1 cursor-pointer">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Artistas
                </button>
                <span id="m-shows-artist-name" class="text-xs font-black text-white truncate"></span>
            </div>
            <div id="m-shows-grid" class="grid grid-cols-2 gap-3 pb-6"></div>
        </section>

        <!-- SECTION: CLIPES (MOBILE) -->
        <section id="pane-clipes" class="pane space-y-4 hidden">
            <div class="flex items-center justify-between gap-2 bg-slate-950/60 border border-slate-900 rounded-2xl p-3.5">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-fuchsia-500/15 text-fuchsia-400 flex items-center justify-center">
                        <i data-lucide="clapperboard" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-white">Clipes</h3>
                        <p id="m-clipes-stats" class="text-[10px] text-slate-400">Carregando...</p>
                    </div>
                </div>
                <button type="button" onclick="loadMobileVideos('clips', true)" class="p-2 bg-slate-900 border border-slate-800 rounded-xl text-slate-300 cursor-pointer">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                </button>
            </div>
            <div id="m-clipes-breadcrumb" class="hidden flex items-center justify-between gap-2 bg-fuchsia-500/10 border border-fuchsia-500/20 px-3 py-2 rounded-xl">
                <button type="button" onclick="clearMobileVideoArtist('clips')" class="text-xs font-bold text-fuchsia-300 flex items-center gap-1 cursor-pointer">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Artistas
                </button>
                <span id="m-clipes-artist-name" class="text-xs font-black text-white truncate"></span>
            </div>
            <div id="m-clipes-grid" class="grid grid-cols-2 gap-3 pb-6"></div>
        </section>

    </main>

    <!-- MODAL PLAYER DE VÍDEO MOBILE -->
    <div id="mobile-video-modal" class="fixed inset-0 z-[150] bg-black/95 hidden flex flex-col p-3 overflow-y-auto">
        <div id="mobile-video-header" class="flex items-center justify-between gap-2 pb-2.5 shrink-0">
            <div class="min-w-0">
                <h4 id="mobile-video-title" class="text-sm font-black text-white truncate">Vídeo</h4>
                <p id="mobile-video-artist" class="text-[11px] text-slate-400 truncate"></p>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" id="mobile-video-expand-btn" onclick="toggleMobileVideoExpanded()" class="p-2 bg-slate-900 border border-slate-700 text-slate-200 rounded-xl cursor-pointer" title="Tela Completa mantendo capítulos">
                    <span id="mobile-video-expand-icon-wrap" class="inline-flex"><i data-lucide="maximize-2" class="w-4 h-4"></i></span>
                </button>
                <button type="button" onclick="closeMobileVideoPlayer()" class="p-2 bg-rose-500/20 text-rose-300 rounded-xl cursor-pointer shrink-0">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
        </div>
        <div id="mobile-video-stage" oncontextmenu="openMobileVideoContextMenu(event)" ontouchstart="wakeMobileVideoFsOverlay()" onmousemove="wakeMobileVideoFsOverlay()" class="relative w-full bg-black rounded-xl overflow-hidden flex items-center justify-center shrink-0">
            <video id="mobile-video-el" class="w-full max-h-[48vh] rounded-xl bg-black mob-video-contain" controls playsinline preload="metadata"></video>
            <div id="mobile-video-mode-toast" class="pointer-events-none hidden absolute top-3 left-1/2 -translate-x-1/2 z-30 px-3 py-1 rounded-full bg-black/80 border border-white/15 text-[11px] font-bold text-white shadow-xl max-w-[85%] truncate"></div>
            <div id="mobile-video-mtv-card" class="hidden" aria-live="polite">
                <div class="mob-mtv-shell">
                    <div class="mob-mtv-bar"></div>
                    <div class="mob-mtv-lines">
                        <div class="mob-mtv-kicker">
                            <span id="mobile-video-mtv-tag" class="mob-mtv-tag">CAP. 01</span>
                            <span class="mob-mtv-eq" aria-hidden="true"><span></span><span></span><span></span></span>
                            <span id="mobile-video-mtv-time" class="mob-mtv-time">00:00</span>
                        </div>
                        <div id="mobile-video-mtv-artist" class="mob-mtv-artist"></div>
                        <div id="mobile-video-mtv-title" class="mob-mtv-title"></div>
                        <div id="mobile-video-mtv-show" class="mob-mtv-show"></div>
                    </div>
                </div>
            </div>
            <div id="mobile-video-chapter-subtitle-overlay" class="pointer-events-none hidden absolute bottom-12 inset-x-3 z-20 flex justify-center">
                <div id="mobile-video-chapter-subtitle-text" class="bg-black/80 text-white text-xs sm:text-sm font-semibold leading-snug px-3 py-1.5 rounded-xl border border-white/15 shadow-xl max-w-[92%] text-center whitespace-pre-line"></div>
            </div>
            <div id="mobile-video-fs-overlay" class="hidden absolute top-3 right-3 z-30 flex items-center gap-1.5 transition-opacity duration-300">
                <div id="mobile-video-fs-ch-nav" class="hidden items-center gap-0.5 bg-black/75 border border-white/20 rounded-xl p-0.5 shadow-lg">
                    <button type="button" onclick="event.stopPropagation(); jumpMobileAdjacentChapter(-1);" class="p-1.5 rounded-lg text-violet-200 hover:bg-violet-500/30 cursor-pointer" title="Capítulo Anterior">
                        <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
                    </button>
                    <button type="button" onclick="event.stopPropagation(); jumpMobileAdjacentChapter(1);" class="p-1.5 rounded-lg text-violet-200 hover:bg-violet-500/30 cursor-pointer" title="Próximo Capítulo">
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
                <button type="button" id="mobile-video-fs-cc-btn" onclick="event.stopPropagation(); toggleMobileChapterSubtitles();" class="hidden px-2.5 py-1.5 rounded-xl bg-sky-600/85 text-white border border-sky-300/40 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer shadow-lg">
                    <i data-lucide="subtitles" class="w-3.5 h-3.5"></i>
                    <span id="mobile-video-fs-cc-label">CC</span>
                </button>
                <button type="button" id="mobile-video-fs-stretch-btn" onclick="event.stopPropagation(); cycleMobileVideoAspectMode();" class="px-2.5 py-1.5 rounded-xl bg-black/75 text-white border border-white/20 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer shadow-lg">
                    <i data-lucide="move-horizontal" class="w-3.5 h-3.5 text-emerald-400"></i>
                    <span id="mobile-video-fs-stretch-label">Original</span>
                </button>
                <button type="button" onclick="event.stopPropagation(); toggleMobileVideoFullscreen();" class="px-2.5 py-1.5 rounded-xl bg-black/75 text-white border border-white/20 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer shadow-lg">
                    <i data-lucide="minimize" class="w-3.5 h-3.5"></i>
                    <span>Sair</span>
                </button>
            </div>
            <div id="mobile-video-context-menu" onclick="event.stopPropagation()" oncontextmenu="event.preventDefault(); event.stopPropagation();" class="hidden absolute z-50 w-64 max-w-[90vw] bg-[#090f1d]/95 border border-slate-700/90 rounded-2xl shadow-2xl backdrop-blur-xl overflow-hidden text-left select-none"></div>
        </div>
        <div id="mobile-video-ac3-warning" class="hidden mt-2 px-3 py-2 rounded-xl bg-amber-500/15 border border-amber-500/35 text-amber-200 text-[11px] leading-snug shrink-0"></div>
        <div id="mobile-video-seek-wrap" class="hidden mt-2 flex items-center gap-2 text-[10px] font-mono text-slate-300 shrink-0 px-1">
            <span id="mobile-video-seek-cur" class="w-11 text-right shrink-0">00:00</span>
            <input type="range" id="mobile-video-seek-range" min="0" max="100" value="0" step="1" onchange="seekMobileTranscodedVideo(this.value)" oninput="previewMobileTranscodedSeek(this.value)" class="flex-1 accent-violet-500 h-1.5 bg-slate-800 rounded-lg">
            <span id="mobile-video-seek-dur" class="w-11 shrink-0">00:00</span>
        </div>
        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 shrink-0 px-1">
            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                <span id="mobile-video-audio-badge" class="hidden px-2 py-0.5 rounded-md text-[10px] font-bold border"></span>
                <select id="mobile-video-audio-track" onchange="changeMobileVideoAudioTrack(this.value)" class="hidden bg-slate-900 border border-slate-700 text-slate-200 rounded-lg px-2 py-1 text-[10px] font-semibold outline-none"></select>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" id="mobile-video-stretch-btn" onclick="cycleMobileVideoAspectMode()" class="px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-700 text-slate-200 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer">
                    <i data-lucide="move-horizontal" class="w-3.5 h-3.5"></i>
                    <span id="mobile-video-stretch-label">Original</span>
                </button>
                <button type="button" id="mobile-video-fs-btn" onclick="toggleMobileVideoFullscreen()" class="px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-700 text-slate-200 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer">
                    <i data-lucide="maximize" class="w-3.5 h-3.5"></i>
                    <span>Cheia</span>
                </button>
                <button type="button" id="mobile-video-cc-btn" onclick="toggleMobileChapterSubtitles()" class="hidden px-2.5 py-1 rounded-lg bg-sky-500/20 border border-sky-500/40 text-sky-200 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer">
                    <i data-lucide="subtitles" class="w-3.5 h-3.5"></i>
                    <span id="mobile-video-cc-label">CC</span>
                </button>
                <button type="button" id="mobile-video-download-srt-btn" onclick="downloadMobileFullShowSubtitle('auto')" class="hidden px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-500/35 text-emerald-300 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer" title="Baixar legenda do show inteiro (.SRT)">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                    <span>.SRT</span>
                </button>
                <button type="button" id="mobile-video-chapters-btn" onclick="toggleMobileVideoChapters()" class="hidden px-2.5 py-1 rounded-lg bg-violet-500/20 border border-violet-500/35 text-violet-200 text-[11px] font-bold inline-flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="list-video" class="w-3.5 h-3.5"></i>
                    <span>Capítulos</span>
                    <span id="mobile-video-chapters-count" class="px-1.5 py-0.5 rounded bg-violet-500/30 text-[10px] font-mono leading-none">0</span>
                </button>
            </div>
        </div>

        <!-- CAPÍTULOS DO SHOW (MOBILE) -->
        <div id="mobile-video-chapters-panel" class="hidden mt-3 bg-[#090f1d] border border-slate-800/90 rounded-2xl overflow-hidden flex flex-col flex-1 min-h-[180px]">
            <div class="px-3.5 py-2.5 border-b border-slate-800/80 bg-slate-950/70 flex items-center justify-between gap-2 shrink-0">
                <span class="text-[11px] font-black uppercase tracking-wider text-violet-300">Capítulos do Show</span>
                <button type="button" id="mobile-video-ch-add-toggle" onclick="toggleMobileChapterForm()" class="hidden px-2 py-1 rounded-lg bg-violet-600 text-white text-[10px] font-bold inline-flex items-center gap-1 cursor-pointer">
                    <i data-lucide="plus" class="w-3 h-3"></i> Novo
                </button>
            </div>
            <div id="mobile-show-subtitle-bar" class="hidden px-3.5 py-2 border-b border-slate-800/80 bg-slate-950/50 flex items-center justify-between gap-2 shrink-0">
                <span id="mobile-show-subtitle-status" class="text-[10px] font-bold text-slate-300 truncate">Legenda do show inteiro</span>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" id="mobile-show-subtitle-dl-btn" onclick="downloadMobileFullShowSubtitle('auto')" class="hidden px-2 py-1 rounded-md bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 text-[10px] font-bold inline-flex items-center gap-1 cursor-pointer" title="Baixar legenda do show inteiro (.SRT)">
                        <i data-lucide="download" class="w-3 h-3"></i> Baixar .SRT
                    </button>
                    <button type="button" id="mobile-show-subtitle-edit-btn" onclick="toggleMobileShowSubtitleForm()" class="hidden px-2 py-1 rounded-md bg-sky-500/15 text-sky-300 border border-sky-500/30 text-[10px] font-bold cursor-pointer">
                        <span id="mobile-show-subtitle-edit-label">+ .SRT Show</span>
                    </button>
                </div>
            </div>
            <div id="mobile-show-subtitle-form" class="hidden p-3 border-b border-slate-800/80 bg-slate-950/95 space-y-2 shrink-0">
                <div class="flex flex-wrap items-center gap-1.5">
                    <input type="file" id="mobile-show-subtitle-file-input" accept=".srt,.vtt,.lrc,.txt" class="hidden" onchange="handleMobileShowSubtitleFileSelect(this)">
                    <button type="button" onclick="document.getElementById('mobile-show-subtitle-file-input')?.click()" class="px-2 py-1 rounded-md bg-sky-500/15 text-sky-300 border border-sky-500/30 text-[10px] font-bold cursor-pointer">Importar .SRT/.VTT</button>
                    <button type="button" id="mobile-show-subtitle-merge-btn" onclick="mergeMobileChaptersIntoShowSubtitle()" class="hidden px-2 py-1 rounded-md bg-violet-500/15 text-violet-300 border border-violet-500/30 text-[10px] font-bold cursor-pointer">Unir Capítulos</button>
                    <button type="button" id="mobile-show-subtitle-delete-btn" onclick="deleteMobileFullShowSubtitle()" class="hidden px-2 py-1 rounded-md bg-rose-500/15 text-rose-300 border border-rose-500/30 text-[10px] font-bold cursor-pointer">Remover</button>
                </div>
                <textarea id="mobile-show-subtitle-input" rows="3" placeholder="Cole ou importe a legenda .SRT, .VTT ou .LRC do show inteiro..." class="w-full bg-slate-900 border border-slate-800 focus:border-sky-500 rounded-lg px-2.5 py-1.5 text-[11px] font-mono text-slate-100 outline-none resize-y"></textarea>
                <div class="flex items-center justify-end gap-1.5">
                    <button type="button" onclick="toggleMobileShowSubtitleForm(false)" class="px-2.5 py-1.5 rounded-lg bg-slate-900 text-slate-400 text-[11px] font-bold cursor-pointer">Cancelar</button>
                    <button type="button" onclick="saveMobileFullShowSubtitle()" class="px-3 py-1.5 rounded-lg bg-sky-600 text-white text-[11px] font-bold cursor-pointer">Salvar .SRT</button>
                </div>
            </div>
            <div id="mobile-video-ch-form" class="hidden p-3 border-b border-slate-800/80 bg-slate-950/90 space-y-2 shrink-0">
                <input type="text" id="mobile-ch-title-input" maxlength="160" placeholder="Nome do capítulo ou música..." class="w-full bg-slate-900 border border-slate-800 focus:border-violet-500 rounded-lg px-2.5 py-1.5 text-xs text-white outline-none">
                <div class="flex items-center gap-1.5">
                    <input type="text" id="mobile-ch-time-input" placeholder="00:00 ou 1:05:30" class="flex-1 min-w-0 bg-slate-900 border border-slate-800 focus:border-violet-500 rounded-lg px-2.5 py-1.5 text-xs font-mono text-white outline-none">
                    <button type="button" onclick="fillMobileCurrentChapterTime()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 text-sky-300 border border-slate-700 text-[10px] font-bold cursor-pointer shrink-0">Atual</button>
                </div>
                <div class="space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-sky-300">Legenda (opcional)</span>
                        <div class="flex items-center gap-1">
                            <input type="file" id="mobile-ch-subtitle-file-input" accept=".srt,.vtt,.lrc,.txt" class="hidden" onchange="handleMobileChapterSubtitleFileSelect(this)">
                            <button type="button" onclick="document.getElementById('mobile-ch-subtitle-file-input')?.click()" class="px-2 py-0.5 rounded-md bg-sky-500/15 text-sky-300 border border-sky-500/30 text-[10px] font-bold cursor-pointer">Arquivo .SRT/.VTT</button>
                            <button type="button" onclick="clearMobileChapterSubtitleInput()" class="px-1.5 py-0.5 rounded-md bg-slate-800 text-slate-400 text-[10px] font-bold cursor-pointer">Limpar</button>
                        </div>
                    </div>
                    <textarea id="mobile-ch-subtitle-input" rows="2" placeholder="Legenda/nota do capítulo ou cole/importe .SRT, .VTT ou .LRC..." class="w-full bg-slate-900 border border-slate-800 focus:border-sky-500 rounded-lg px-2.5 py-1.5 text-[11px] font-mono text-slate-100 outline-none resize-y"></textarea>
                </div>
                <div class="flex items-center justify-end gap-1.5">
                    <button type="button" onclick="closeMobileChapterForm()" class="px-2.5 py-1.5 rounded-lg bg-slate-900 text-slate-400 text-[11px] font-bold cursor-pointer">Cancelar</button>
                    <button type="button" onclick="saveMobileVideoChapter()" class="px-3 py-1.5 rounded-lg bg-violet-600 text-white text-[11px] font-bold cursor-pointer">Salvar</button>
                </div>
            </div>
            <div id="mobile-video-chapters-status" class="hidden mx-3 mt-2 px-2.5 py-1.5 rounded-lg text-[10px] font-semibold border shrink-0"></div>
            <div id="mobile-video-chapters-list" class="p-2.5 space-y-1.5 overflow-y-auto flex-1"></div>
        </div>
    </div>

    <!-- FLOATING ALBUM COMPACT BOTTOM SHEET / COMPONENT -->
    <div id="album-sheet" class="fixed inset-0 z-40 bg-black/70 backdrop-blur-sm hidden flex items-end">
        <div class="bg-[#0c1424] border-t border-slate-800/60 rounded-t-[2.5rem] w-full max-h-[82vh] flex flex-col bottom-sheet bottom-sheet-hidden shadow-2xl overflow-hidden">
            <!-- Sheet Puller Indicator -->
            <div class="w-12 h-1 bg-slate-700/60 rounded-full mx-auto my-3 shrink-0"></div>

            <div class="flex items-center justify-between px-6 pb-2 border-b border-slate-900/60">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-sky-500/10 flex items-center justify-center text-sky-400 shrink-0">
                        <i data-lucide="disc" class="w-4 h-4 text-sky-400"></i>
                    </span>
                    <div>
                        <h4 id="sheet-album-title" class="text-xs font-black text-white truncate max-w-[200px]">Álbum</h4>
                        <p id="sheet-album-artist" class="text-[9px] text-sky-400 font-semibold truncate max-w-[200px]">Artista</p>
                    </div>
                </div>
                <button onclick="closeAlbumSheet()" class="p-1.5 bg-slate-900 hover:bg-slate-850 text-slate-400 hover:text-white rounded-xl text-xs cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Buttons toolbar inside Album Sheet -->
            <div class="p-4 grid grid-cols-2 gap-2 border-b border-slate-900/40 shrink-0">
                <button id="sheet-play-all" class="py-2.5 bg-sky-500 hover:bg-sky-600 text-white rounded-xl text-[10px] font-black transition flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap">
                    <i data-lucide="play" class="w-3 h-3 fill-white text-white"></i> Tocar
                </button>
                <button id="sheet-shuffle" class="py-2.5 bg-slate-900 hover:bg-slate-800 text-slate-400 hover:text-white border border-slate-800 rounded-xl text-[10px] font-bold transition flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap">
                    <i data-lucide="shuffle" class="w-3 h-3"></i> Aleatório
                </button>
            </div>

            <!-- List inside sheet -->
            <div class="overflow-y-auto p-4 space-y-1 custom-scroll" id="sheet-tracks-container">
                <!-- Populated dynamically via JS -->
            </div>
        </div>
    </div>

    <!-- FLOATING ARTIST COMPACT BOTTOM SHEET -->
    <div id="artist-sheet" class="fixed inset-0 z-40 bg-black/70 backdrop-blur-sm hidden flex items-end">
        <div class="bg-[#0c1424] border-t border-slate-800/60 rounded-t-[2.5rem] w-full max-h-[82vh] flex flex-col bottom-sheet bottom-sheet-hidden shadow-2xl overflow-hidden">
            <!-- Sheet Puller Indicator -->
            <div class="w-12 h-1 bg-slate-700/60 rounded-full mx-auto my-3 shrink-0"></div>

            <div class="flex items-center justify-between px-6 pb-2 border-b border-slate-900/60 shrink-0">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-sky-500/10 flex items-center justify-center text-sky-400 shrink-0">
                        <i data-lucide="users" class="w-4 h-4 text-sky-400"></i>
                    </span>
                    <div>
                        <h4 id="sheet-artist-title" class="text-xs font-black text-white truncate max-w-[200px]">Artista</h4>
                        <p class="text-[9px] text-sky-450 font-semibold tracking-wider">ÁLBUNS RELACIONADOS</p>
                    </div>
                </div>
                <button onclick="closeArtistSheet()" class="p-1.5 bg-slate-900 hover:bg-slate-850 text-slate-400 hover:text-white rounded-xl text-xs cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Artist Quick Actions -->
            <div class="flex gap-2 px-4 py-2.5 border-b border-slate-900/40 shrink-0 bg-slate-950/20 select-none">
                <button id="artist-btn-play" class="flex-1 py-2 px-2 bg-sky-500 hover:bg-sky-600 font-bold text-white rounded-xl text-[10px] uppercase tracking-wider flex items-center justify-center gap-1.5 cursor-pointer transition select-none h-9 whitespace-nowrap shadow-md shadow-sky-500/10">
                    <i data-lucide="play" class="w-3.5 h-3.5 fill-current text-white"></i> Tocar Músicas
                </button>
                <button id="artist-btn-random-album" class="flex-1 py-2 px-2 bg-indigo-600 hover:bg-indigo-500 font-bold text-white rounded-xl text-[10px] uppercase tracking-wider flex items-center justify-center gap-1.5 cursor-pointer transition select-none h-9 whitespace-nowrap shadow-md shadow-indigo-600/10">
                    <i data-lucide="disc" class="w-3.5 h-3.5 text-white"></i> Álbum Aleatório
                </button>
                <button id="artist-btn-random" class="flex-1 py-2 px-2 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 font-bold rounded-xl text-[10px] uppercase tracking-wider flex items-center justify-center gap-1.5 cursor-pointer transition select-none h-9 whitespace-nowrap">
                    <i data-lucide="shuffle" class="w-3.5 h-3.5 text-sky-400"></i> Aleatório
                </button>
            </div>

            <!-- Content scroll inside artist sheet -->
            <div class="overflow-y-auto p-4 space-y-4 custom-scroll flex-1">
                <!-- Top tracks section from Last.fm -->
                <div id="sheet-artist-top-tracks-section" class="hidden space-y-2">
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-900/60">
                        <div class="flex items-center gap-1.5">
                            <span class="p-1 rounded bg-rose-500/10 text-rose-400">
                                <i data-lucide="flame" class="w-3.5 h-3.5"></i>
                            </span>
                            <h5 class="text-[10px] font-black uppercase text-white tracking-wider">Top Músicas (Last.fm)</h5>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button onclick="window.playMobileTop10(false)" class="p-1 px-2 bg-sky-500 text-white rounded-lg text-[9px] font-bold flex items-center gap-1">
                                <i data-lucide="play" class="w-2.5 h-2.5 fill-current"></i> Tocar Top 10
                            </button>
                            <button onclick="window.playMobileTop10(true)" class="p-1 px-1.5 bg-slate-900 text-slate-300 rounded-lg text-[9px] border border-slate-800">
                                <i data-lucide="shuffle" class="w-2.5 h-2.5 text-sky-400"></i>
                            </button>
                        </div>
                    </div>
                    <div id="sheet-artist-top-tracks-list" class="space-y-1"></div>
                </div>

                <!-- Albums list -->
                <div>
                    <h5 class="text-[10px] font-black uppercase text-slate-400 tracking-wider mb-2">Discografia por Tipo</h5>
                    <div class="space-y-4" id="sheet-artist-albums-container">
                        <!-- Populated dynamically via JS -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FLOATING ARTIST TOP 10 BOTTOM SHEET -->
    <div id="mobile-artist-top10-sheet" onclick="if (event.target === this) window.closeMobileArtistTop10Sheet()" class="fixed inset-0 z-[45] bg-black/75 backdrop-blur-sm hidden flex items-end">
        <div class="bg-[#0c1424] border-t border-slate-800/60 rounded-t-[2rem] w-full max-h-[85vh] flex flex-col bottom-sheet shadow-2xl overflow-hidden">
            <div class="w-12 h-1 bg-slate-700/60 rounded-full mx-auto my-2.5 shrink-0"></div>

            <div class="flex items-center justify-between px-5 pb-3 border-b border-slate-900/60 shrink-0 gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-rose-500/15 border border-rose-500/25 flex items-center justify-center text-rose-400 shrink-0">
                        <i data-lucide="flame" class="w-4 h-4"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <h4 id="mobile-top10-title" class="text-xs font-black text-white truncate">Top 10</h4>
                            <span id="mobile-top10-badge" class="text-[8px] font-mono uppercase font-bold px-1.5 py-0.5 rounded bg-rose-500/15 text-rose-300 border border-rose-500/25 shrink-0">Last.fm</span>
                        </div>
                        <p id="mobile-top10-subtitle" class="text-[9px] text-slate-400 truncate mt-0.5">Carregando músicas...</p>
                    </div>
                </div>
                <button type="button" onclick="window.closeMobileArtistTop10Sheet()" class="p-1.5 bg-slate-900 text-slate-400 hover:text-white rounded-xl cursor-pointer shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="flex items-center gap-2 px-4 py-2.5 border-b border-slate-900/50 bg-slate-950/30 shrink-0">
                <button type="button" id="mobile-top10-play-btn" onclick="window.playMobileSheetTop10(false)" disabled class="flex-1 py-2 px-2 bg-sky-500 hover:bg-sky-600 disabled:opacity-40 text-white rounded-xl text-[10px] font-black uppercase tracking-wider flex items-center justify-center gap-1.5 cursor-pointer">
                    <i data-lucide="play" class="w-3 h-3 fill-current"></i> Tocar Top 10
                </button>
                <button type="button" id="mobile-top10-shuffle-btn" onclick="window.playMobileSheetTop10(true)" disabled class="py-2 px-3 bg-slate-900 border border-slate-800 disabled:opacity-40 text-slate-200 rounded-xl text-[10px] font-bold flex items-center justify-center gap-1 cursor-pointer">
                    <i data-lucide="shuffle" class="w-3 h-3 text-sky-400"></i>
                </button>
                <button type="button" onclick="window.openArtistFromMobileTop10()" class="py-2 px-3 bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 rounded-xl text-[10px] font-bold flex items-center justify-center gap-1 cursor-pointer">
                    <i data-lucide="user" class="w-3 h-3"></i> Artista
                </button>
            </div>

            <div id="mobile-top10-list" class="overflow-y-auto p-4 space-y-1.5 custom-scroll flex-1"></div>
        </div>
    </div>

    <!-- FLOATING CONFIGURATION BOTTOM SHEET (THEME & PASSWORD CHANGER) -->
    <div id="config-sheet" class="fixed inset-0 z-40 bg-black/70 backdrop-blur-sm hidden flex items-end">
        <div class="bg-[#0c1424] border-t border-slate-800/60 rounded-t-[2.5rem] w-full max-h-[85vh] flex flex-col bottom-sheet bottom-sheet-hidden shadow-2xl overflow-hidden">
            <!-- Sheet Puller Indicator -->
            <div class="w-12 h-1 bg-slate-700/60 rounded-full mx-auto my-3 shrink-0"></div>
 
            <div class="flex items-center justify-between px-6 pb-2 border-b border-slate-900/60 shrink-0">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-sky-500/10 flex items-center justify-center text-sky-400 shrink-0">
                        <i data-lucide="settings" class="w-4 h-4 text-sky-400"></i>
                    </span>
                    <div>
                        <h4 class="text-xs font-black text-white" data-i18n="m-config-title">Configurações</h4>
                        <p class="text-[9px] text-sky-450 font-semibold tracking-wider uppercase" data-i18n="m-config-sub">TEMA E ALTERAR SENHA</p>
                    </div>
                </div>
                <button onclick="closeConfigSheet()" class="p-1.5 bg-slate-900 hover:bg-slate-850 text-slate-400 hover:text-white rounded-xl text-xs cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
 
            <!-- Content Area inside Config Sheet -->
            <div class="overflow-y-auto p-6 space-y-6 custom-scroll flex-grow pb-12">
                <!-- Theme Selector Subsection -->
                <div class="space-y-3">
                    <h5 class="text-[10px] font-black uppercase text-slate-400 tracking-wider flex items-center gap-1.5">
                        <i data-lucide="sparkles" class="w-3.5 h-3.5 text-sky-400"></i> <span data-i18n="m-theme-title">Tema de Destaque</span>
                    </h5>
                    <div class="grid grid-cols-2 gap-2">
                        <button onclick="selectMobileTheme('default')" id="mtheme-default" class="p-3 rounded-2xl bg-slate-950/40 border border-slate-900 flex items-center gap-2 text-left active:scale-95 transition">
                            <span class="w-3.5 h-3.5 rounded-full bg-sky-500 block shrink-0"></span>
                            <span class="text-[10px] text-white font-bold" data-i18n="m-theme-celeste">Celeste</span>
                        </button>
                        <button onclick="selectMobileTheme('emerald')" id="mtheme-emerald" class="p-3 rounded-2xl bg-slate-950/40 border border-slate-900 flex items-center gap-2 text-left active:scale-95 transition">
                            <span class="w-3.5 h-3.5 rounded-full bg-emerald-500 block shrink-0"></span>
                            <span class="text-[10px] text-white font-bold" data-i18n="m-theme-esmeralda">Esmeralda</span>
                        </button>
                        <button onclick="selectMobileTheme('rose')" id="mtheme-rose" class="p-3 rounded-2xl bg-slate-950/40 border border-slate-900 flex items-center gap-2 text-left active:scale-95 transition">
                            <span class="w-3.5 h-3.5 rounded-full bg-rose-500 block shrink-0"></span>
                            <span class="text-[10px] text-white font-bold" data-i18n="m-theme-rosa">Rosa</span>
                        </button>
                        <button onclick="selectMobileTheme('amber')" id="mtheme-amber" class="p-3 rounded-2xl bg-slate-950/40 border border-slate-900 flex items-center gap-2 text-left active:scale-95 transition">
                            <span class="w-3.5 h-3.5 rounded-full bg-amber-500 block shrink-0"></span>
                            <span class="text-[10px] text-white font-bold" data-i18n="m-theme-ambar">Âmbar</span>
                        </button>
                        <button onclick="selectMobileTheme('violet')" id="mtheme-violet" class="p-3 rounded-2xl bg-slate-950/40 border border-slate-900 flex items-center gap-2 text-left active:scale-95 transition">
                            <span class="w-3.5 h-3.5 rounded-full bg-violet-500 block shrink-0"></span>
                            <span class="text-[10px] text-white font-bold" data-i18n="m-theme-violeta">Violeta</span>
                        </button>
                        <button onclick="selectMobileTheme('crimson')" id="mtheme-crimson" class="p-3 rounded-2xl bg-slate-950/40 border border-slate-900 flex items-center gap-2 text-left active:scale-95 transition">
                            <span class="w-3.5 h-3.5 rounded-full bg-rose-600 block shrink-0"></span>
                            <span class="text-[10px] text-white font-bold" data-i18n="m-theme-rubi">Rubi</span>
                        </button>
                    </div>
                    <button onclick="saveMobileTheme()" class="w-full mt-3 py-2.5 bg-gradient-to-r from-sky-500 to-indigo-600 hover:from-sky-600 hover:to-indigo-700 text-white font-bold rounded-2xl text-[11px] uppercase tracking-wider shadow-lg transition active:scale-98 flex items-center justify-center gap-1.5 cursor-pointer" data-i18n="m-theme-apply">
                        <i data-lucide="check" class="w-4 h-4"></i> Aplicar Tema
                    </button>
                </div>

                <!-- CUSTOM LAYOUT COLOR FOR MOBILE -->
                <div class="space-y-3 pt-4 border-t border-slate-900 text-left">
                    <h5 class="text-[10px] font-black uppercase text-slate-400 tracking-wider flex items-center gap-1.5">
                        <i data-lucide="sliders" class="w-3.5 h-3.5 text-sky-400"></i> Personalizar Cor do Layout
                    </h5>
                    <p class="text-[10px] text-slate-400 leading-normal">
                        Mude a cor de fundo do sidebar, de reprodução e top simultaneamente para sintonizar o seu layout.
                    </p>
                    
                    <!-- Quick Presets -->
                    <div class="flex flex-wrap gap-2 pt-1">
                        <button
                            type="button"
                            onclick="applyMobileLayoutColor('#020617')"
                            class="px-2.5 py-1.5 text-[9px] uppercase tracking-wider font-bold rounded-xl border border-slate-900 bg-slate-100/5 text-slate-300 active:scale-95 transition cursor-pointer"
                        >
                            Slate
                        </button>
                        <button
                            type="button"
                            onclick="applyMobileLayoutColor('#000000')"
                            class="px-2.5 py-1.5 text-[9px] uppercase tracking-wider font-bold rounded-xl border border-slate-900 bg-black text-slate-300 active:scale-95 transition cursor-pointer"
                        >
                            Preto
                        </button>
                        <button
                            type="button"
                            onclick="applyMobileLayoutColor('#09101d')"
                            class="px-2.5 py-1.5 text-[9px] uppercase tracking-wider font-bold rounded-xl border border-slate-900 bg-[#09101d] text-slate-300 active:scale-95 transition cursor-pointer"
                        >
                            Naval
                        </button>
                        <button
                            type="button"
                            onclick="applyMobileLayoutColor('#0c0517')"
                            class="px-2.5 py-1.5 text-[9px] uppercase tracking-wider font-bold rounded-xl border border-slate-900 bg-[#0c0517] text-slate-300 active:scale-95 transition cursor-pointer"
                        >
                            Roxo
                        </button>
                    </div>

                    <!-- Picker Controls -->
                    <div class="flex items-center gap-2 pt-2 bg-slate-950/40 border border-slate-900/60 p-3 rounded-2xl">
                        <input
                            type="color"
                            id="m-layout-bg-picker"
                            oninput="onMobileLayoutBgLiveChange(this.value)"
                            class="w-10 h-7 rounded bg-transparent border-0 cursor-pointer shrink-0"
                        />
                        <input
                            type="text"
                            id="m-layout-bg-text"
                            value="#020617"
                            oninput="onMobileLayoutBgLiveChange(this.value)"
                            class="flex-grow bg-slate-900 border border-slate-800 rounded-lg px-2 py-1.5 text-center text-[10px] font-mono text-white"
                        />
                        <button
                            onclick="saveMobileLayoutColor()"
                            class="py-1.5 px-3 bg-sky-500 hover:bg-sky-600 text-white rounded-lg text-[10px] font-black uppercase tracking-wider transition active:scale-95 cursor-pointer"
                        >
                            Salvar
                        </button>
                    </div>
                </div>
 
                <!-- Language Selector Subsection -->
                <div class="space-y-3 pt-4 border-t border-slate-900">
                    <h5 class="text-[10px] font-black uppercase text-slate-400 tracking-wider flex items-center gap-1.5">
                        <i data-lucide="globe" class="w-3.5 h-3.5 text-sky-400"></i> <span data-i18n="m-lang-title">Idioma do Sistema</span>
                    </h5>
                    <div class="grid grid-cols-3 gap-1.5">
                        <button onclick="selectMobileLang('pt')" id="mlang-pt" class="py-2 px-1 rounded-xl bg-slate-950/40 border border-slate-900 flex flex-col items-center justify-center text-center active:scale-95 transition">
                            <span class="text-lg">🇧🇷</span>
                            <span class="text-[9px] text-white font-bold mt-1">Português</span>
                        </button>
                        <button onclick="selectMobileLang('en')" id="mlang-en" class="py-2 px-1 rounded-xl bg-slate-950/40 border border-slate-900 flex flex-col items-center justify-center text-center active:scale-95 transition">
                            <span class="text-lg">🇺🇸</span>
                            <span class="text-[9px] text-white font-bold mt-1">English</span>
                        </button>
                        <button onclick="selectMobileLang('es')" id="mlang-es" class="py-2 px-1 rounded-xl bg-slate-950/40 border border-slate-900 flex flex-col items-center justify-center text-center active:scale-95 transition">
                            <span class="text-lg">🇪🇸</span>
                            <span class="text-[9px] text-white font-bold mt-1">Español</span>
                        </button>
                    </div>
                </div>
 
                <!-- Password Changer Subsection -->
                <div class="space-y-3 pt-4 border-t border-slate-900">
                    <h5 class="text-[10px] font-black uppercase text-slate-400 tracking-wider flex items-center gap-1.5">
                        <i data-lucide="lock" class="w-3.5 h-3.5 text-sky-400"></i> <span data-i18n="m-pass-title">Alterar Senha</span>
                    </h5>
                    
                    <form onsubmit="handleMobilePasswordChange(event)" class="space-y-3">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">
                                <i data-lucide="key-round" class="w-4 h-4"></i>
                            </span>
                            <input type="password" id="mobile-new-password" placeholder="Digite sua nova senha" required class="w-full bg-slate-950 border border-slate-900 rounded-2xl py-2.5 pl-9 pr-4 text-xs text-white placeholder-slate-600 outline-none focus:border-sky-500 transition" data-i18n-placeholder="m-pass-placeholder">
                        </div>
                        <button type="submit" class="w-full py-2.5 bg-sky-500 hover:bg-sky-600 text-white font-bold rounded-2xl text-xs transition active:scale-98" data-i18n="m-pass-btn">
                            Atualizar Senha
                        </button>
                    </form>
                </div>

                <!-- Caching Option Subsection -->
                <div class="space-y-3 pt-4 border-t border-slate-900">
                    <h5 class="text-[10px] font-black uppercase text-slate-400 tracking-wider flex items-center gap-1.5">
                        <i data-lucide="hard-drive" class="w-3.5 h-3.5 text-sky-400"></i> <span data-i18n="m-cache-title">Armazenamento & Cache (Offline)</span>
                    </h5>
                    
                    <div class="space-y-3">
                        <!-- Toggle -->
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-slate-950/40 border border-slate-900">
                            <div>
                                <span class="text-[10px] text-white font-bold block" data-i18n="m-cache-toggle">Auto-salvar no Cache</span>
                                <span class="text-[8px] text-slate-500">Guarda faixas tocadas para ouvir offline</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" id="mobile-cache-enabled" class="sr-only peer" onchange="toggleMobileCacheState(this.checked)">
                                <div class="w-9 h-5 bg-slate-900 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-slate-400 peer-checked:after:bg-sky-400 after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-sky-500/10 peer-checked:border peer-checked:border-sky-500/30"></div>
                            </label>
                        </div>

                        <!-- Fila Cache Selector (Queue Prefetch Auto-download) -->
                        <div class="space-y-1.5">
                            <label class="text-[9px] font-bold text-slate-500 uppercase tracking-widest block">Fila Cache (Pré-download automático)</label>
                            <select id="mobile-queue-prefetch-select" class="w-full bg-slate-950 border border-slate-900 rounded-2xl py-2.5 px-3 text-xs text-white outline-none focus:border-sky-500 transition" onchange="changeMobileQueuePrefetch(this.value)">
                                <option value="0">Desativado (Não pré-baixar)</option>
                                <option value="1">1 próxima música</option>
                                <option value="2">2 próximas músicas</option>
                                <option value="3">3 próximas músicas</option>
                                <option value="5">5 próximas músicas</option>
                                <option value="10">10 próximas músicas</option>
                            </select>
                            <span class="text-[8px] text-slate-500 block leading-tight">Quantas músicas da fila o sistema pré-carregará em segundo plano</span>
                        </div>

                        <!-- Selector -->
                        <div class="space-y-1.5">
                            <label class="text-[9px] font-bold text-slate-500 uppercase tracking-widest block" data-i18n="m-cache-limit">Limite de Armazenamento</label>
                            <select id="mobile-cache-limit-select" class="w-full bg-slate-950 border border-slate-900 rounded-2xl py-2.5 px-3 text-xs text-white outline-none focus:border-sky-500 transition" onchange="changeMobileCacheLimit(this.value)">
                                <option value="50">50 MB</option>
                                <option value="100">100 MB</option>
                                <option value="250">250 MB</option>
                                <option value="500">500 MB</option>
                                <option value="1000">1 GB</option>
                                <option value="2000">2 GB</option>
                            </select>
                        </div>

                        <!-- Info/Stats -->
                        <div class="p-3 rounded-2xl bg-slate-950/40 border border-slate-900 text-[10px] text-slate-400 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold flex items-center gap-1"><i data-lucide="database" class="w-3.5 h-3.5 text-slate-550"></i> <span data-i18n="m-cache-status">Uso de Armazenamento</span></span>
                                <span id="mobile-cache-usage-lbl" class="font-mono text-sky-400 font-bold">0.0 MB / 250 MB</span>
                            </div>
                            <div class="w-full bg-slate-900 rounded-full h-1.5 overflow-hidden">
                                <div id="mobile-cache-progress" class="bg-sky-500 h-1.5 rounded-full" style="width: 0%"></div>
                            </div>
                        </div>

                        <!-- Clear Cache btn -->
                        <button onclick="clearMobileCacheStorage()" class="w-full py-2.5 bg-red-550/10 hover:bg-red-500/15 border border-red-500/20 active:scale-95 text-red-400 hover:text-red-300 font-bold rounded-2xl text-xs transition flex items-center justify-center gap-1.5 cursor-pointer" data-i18n="m-cache-clear-btn">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Limpar Cache Local
                        </button>
                    </div>
                </div>

                <!-- Servidor DLNA / UPnP Subsection -->
                <div class="space-y-3 pt-4 border-t border-slate-900">
                    <h5 class="text-[10px] font-black uppercase text-slate-400 tracking-wider flex items-center gap-1.5">
                        <i data-lucide="cast" class="w-3.5 h-3.5 text-sky-400"></i> Servidor DLNA (UPnP)
                    </h5>
                    <p class="text-[9px] text-slate-500 leading-tight">
                        Ative o suporte a DLNA no seu servidor PHPlayer para parear e reproduzir músicas em Smart TVs, consoles de videogame ou receptores de áudio compatíveis na sua rede doméstica.
                    </p>
                    
                    <div class="space-y-3">
                        <!-- Toggle -->
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-slate-950/40 border border-slate-900">
                            <div>
                                <span class="text-[10px] text-white font-bold block">Status do Servidor</span>
                                <span class="text-[8px] tracking-wider uppercase font-mono" id="m-dlna-status-indicator">OFFLINE</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" id="mobile-dlna-enabled" class="sr-only peer" onchange="toggleMobileDlna(this.checked)">
                                <div class="w-9 h-5 bg-slate-900 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-slate-400 peer-checked:after:bg-sky-400 after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-sky-500/10 peer-checked:border peer-checked:border-sky-500/30 border border-slate-800"></div>
                            </label>
                        </div>

                        <!-- Debian/Ubuntu Requirements & Script Download -->
                        <div class="mt-3 p-3 rounded-2xl bg-slate-950/25 border border-slate-900/60 space-y-2">
                            <span class="text-[9px] uppercase tracking-wider font-extrabold text-sky-400 block flex items-center gap-1">
                                <i data-lucide="terminal" class="w-3 h-3 text-sky-400"></i> Instalação no Debian / Ubuntu
                            </span>
                            <p class="text-[8.5px] text-slate-500 leading-tight">
                                O suporte a DLNA no Debian com PHP & MySQL exige a extensão <code class="text-white font-bold font-mono text-[8px]">sockets</code> ativa no PHP e a liberação de tráfego multicast UDP (porta 1900) e HTTP (porta 3000) no firewall.
                            </p>
                            <div class="bg-slate-950/80 rounded-xl p-2 border border-slate-900 font-mono text-[8px] text-slate-400 space-y-0.5">
                                <p class="text-[7px] text-slate-500 font-bold uppercase tracking-wider mb-0.5">Comandos rápidos SSH:</p>
                                <p class="text-sky-300 break-all select-all">wget -O setup_dlna.sh http://endereço-do-servidor/setup_dlna.sh</p>
                                <p class="text-slate-400">chmod +x setup_dlna.sh</p>
                                <p class="text-slate-400">sudo ./setup_dlna.sh</p>
                            </div>
                            <div class="flex flex-col gap-1.5 pt-1">
                                <a href="setup_dlna.sh" download="setup_dlna.sh" class="w-full text-center py-2 bg-slate-900 hover:bg-slate-850 border border-slate-800 text-[9px] text-white font-bold rounded-xl transition flex items-center justify-center gap-1 select-none active:scale-95 cursor-pointer">
                                    <i data-lucide="download" class="w-3.5 h-3.5 text-sky-400"></i> Baixar setup_dlna.sh
                                </a>
                                <p class="text-[7.5px] text-yellow-500 font-semibold leading-tight flex items-start gap-0.5">
                                    <i data-lucide="alert-triangle" class="w-2.5 h-2.5 shrink-0 text-yellow-500"></i>
                                    <span>Docker: Caso use contêineres, execute com <code class="text-white font-mono bg-slate-950/40 px-0.5 rounded">--network host</code>.</span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- System Update & Repair Subsection (Admin only) -->
                <div class="admin-only space-y-3 pt-4 border-t border-slate-900 text-left">
                    <h5 class="text-[10px] font-black uppercase text-slate-400 tracking-wider flex items-center gap-1.5">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-cyan-400"></i> Atualização e Reparo
                    </h5>
                    <p class="text-[9px] text-slate-500 leading-tight">
                        Atualize para a versão mais recente do PHPlayer ou repare arquivos danificados com preservação de banco e dados de mídia.
                    </p>
                    <a href="update.php" target="_blank" class="w-full py-2.5 bg-cyan-500/10 hover:bg-cyan-500/20 border border-cyan-500/30 text-cyan-400 font-bold rounded-2xl text-xs transition active:scale-98 flex items-center justify-center gap-2">
                        <i data-lucide="wrench" class="w-3.5 h-3.5 text-cyan-400"></i> Abrir Painel de Atualização (update.php)
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- PLAYLIST SELECT / CREATE DIALOG SHEET FOR MOBILE -->
    <div id="playlist-sheet" class="fixed inset-0 z-40 bg-black/70 backdrop-blur-sm hidden flex items-end">
        <div class="bg-[#0c1424] border-t border-slate-800/60 rounded-t-[2.5rem] w-full max-h-[80vh] flex flex-col bottom-sheet bottom-sheet-hidden shadow-2xl overflow-hidden">
            <!-- Sheet Header -->
            <div class="p-4 border-b border-slate-900/60 shrink-0 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="list-plus" class="w-4 h-4 text-sky-450"></i>
                    <span class="text-xs font-black text-white uppercase tracking-wider">Adicionar à Playlist</span>
                </div>
                <button onclick="closePlaylistSheet()" class="p-1 px-2 text-slate-500 hover:text-white transition cursor-pointer text-[10px] font-bold">
                    Fechar
                </button>
            </div>
            
            <div class="p-4 space-y-4 flex flex-col overflow-y-auto custom-scroll">
                <!-- Create new playlist component -->
                <div class="space-y-2">
                    <label class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Nova Playlist</label>
                    <div class="flex gap-2">
                        <input type="text" id="mobile-new-playlist-input" placeholder="Nome da Playlist..." class="bg-slate-950 border border-slate-900 text-xs px-3 py-2 rounded-xl text-white flex-1 focus:outline-none focus:border-sky-500">
                        <button onclick="createPlaylistFromMobilePlayer()" class="bg-sky-500 text-white px-4 py-2 rounded-xl text-xs font-black hover:bg-sky-600 transition cursor-pointer">
                            Criar
                        </button>
                    </div>
                </div>

                <!-- Playlists lists -->
                <div class="space-y-2 flex-grow">
                    <label class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Suas Playlists</label>
                    <div id="mobile-playlists-picker-container" class="space-y-1.5 max-h-60 overflow-y-auto custom-scroll">
                        <p class="text-[10px] text-slate-650 italic">Buscando playlists...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MOBILE CAST TO ANDROID TV SHEET -->
    <div id="mobile-cast-sheet" class="fixed inset-0 z-50 bg-black/75 backdrop-blur-sm hidden flex items-end">
        <div class="bg-[#0b0f19] border-t border-slate-800 rounded-t-3xl w-full max-h-[85vh] flex flex-col shadow-2xl">
            <!-- Sheet Header -->
            <div class="p-4 border-b border-slate-900 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-2 bg-sky-500/10 text-sky-400 rounded-xl">
                        <i data-lucide="tv" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <span class="text-xs font-black text-white uppercase tracking-wider block">Transmitir para TV</span>
                        <span id="m-cast-status-sub" class="text-[9px] text-slate-400">UPnP / DLNA AVTransport</span>
                    </div>
                </div>
                <button onclick="closeMobileCastSheet()" class="p-1 px-2.5 text-slate-400 hover:text-white transition cursor-pointer text-xs font-bold rounded-lg bg-slate-900">
                    Fechar
                </button>
            </div>

            <div class="p-4 space-y-4 overflow-y-auto custom-scroll">
                <!-- Current song preview -->
                <div class="p-3 rounded-2xl bg-slate-950/60 border border-slate-900 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img id="m-cast-track-cover" src="https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=100" class="w-10 h-10 rounded-xl object-cover border border-slate-800 shrink-0">
                        <div class="truncate">
                            <h5 id="m-cast-track-title" class="text-xs font-bold text-white truncate">Faixa ativa</h5>
                            <p id="m-cast-track-artist" class="text-[9px] text-slate-400 truncate">Selecione uma faixa</p>
                        </div>
                    </div>
                    <button onclick="mobileCastPlayCurrent()" id="m-btn-cast-play-now" class="px-3.5 py-2 bg-sky-500 hover:bg-sky-600 text-white rounded-xl text-xs font-bold transition flex items-center gap-1 shrink-0 active:scale-95">
                        <i data-lucide="cast" class="w-3.5 h-3.5"></i>
                        <span>Transmitir</span>
                    </button>
                </div>

                <!-- Device Selector -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Dispositivos Android TV</span>
                        <button onclick="mobileDiscoverCastDevices(this)" class="text-[9px] font-bold text-sky-400 hover:text-sky-300 flex items-center gap-1">
                            <i data-lucide="refresh-cw" class="w-2.5 h-2.5"></i> Buscar
                        </button>
                    </div>
                    <div id="m-cast-devices-list" class="space-y-1.5">
                        <!-- Populated by JS -->
                    </div>
                </div>

                <!-- TV Remote Playback Controls -->
                <div class="p-3.5 rounded-2xl bg-slate-950/50 border border-slate-900 space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-900 pb-2">
                        <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Controles Remotos na TV</span>
                        <span id="m-cast-remote-status" class="text-[9px] font-mono text-emerald-400 flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Aguardando
                        </span>
                    </div>

                    <div class="flex items-center justify-center gap-3 py-1">
                        <button onclick="mobileCastPause()" class="p-2.5 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-white rounded-xl transition active:scale-95" title="Pausar">
                            <i data-lucide="pause" class="w-4 h-4"></i>
                        </button>
                        <button onclick="mobileCastPlayCurrent()" class="p-3 bg-sky-500 hover:bg-sky-600 text-white rounded-xl transition active:scale-95 shadow-md shadow-sky-500/20" title="Reproduzir">
                            <i data-lucide="play" class="w-4 h-4 fill-current"></i>
                        </button>
                        <button onclick="mobileCastStop()" class="p-2.5 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-rose-400 rounded-xl transition active:scale-95" title="Parar">
                            <i data-lucide="square" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <!-- Volume -->
                    <div class="flex items-center gap-2.5 pt-1">
                        <i data-lucide="volume-2" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                        <input id="m-cast-tv-volume" oninput="mobileCastSetVolume(this.value)" type="range" min="0" max="100" value="65" class="flex-1 h-1.5 bg-slate-800 accent-sky-500 rounded-lg">
                        <span id="m-cast-tv-volume-label" class="text-[9px] font-mono text-slate-400 w-7 text-right">65%</span>
                    </div>
                </div>

                <!-- Quick TV Add -->
                <div class="p-3 rounded-2xl bg-slate-950/30 border border-slate-900 space-y-2.5">
                    <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400 block">Adicionar Android TV Manualmente</span>
                    <div class="grid grid-cols-2 gap-2">
                        <input id="m-new-tv-name" placeholder="Nome (ex: Sala)" class="bg-slate-900 border border-slate-800 text-xs rounded-xl px-2.5 py-1.5 text-white outline-none">
                        <input id="m-new-tv-ip" placeholder="IP (ex: 192.168.1.50)" class="bg-slate-900 border border-slate-800 text-xs rounded-xl px-2.5 py-1.5 text-white outline-none font-mono">
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex gap-1">
                            <button type="button" onclick="document.getElementById('m-new-tv-port').value = 1100" class="px-2 py-1 bg-slate-850 text-[8px] font-bold text-slate-300 rounded-lg border border-slate-800">Kodi (1100)</button>
                            <button type="button" onclick="document.getElementById('m-new-tv-port').value = 58645" class="px-2 py-1 bg-slate-850 text-[8px] font-bold text-slate-300 rounded-lg border border-slate-800">Bubble (58645)</button>
                        </div>
                        <input id="m-new-tv-port" type="number" value="1100" class="w-16 bg-slate-900 border border-slate-800 text-xs rounded-xl px-2 py-1 text-white outline-none font-mono text-center">
                        <button type="button" onclick="mobileSaveNewDevice()" class="px-3 py-1.5 bg-sky-500 text-white font-bold text-xs rounded-xl transition">Salvar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AUDIO PLAYER CORE ENGINE (HTML5 AUDIO ELEMENT) -->
    <audio id="audio-app-element"></audio>

    <!-- PERSISTENT MINI PLAYER BAR (At Bottom, above Nav) -->
    <div id="mini-player" class="fixed bottom-3 left-2 right-2 z-30 bg-[#0e1726]/90 border border-slate-800/80 backdrop-blur-md rounded-2xl p-2.5 flex items-center justify-between shadow-2xl transition duration-300 hidden" onclick="expandFullPlayer()">
        <div class="flex items-center gap-3 select-none flex-grow min-w-0">
            <div class="w-10 h-10 bg-slate-900 rounded-xl overflow-hidden shrink-0 border border-slate-800/40 relative">
                <img id="mini-cover-art" src="https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=100" class="w-full h-full object-cover rounded-xl" referrerpolicy="no-referrer">
                <!-- Pulsing disk -->
                <div class="absolute inset-0 bg-black/20 flex items-center justify-center">
                    <div id="mini-pulse-dot" class="w-2 h-2 rounded-full bg-sky-400 hidden animate-ping"></div>
                </div>
            </div>
            <div class="truncate flex-grow min-w-0 pr-2">
                <h4 id="mini-title" class="text-xs font-black text-white leading-tight truncate">Selecione uma faixa</h4>
                <p id="mini-artist" class="text-[9px] text-sky-400 font-semibold truncate mt-0.5">Nenhuma reprodução ativa</p>
                <!-- Mini progress visual bar -->
                <div class="w-full bg-slate-855 h-[2px] rounded-full mt-1.5 overflow-hidden">
                    <div id="mini-progress-filled" class="bg-sky-400 h-full w-0"></div>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-1 shrink-0" onclick="event.stopPropagation()">
            <!-- Cast to TV -->
            <button onclick="openMobileCastModal()" id="mini-cast-btn" class="p-1.5 hover:bg-slate-800 text-slate-400 hover:text-white rounded-lg transition relative" title="Transmitir para TV">
                <i data-lucide="tv" class="w-4 h-4"></i>
                <span id="mini-cast-active-dot" class="absolute top-1 right-1 w-1.5 h-1.5 rounded-full bg-emerald-500 hidden animate-pulse"></span>
            </button>
            <!-- Back / Previous -->
            <button onclick="playPrevious()" class="p-1 px-1.5 hover:bg-slate-800 text-slate-400 hover:text-white rounded-lg transition">
                <i data-lucide="skip-back" class="w-4 h-4 fill-current"></i>
            </button>
            <!-- Play / Pause -->
            <button onclick="togglePlayPause()" id="mini-play-btn" class="p-2 bg-sky-500 text-white rounded-full transition shadow-md shadow-sky-500/10">
                <i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i>
            </button>
            <!-- Next -->
            <button onclick="playNext()" class="p-1 px-1.5 hover:bg-slate-800 text-slate-400 hover:text-white rounded-lg transition">
                <i data-lucide="skip-forward" class="w-4 h-4 fill-current"></i>
            </button>
        </div>
    </div>

    <!-- FULL SCREEN EXPANDED GLASSMORPHIC PLAYER OVERLAY -->
    <div id="expanded-player" class="fixed inset-0 z-50 overflow-y-auto hidden flex-col p-6 custom-scroll" style="background-color: var(--theme-bg, #070b13); background-image: radial-gradient(circle at 50% 0%, rgba(14, 165, 233, 0.08) 0%, rgba(0,0,0,0) 70%);">
        <!-- Top header of full-screen player -->
        <div class="flex items-center justify-between border-b border-slate-900/65 pb-3 shrink-0">
            <button onclick="collapseFullPlayer()" class="p-2.5 bg-slate-950/60 border border-slate-900 text-slate-400 hover:text-white rounded-2xl transition cursor-pointer">
                <i data-lucide="chevron-down" class="w-4 h-4"></i>
            </button>
            <div class="text-center select-none flex-1 mx-4">
                <p class="text-[8px] text-slate-500 uppercase tracking-widest font-black">REPRODUTOR SUBSONIC</p>
                <p id="full-player-playlist-name" class="text-[10px] text-sky-400 font-bold truncate mt-0.5 max-w-[140px]">Sintonizado</p>
            </div>
            <div class="flex items-center gap-1.5">
                <!-- Cast to TV -->
                <button id="m-btn-cast-tv" onclick="openMobileCastModal()" class="p-2.5 bg-slate-950/60 border border-slate-900 text-slate-400 hover:text-white rounded-2xl transition cursor-pointer relative" title="Transmitir para TV">
                    <i data-lucide="tv" class="w-4 h-4"></i>
                    <span id="m-cast-active-dot" class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-emerald-500 hidden animate-pulse"></span>
                </button>
                <!-- Add Active Song to favorites -->
                <button id="full-player-fav-btn" onclick="toggleFavoriteActiveSong()" class="p-2.5 bg-slate-950/60 border border-slate-900 text-slate-400 hover:text-white rounded-2xl transition cursor-pointer" title="Favoritar música">
                    <i data-lucide="heart" class="w-4 h-4"></i>
                </button>
                <!-- Add Active Song to playlist -->
                <button onclick="openAddActiveSongToPlaylistSheet()" class="p-2.5 bg-slate-950/60 border border-slate-900 text-sky-400 hover:text-white rounded-2xl transition cursor-pointer" title="Adicionar à Playlist">
                    <i data-lucide="list-plus" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        <!-- Big Rotating Vinyl Cover Area -->
        <div class="flex-grow flex flex-col items-center justify-center py-6 shrink-0">
            <div class="relative w-56 h-56 sm:w-64 sm:h-64 aspect-square rounded-full bg-slate-950 flex items-center justify-center shadow-2xl border-4 border-slate-900/80 overflow-hidden group">
                <!-- Vinyl center grooves pattern -->
                <div class="absolute inset-1 rounded-full border border-slate-800 opacity-20"></div>
                <div class="absolute inset-4 rounded-full border border-slate-800 opacity-30"></div>
                <div class="absolute inset-8 rounded-full border border-slate-800 opacity-45"></div>
                <div class="absolute inset-12 rounded-full border border-slate-800 opacity-55"></div>
                <div class="absolute inset-16 rounded-full border border-slate-800 opacity-65"></div>
                
                <!-- Album cover art block -->
                <div class="w-[52%] h-[52%] rounded-full overflow-hidden z-10 border-2 border-slate-950 shadow-lg">
                    <img id="full-cover-art" src="https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=400" class="w-full h-full object-cover animate-vinyl paused-vinyl" referrerpolicy="no-referrer">
                </div>

                <!-- Vinyl center pinhole -->
                <div class="absolute w-3 h-3 bg-slate-900 border border-[#070b13] rounded-full z-20"></div>
            </div>

            <!-- Track Meta Info Block -->
            <div class="text-center mt-5 w-full max-w-xs space-y-1 select-none">
                <h3 id="full-title" class="text-sm font-black text-white truncate">Título da Música</h3>
                <p id="full-artist" class="text-[11px] text-sky-400 font-bold truncate">Artista Desconhecido</p>
                <div class="flex items-center justify-center gap-1 pt-1">
                    <span id="full-genre-pill" class="text-[7.5px] font-black bg-[#0c1424]/90 border border-slate-900 text-slate-400 rounded-full px-2 py-0.5 uppercase tracking-widest">Audio</span>
                </div>
            </div>
        </div>

        <!-- Progression and Controls Bottom Block -->
        <div class="space-y-4 shrink-0">
            <!-- Timeline seeking controls -->
            <div class="space-y-1 px-1">
                <input type="range" id="seek-slider" min="0" value="0" step="1" oninput="handleSeekChange(event)" class="w-full h-1 bg-slate-900 rounded-lg appearance-none cursor-pointer accent-sky-500">
                <div class="flex items-center justify-between text-[9px] text-slate-500 font-mono">
                    <span id="time-current">0:00</span>
                    <span id="time-total">3:00</span>
                </div>
            </div>

            <!-- Micro control panel (Shuffle, Skip, Play, Next, Repeat) -->
            <div class="flex items-center justify-between px-2">
                <!-- Shuffle -->
                <button id="full-shuffle-btn" onclick="toggleShuffle()" class="p-2.5 bg-slate-950/40 border border-transparent rounded-2xl text-slate-500 hover:text-white transition cursor-pointer">
                    <i data-lucide="shuffle" class="w-4 h-4"></i>
                </button>

                <!-- Previous -->
                <button onclick="playPrevious()" class="p-3 bg-slate-950 border border-slate-900 text-slate-200 hover:text-white rounded-2xl shadow transition cursor-pointer">
                    <i data-lucide="skip-back" class="w-4 h-4 fill-current"></i>
                </button>

                <!-- Playing toggle circle -->
                <button onclick="togglePlayPause()" id="full-play-btn" class="p-4 bg-sky-500 text-white rounded-full shadow-lg shadow-sky-500/15 transform scale-110 active:scale-95 transition cursor-pointer">
                    <i data-lucide="play" class="w-5 h-5 fill-current text-white" id="full-play-icon"></i>
                </button>

                <!-- Next -->
                <button onclick="playNext()" class="p-3 bg-slate-950 border border-slate-900 text-slate-200 hover:text-white rounded-2xl shadow transition cursor-pointer">
                    <i data-lucide="skip-forward" class="w-4 h-4 fill-current"></i>
                </button>

                <!-- Loop -->
                <button id="full-loop-btn" onclick="toggleLoop()" class="p-2.5 bg-slate-950/40 border border-transparent rounded-2xl text-slate-500 hover:text-white transition cursor-pointer">
                    <i data-lucide="repeat" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Volume Slider Line Row -->
            <div class="flex items-center gap-3 px-3 bg-slate-950/50 border border-slate-900 rounded-2xl py-2 shrink-0">
                <span><i data-lucide="volume-1" class="w-3.5 h-3.5 text-slate-500"></i></span>
                <input type="range" id="volume-slider" min="0" max="1" step="0.05" value="0.8" oninput="handleVolumeChange(event)" class="flex-grow h-1 bg-slate-900 rounded-lg appearance-none cursor-pointer accent-sky-500">
                <span><i data-lucide="volume-2" class="w-3.5 h-3.5 text-slate-500"></i></span>
            </div>

            <!-- INTERACTIVE PLAYBACK QUEUE PANEL BELOW CONTROLS -->
            <div class="pt-3 border-t border-slate-900/60 font-sans select-none pb-4">
                <div class="flex items-center justify-between mb-2 text-[10px] font-bold text-slate-400">
                    <span class="flex items-center gap-1 uppercase tracking-wider"><i data-lucide="list-music" class="w-3.5 h-3.5 text-sky-400"></i> Fila de reprodução</span>
                    <span id="player-queue-count" class="text-[8px] bg-slate-950 text-sky-400 px-2 py-0.5 rounded-full font-mono">0 músicas</span>
                </div>
                <div id="player-queue-list-container" class="space-y-1.5 max-h-40 overflow-y-auto custom-scroll pr-1">
                    <!-- Populated dynamically via renderPlayerQueueList() -->
                    <div class="text-center py-4 text-[10px] text-slate-650">A fila de reprodução está vazia.</div>
                </div>
            </div>
        </div>
    </div>
    </div>


    <!-- CORE PLAYBACK SYSTEM IMPLEMENTATION -->
    <script>
        // Core Web Player State variables
        const API = 'api.php';

        window.getAbsoluteUrl = function(urlString) {
            if (!urlString) return urlString;
            if (urlString.startsWith('http://') || urlString.startsWith('https://') || urlString.startsWith('data:') || urlString.startsWith('blob:')) {
                return urlString;
            }
            const serverUrl = localStorage.getItem('mobile_server_url');
            if (!serverUrl) return urlString;
            const cleanServer = serverUrl.replace(/\/+$/, '');
            const delimiter = urlString.startsWith('/') ? '' : '/';
            return cleanServer + delimiter + urlString;
        };

        // Interceptador global do fetch no mobile.php para propagar X-Username, admin_username e resolver a URL absoluta do servidor
        const origFetch = window.fetch;
        try {
            Object.defineProperty(window, 'fetch', {
                value: async function(...args) {
                    let [resource, config] = args;
                    if (typeof resource === 'string' && (resource.includes('api.php') || resource.startsWith('api.php'))) {
                        resource = window.getAbsoluteUrl(resource);
                        config = config || {};
                        config.headers = config.headers || {};
                        let uName = (currentUser && currentUser.username) ? currentUser.username : '';
                        if (!uName) {
                            try {
                                const savedU = JSON.parse(localStorage.getItem('mobile_user') || localStorage.getItem('phplayer_user') || 'null');
                                if (savedU && savedU.username) uName = savedU.username;
                            } catch (e) {}
                        }
                        if (uName) {
                            config.headers['X-Username'] = uName;
                            if (!resource.includes('admin_username=')) {
                                resource += (resource.includes('?') ? '&' : '?') + 'admin_username=' + encodeURIComponent(uName);
                            }
                        }
                    }
                    return origFetch(resource, config);
                },
                writable: true,
                configurable: true,
                enumerable: true
            });
        } catch (e) {
            console.error("Erro ao definir interceptor fetch:", e);
        }

        let allTracks = [];
        window.allTracksOriginal = [];
        let allFavorites = [];
        let albumsMap = {};
        let mobileAlbumsPage = 1;
        const mobileAlbumsPageSize = 10;
        let mobileArtistsPage = 1;
        const mobileArtistsPageSize = 10;
        let activeTab = 'inicio';
        
        // Playlist/Queue states
        let activeQueue = [];
        let activeQueueIdx = -1;
        let isVolumeMuted = false;
        let isShuffleActive = false;
        let isLoopActive = false;

        // Current Profile Session
        let currentUser = null;

        // Document elements cache
        const audio = document.getElementById('audio-app-element');
        const loginScreen = document.getElementById('login-screen');
        const loginForm = document.getElementById('login-form');
        const usernameInput = document.getElementById('username');
        const passwordInput = document.getElementById('password');
        const loginError = document.getElementById('login-error');

        // On document launch initialization
        window.addEventListener('DOMContentLoaded', () => {
            initApp();
        });

        // App Entry Bootstrapper
        function initApp() {
            lucide.createIcons();
            
            // Check for user login stored persistence
            const storedProfile = localStorage.getItem('music_user_profile');
            if (storedProfile) {
                try {
                    currentUser = JSON.parse(storedProfile);
                    bootstrapPlayer();
                } catch (e) {
                    showLogin();
                }
            } else {
                showLogin();
            }

            // Bind native sound audio engine events
            audio.addEventListener('timeupdate', updateAudioProgress);
            audio.addEventListener('durationchange', updateAudioDuration);
            audio.addEventListener('ended', handleTrackEnded);

            // Global Keyboard Shortcuts
            window.addEventListener('keydown', (e) => {
                const target = e.target;
                if (target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.isContentEditable)) {
                    return;
                }
                if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    playNext();
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    playPrevious();
                } else if (e.key === '+' || e.key === '=') {
                    e.preventDefault();
                    const volSlider = document.getElementById('volume-slider');
                    if (audio) {
                        let newVol = Math.min(1, audio.volume + 0.05);
                        audio.volume = newVol;
                        if (volSlider) volSlider.value = newVol;
                    }
                } else if (e.key === '-' || e.key === '_') {
                    e.preventDefault();
                    const volSlider = document.getElementById('volume-slider');
                    if (audio) {
                        let newVol = Math.max(0, audio.volume - 0.05);
                        audio.volume = newVol;
                        if (volSlider) volSlider.value = newVol;
                    }
                }
            });

            // Handle standard login submitting
            loginForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                loginError.classList.add('hidden');

                const u = usernameInput.value.trim();
                const p = passwordInput.value.trim();

                try {
                    const response = await fetch('api.php?route=login', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ username: u, password: p })
                    });
                    
                    const data = await response.json();
                    if (data.error) {
                        showToast(data.error);
                        return;
                    }
                    if (data.username) {
                        currentUser = {
                            username: data.username,
                            role: data.role,
                            theme: data.theme || 'default',
                            sidebarBg: data.sidebarBg || '',
                            footerBg: data.footerBg || '',
                            topBg: data.topBg || ''
                        };
                        localStorage.setItem('music_user_profile', JSON.stringify(currentUser));
                        bootstrapPlayer();
                    } else {
                        loginError.classList.remove('hidden');
                    }
                } catch (err) {
                    showToast('Erro de rede ao logar: ' + err.message);
                }
            });
        }

        function showLogin() {
            loginScreen.classList.remove('hidden');
        }

        // Initialize user library dashboard
        async function bootstrapPlayer() {
            loginScreen.classList.add('hidden');
            
            const userTheme = (currentUser && currentUser.theme) ? currentUser.theme : 'default';
            if (typeof applyUserTheme === 'function') {
                applyUserTheme(userTheme);
            } else if (window.applyUserTheme) {
                window.applyUserTheme(userTheme);
            }
            if (window.applyUserLayoutBg) {
                window.applyUserLayoutBg();
            }
            
            const activeLang = localStorage.getItem('phplayer_lang') || 'pt';
            if (window.applyMobileLanguage) {
                window.applyMobileLanguage(activeLang);
            }

            // Display admin panel scan triggers if appropriate role
            if (currentUser && currentUser.role === 'admin') {
                document.getElementById('admin-scan-btn').classList.remove('hidden');
            } else {
                document.getElementById('admin-scan-btn').classList.add('hidden');
            }

            document.getElementById('top-greeting').textContent = (activeLang === 'en' ? 'Hello, ' : activeLang === 'es' ? 'Hola, ' : 'Olá, ') + (currentUser.username || 'Ouvinte').toUpperCase();

            // Load catalogs from PHP API
            await loadCatalogData();
            if (window.loadMobileVideosConfig) window.loadMobileVideosConfig();
            switchTab('inicio');
            if (window.initPodcastAutoSyncWatcherMobile) window.initPodcastAutoSyncWatcherMobile();
        }

        window.applyOfflineFilter = function() {
            const isOffline = localStorage.getItem('mobile_offline_mode') === 'true';
            
            // Get offline indicator elements
            let offlineBanner = document.getElementById('mobile-offline-banner');
            if (isOffline) {
                if (!offlineBanner) {
                    offlineBanner = document.createElement('div');
                    offlineBanner.id = 'mobile-offline-banner';
                    offlineBanner.className = 'bg-amber-500/20 text-amber-300 px-4 py-2 text-[10px] font-bold text-center border-b border-amber-500/30 tracking-wider font-mono flex items-center justify-center gap-1.5 animate-pulse shrink-0';
                    offlineBanner.innerHTML = '⚡ MODO OFFLINE ATIVO — APENAS MÚSICAS DISPONÍVEIS OFFLINE';
                    document.body.insertBefore(offlineBanner, document.body.firstChild);
                }
            } else {
                if (offlineBanner) offlineBanner.remove();
            }

            if (isOffline) {
                try {
                    const meta = JSON.parse(localStorage.getItem('mobile_cached_tracks_meta') || '[]');
                    const cachedSet = new Set(meta.map(item => String(item.trackId)));
                    allTracks = window.allTracksOriginal.filter(track => cachedSet.has(String(track.id)));
                } catch (e) {
                    allTracks = [];
                }
            } else {
                allTracks = [...window.allTracksOriginal];
            }

            // Group tracks into Albums Map
            albumsMap = {};
            allTracks.forEach(track => {
                const albumTitle = track.album || 'Álbum Desconhecido';
                if (!albumsMap[albumTitle]) {
                    albumsMap[albumTitle] = {
                        title: albumTitle,
                        artist: track.artist || 'Artista Desconhecido',
                        coverUrl: track.cover_url || track.coverUrl || 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=300',
                        tracks: []
                    };
                }
                albumsMap[albumTitle].tracks.push(track);
            });

            // Quando um álbum tiver mais de um artista, priorizar o nome da pasta do artista (/music/ARTISTA/ALBUM)
            Object.values(albumsMap).forEach(alb => {
                const uniqueArtList = new Set(alb.tracks.map(t => String(t.artist || '').trim().toLowerCase()).filter(Boolean));
                if (uniqueArtList.size > 1) {
                    let folderArtist = '';
                    for (const t of alb.tracks) {
                        const raw = String(t.file_name || t.fileName || '').replace(/\\/g, '/').trim();
                        if (!raw || /^https?:\/\//i.test(raw)) continue;
                        const cleaned = raw.replace(/^(?:.*\/)?music\//i, '').replace(/^\/+/, '');
                        const segs = cleaned.split('/').map(s => s.trim()).filter(Boolean);
                        if (segs.length >= 2) {
                            const cand = segs[0];
                            if (!['podcast', 'podcasts', 'music', 'uploads', 'images', 'videos'].includes(cand.toLowerCase())) {
                                folderArtist = cand;
                                break;
                            }
                        }
                    }
                    alb.artist = folderArtist || "Vários Artistas";
                }
            });

            // Update stats
            const statTracks = document.getElementById('stat-tracks-count');
            const statAlbums = document.getElementById('stat-albums-count');
            const statArtists = document.getElementById('stat-artists-count');

            if (statTracks) statTracks.textContent = allTracks.length;
            if (statAlbums) statAlbums.textContent = Object.keys(albumsMap).length;

            if (statArtists) {
                const uniqueArtists = new Set();
                allTracks.forEach(t => {
                    const normArt = String(t.artist || '').trim().toLowerCase();
                    if (normArt) {
                        uniqueArtists.add(normArt);
                    }
                });
                statArtists.textContent = uniqueArtists.size;
            }

            // Render lists across panes
            renderInicioCatalog();
            renderAlbumsCatalog();
            renderFavoritesCatalog();
            if (typeof renderArtistsCatalog === 'function') {
                renderArtistsCatalog();
            }
            
            lucide.createIcons();
        };

        // Fetch tracks and favorites catalog
        // Fetch tracks and favorites catalog
        async function loadCatalogData() {
            try {
                // Fetch tracks catalog
                let tData;
                try {
                    const tRes = await fetch('api.php?route=tracks');
                    tData = await tRes.json();
                } catch (netErr) {
                    console.warn("API offline - tentando carregar do cache offline:", netErr);
                    try {
                        const meta = JSON.parse(localStorage.getItem('mobile_cached_tracks_meta') || '[]');
                        // Filter the metadata items that have trackData
                        const localTracks = meta.map(m => m.trackData).filter(Boolean);
                        if (localTracks.length > 0) {
                            tData = localTracks;
                        } else {
                            throw netErr;
                        }
                    } catch (e) {
                        throw netErr;
                    }
                }
                
                if (tData && tData.error) {
                    allTracks = [];
                    showCatalogLoadError(tData.error);
                    return;
                }
                
                let rawTracks = [];
                if (Array.isArray(tData)) {
                    rawTracks = tData;
                } else if (tData && Array.isArray(tData.tracks)) {
                    rawTracks = tData.tracks;
                } else {
                    rawTracks = [];
                }
                
                // Normalizar capas relativas para urls absolutas
                rawTracks.forEach(track => {
                    if (track.cover_url) {
                        track.cover_url = window.getAbsoluteUrl(track.cover_url);
                    }
                    if (track.coverUrl) {
                        track.coverUrl = window.getAbsoluteUrl(track.coverUrl);
                    }
                });
                
                window.allTracksOriginal = [...rawTracks];

                // Carregar capas oficiais de artistas (nunca usar capas de álbuns nos artistas)
                window.customArtistPhotos = window.customArtistPhotos || {};
                try {
                    const rPhotos = await fetch('api.php?route=artist_photos');
                    if (rPhotos.ok) {
                        const dPhotos = await rPhotos.json();
                        if (dPhotos && dPhotos.photos && typeof dPhotos.photos === 'object') {
                            const cleaned = {};
                            Object.keys(dPhotos.photos).forEach(k => {
                                const v = String(dPhotos.photos[k] || '').trim();
                                if (v && v !== 'no_photo' && v !== 'no_cover' && !v.startsWith('images/cover_')) {
                                    cleaned[k] = window.getAbsoluteUrl(v);
                                }
                            });
                            window.customArtistPhotos = cleaned;
                        }
                    }
                } catch (ePh) {}

                // Fetch favorites catalog with protective sub-try block
                if (currentUser) {
                    try {
                        const fRes = await fetch('api.php?route=favorites&username=' + encodeURIComponent(currentUser.username));
                        const fData = await fRes.json();
                        
                        if (Array.isArray(fData)) {
                            allFavorites = fData.map(item => String(item.song_id || item.id || item));
                        } else {
                            allFavorites = [];
                        }
                    } catch (e) {
                        console.error('Falha ao carregar favoritos:', e);
                        allFavorites = [];
                    }
                }

                // Apply offline filter to populate and render the catalogs
                window.applyOfflineFilter();

            } catch (err) {
                console.error('Falha ao processar dados PHP:', err);
                showCatalogLoadError('Erro de requisição / JSON inválido da API. Detalhes: ' + err.message);
            }
        }

        // Show a diagnostic error panel in the player lists when API fails
        function showCatalogLoadError(errorText) {
            const warningHtml = `
                <div class="p-3 bg-amber-500/10 border border-amber-500/20 text-amber-300 rounded-xl space-y-2 text-xs">
                    <div class="flex items-center gap-2 font-bold mb-1">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-400"></i>
                        <span>Erro de Banco de Dados / API</span>
                    </div>
                    <p class="text-[10px] leading-relaxed text-slate-400 mt-1">
                        O arquivo <strong>api.php</strong> não retornou os dados de músicas esperados. Verifique se o arquivo <strong>config.php</strong> possui as credenciais de banco de dados corretas ou se você executou a leitura das músicas do servidor.
                    </p>
                    <div class="p-2 bg-slate-950 border border-slate-900 rounded-lg text-[9px] font-mono break-all text-rose-350">
                        ${errorText}
                    </div>
                </div>
            `;
            document.getElementById('recent-tracks-container').innerHTML = warningHtml;
            document.getElementById('albums-container').innerHTML = warningHtml;
            document.getElementById('favorites-container').innerHTML = warningHtml;
            lucide.createIcons();
        }

        function renderMobileQueue() {
            const queueSection = document.getElementById('mobile-queue-section');
            const queueContainer = document.getElementById('mobile-queue-container');
            if (!queueSection || !queueContainer) return;

            const statsEl = document.getElementById('mobile-home-stats');
            const recsEl = document.getElementById('mobile-random-albums-section');

            if (!activeQueue || activeQueue.length === 0) {
                queueSection.classList.add('hidden');
                if (statsEl) statsEl.classList.remove('hidden');
                if (recsEl) recsEl.classList.remove('hidden');
                return;
            }

            queueSection.classList.remove('hidden');
            if (statsEl) statsEl.classList.add('hidden');
            if (recsEl) recsEl.classList.add('hidden');
            
            // Show queue count
            const countEl = document.getElementById('mobile-queue-count');
            if (countEl) {
                const countVal = activeQueue.length;
                const lang = localStorage.getItem('phplayer_lang') || 'pt';
                if (lang === 'en') {
                    countEl.textContent = countVal + " " + (countVal === 1 ? 'track' : 'tracks');
                } else if (lang === 'es') {
                    countEl.textContent = countVal + " " + (countVal === 1 ? 'canción' : 'canciones');
                } else {
                    countEl.textContent = countVal + " " + (countVal === 1 ? 'música' : 'músicas');
                }
            }

            let html = '';
            activeQueue.forEach((track, index) => {
                const isActive = activeQueueIdx === index;
                const isFavorite = allFavorites.includes(String(track.id));
                const badgeStyle = isActive 
                    ? 'border-sky-500 bg-sky-500/10 text-sky-400' 
                    : 'border-slate-800 bg-slate-950/40 text-slate-500';

                html += `
                    <div class="flex items-center justify-between py-2 border-b border-slate-900/10 hover:bg-slate-950/20 rounded-xl px-2 transition ${isActive ? 'bg-sky-500/5' : ''}">
                        <div class="flex items-center gap-3 flex-grow min-w-0" onclick="playFromQueue(${index})">
                            <div class="w-6 h-6 border flex items-center justify-center rounded-lg text-[10px] font-mono font-bold shrink-0 ${badgeStyle}">
                                ${isActive ? '<span class="flex h-1.5 w-1.5 rounded-full bg-sky-400 animate-pulse"></span>' : index + 1}
                            </div>
                            <img src="${track.cover_url || 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=100'}" class="w-8 h-8 rounded-lg object-cover shrink-0" referrerpolicy="no-referrer">
                            <div class="truncate pr-2 select-none">
                                <h5 class="text-xs font-bold leading-tight ${isActive ? 'text-sky-400' : 'text-slate-100'}">${track.title}</h5>
                                <p class="text-[9px] text-slate-500 truncate mt-0.5">${track.artist || 'Artista Desconhecido'}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button onclick="toggleFavEvent(event, '${track.id}')" class="p-1 px-1.5 text-slate-500 hover:text-white transition">
                                <i data-lucide="heart" class="w-3.5 h-3.5 ${isFavorite ? 'text-rose-500 fill-current' : ''}"></i>
                            </button>
                            <button onclick="removeTrackFromQueue(event, ${index})" class="p-1 px-1.5 text-slate-500 hover:text-rose-400 transition" title="Remover da fila">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                `;
            });

            queueContainer.innerHTML = html;
            renderPlayerQueueList();
        }

        function renderPlayerQueueList() {
            const container = document.getElementById('player-queue-list-container');
            const countLbl = document.getElementById('player-queue-count');
            if (!container) return;
            
            if (!activeQueue || activeQueue.length === 0) {
                container.innerHTML = '<div class="text-center py-4 text-[9px] text-slate-550">A fila de reprodução está vazia.</div>';
                if (countLbl) countLbl.innerText = '0 músicas';
                return;
            }
            
            if (countLbl) countLbl.innerText = activeQueue.length + (activeQueue.length === 1 ? ' música' : ' músicas');
            
            let html = '';
            activeQueue.forEach((track, index) => {
                const isActive = activeQueueIdx === index;
                const isFavorite = allFavorites.includes(String(track.id));
                const activeCardStyle = isActive 
                    ? 'bg-sky-500/15 border-sky-500/30 text-white shadow-sm' 
                    : 'bg-slate-950/40 border-slate-900 text-slate-400 hover:text-white';
                
                html += `
                    <div class="flex items-center justify-between p-2 rounded-2xl border ${activeCardStyle} transition text-xs">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1 cursor-pointer" onclick="playFromQueue(${index})">
                            <img src="${track.cover_url || 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=80'}" class="w-8 h-8 rounded-lg object-cover shrink-0" referrerpolicy="no-referrer">
                            <div class="min-w-0 flex-1 select-none">
                                <span class="block truncate font-bold text-[11px] leading-tight ${isActive ? 'text-sky-400' : 'text-slate-200'}">${track.title}</span>
                                <span class="block truncate text-[9px] text-slate-500 leading-none mt-1">${track.artist || 'Artista Desconhecido'}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            ${isActive ? '<span class="text-[7.5px] bg-sky-500 text-white px-2 py-0.5 rounded-full font-black uppercase tracking-widest mr-1.5 shadow-sm animate-pulse">TOCANDO</span>' : ''}
                            <button onclick="toggleFavEvent(event, '${track.id}')" class="p-1 px-1.5 text-slate-500 hover:text-white transition cursor-pointer">
                                <i data-lucide="heart" class="w-3.5 h-3.5 ${isFavorite ? 'text-rose-500 fill-current' : ''}"></i>
                            </button>
                            <button onclick="removeTrackFromQueue(event, ${index})" class="p-1.5 text-slate-550 hover:text-rose-500 transition cursor-pointer" title="Remover da Fila">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        }

        window.playFromQueue = function(index) {
            if (!activeQueue || index < 0 || index >= activeQueue.length) return;
            activeQueueIdx = index;
            loadAndPlayTrack();
        };

        window.clearMobileQueue = function() {
            audio.pause();
            audio.src = '';
            activeQueue = [];
            activeQueueIdx = -1;
            
            // Hide player bars
            document.getElementById('mini-player').classList.add('hidden');
            const expPlayer = document.getElementById('expanded-player');
            if (expPlayer) {
                expPlayer.classList.add('hidden');
                expPlayer.classList.remove('flex');
            }
            
            // Update queue view and restart catalogs
            renderInicioCatalog();
        };

        window.removeTrackFromQueue = function(event, index) {
            if (event) {
                event.stopPropagation();
            }
            if (!activeQueue || index < 0 || index >= activeQueue.length) return;
            
            if (activeQueueIdx === index) {
                if (activeQueue.length <= 1) {
                    clearMobileQueue();
                    return;
                } else {
                    playNext();
                }
            }
            
            if (index < activeQueueIdx) {
                activeQueueIdx--;
            }
            
            activeQueue.splice(index, 1);
            renderInicioCatalog();
            lucide.createIcons();
        };

        // Render Início contents (Stats & Recommendations)
        function renderInicioCatalog() {
            renderMobileQueue();
            
            // Update Stats
            const statTracks = document.getElementById('stat-tracks-count');
            const statAlbums = document.getElementById('stat-albums-count');
            const statArtists = document.getElementById('stat-artists-count');

            if (statTracks) statTracks.textContent = allTracks.length;
            if (statAlbums) statAlbums.textContent = Object.keys(albumsMap).length;

            if (statArtists) {
                const uniqueArtists = new Set();
                allTracks.forEach(t => {
                    const normArt = String(t.artist || '').trim().toLowerCase();
                    if (normArt) {
                        uniqueArtists.add(normArt);
                    }
                });
                statArtists.textContent = uniqueArtists.size;
            }

            // Start or refresh our rotating 10 random albums
            if (typeof startRandomAlbumsRotation === 'function') {
                startRandomAlbumsRotation();
            }
        }

        window.render10RandomAlbums = function() {
            const grid = document.getElementById('mobile-random-albums-grid');
            if (!grid) return;

            const albumKeys = Object.keys(albumsMap);
            if (albumKeys.length === 0) {
                grid.innerHTML = '<div class="col-span-2 text-center text-xs text-slate-650 py-4">Nenhum álbum encontrado.</div>';
                return;
            }

            // Pick 10 random albums
            const shuffled = [...albumKeys].sort(() => 0.5 - Math.random());
            const selected = shuffled.slice(0, 10);

            let html = '';
            selected.forEach(title => {
                const alb = albumsMap[title];
                html += `
                    <div onclick="openAlbumSheet('${encodeURIComponent(title)}')" class="bg-[#0b1322]/40 border border-slate-900/80 p-2 rounded-2xl flex flex-col gap-2 hover:border-sky-500/20 active:scale-95 transition duration-150 cursor-pointer">
                        <img src="${alb.coverUrl}" class="w-full aspect-square object-cover rounded-xl border border-slate-800/40" referrerpolicy="no-referrer" onerror="this.src='https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=300'">
                        <div class="truncate px-1 select-none">
                            <h5 class="text-[10px] font-black leading-tight text-white truncate">${alb.title}</h5>
                            <p class="text-[8px] text-slate-500 truncate mt-0.5">${alb.artist}</p>
                            <span class="text-[8px] font-mono text-sky-400 mt-0.5 block">${alb.tracks.length} ${alb.tracks.length === 1 ? 'música' : 'músicas'}</span>
                        </div>
                    </div>
                `;
            });
            grid.innerHTML = html;
        };

        window.startRandomAlbumsRotation = function() {
            if (window.randomAlbumsTimerStarted) {
                // Pre-render immediately on load/pane switch
                render10RandomAlbums();
                return;
            }
            window.randomAlbumsTimerStarted = true;
            
            // Initial call
            render10RandomAlbums();
            
            // Setup interval (every 10s)
            setInterval(() => {
                // Only rotate when queue is empty/hidden
                if (!activeQueue || activeQueue.length === 0) {
                    render10RandomAlbums();
                }
            }, 10000);
        };

        // Render Bento Grid of Albums
        function renderAlbumsCatalog() {
            const container = document.getElementById('albums-grid-container');
            const albumsKeys = Object.keys(albumsMap);

            if (albumsKeys.length === 0) {
                container.innerHTML = '<div class="col-span-2 text-center text-xs text-slate-650 py-10">Nenhum álbum agrupado.</div>';
                return;
            }

            const totalPages = Math.ceil(albumsKeys.length / mobileAlbumsPageSize);
            if (mobileAlbumsPage > totalPages) {
                mobileAlbumsPage = 1;
            }

            const startIndex = (mobileAlbumsPage - 1) * mobileAlbumsPageSize;
            const endIndex = startIndex + mobileAlbumsPageSize;
            const pageAlbums = albumsKeys.slice(startIndex, endIndex);

            let html = '';
            if (totalPages > 1) {
                html += `
                    <div class="col-span-2 flex items-center justify-between pb-3 border-b border-slate-900/60 mb-2 select-none">
                        <button onclick="changeMobileAlbumPage(${mobileAlbumsPage - 1})" ${mobileAlbumsPage === 1 ? 'disabled' : ''} class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 disabled:opacity-30 disabled:pointer-events-none text-[10px] font-bold rounded-lg text-slate-400 hover:text-white transition cursor-pointer flex items-center gap-1 h-8">
                            <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i> Anterior
                        </button>
                        <span class="text-[10px] text-slate-500 font-mono font-bold">Pág. ${mobileAlbumsPage} de ${totalPages}</span>
                        <button onclick="changeMobileAlbumPage(${mobileAlbumsPage + 1})" ${mobileAlbumsPage === totalPages ? 'disabled' : ''} class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 disabled:opacity-30 disabled:pointer-events-none text-[10px] font-bold rounded-lg text-slate-400 hover:text-white transition cursor-pointer flex items-center gap-1 h-8">
                            Próxima <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                `;
            }

            pageAlbums.forEach(title => {
                const item = albumsMap[title];
                html += `
                    <div onclick="openAlbumSheet('${encodeURIComponent(title)}')" class="bg-slate-950/40 border border-slate-900 p-2.5 rounded-2xl flex flex-col gap-2.5 shadow hover:border-sky-500/20 transition active:scale-95 duration-200">
                        <div class="aspect-square w-full rounded-xl overflow-hidden bg-slate-900 border border-slate-800/40">
                            <img src="${item.coverUrl}" class="w-full h-full object-cover" referrerpolicy="no-referrer">
                        </div>
                        <div class="truncate select-none pr-1">
                            <h5 class="text-[11px] font-black leading-tight text-white truncate">${item.title}</h5>
                            <p class="text-[9px] text-slate-500 truncate mt-0.5">${item.artist}</p>
                            <span class="text-[8px] font-mono font-medium text-sky-450 uppercase tracking-widest mt-1 block">
                                ${item.tracks.length} ${item.tracks.length === 1 ? 'música' : 'músicas'}
                            </span>
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;
        }

        window.changeMobileAlbumPage = function(newPage) {
            const albumsKeys = Object.keys(albumsMap);
            const totalPages = Math.ceil(albumsKeys.length / mobileAlbumsPageSize);
            if (newPage < 1 || newPage > totalPages) return;
            mobileAlbumsPage = newPage;
            renderAlbumsCatalog();
            lucide.createIcons();
            
            const pane = document.getElementById('pane-albuns');
            if (pane) pane.scrollTop = 0;
        };

        window.changeMobileArtistPage = function(newPage) {
            mobileArtistsPage = newPage;
            renderArtistsCatalog();
            lucide.createIcons();
            
            const pane = document.getElementById('pane-artistas');
            if (pane) pane.scrollTop = 0;
        };

        // Render Favorites list
        function renderFavoritesCatalog() {
            const container = document.getElementById('favorites-container');
            const favorites = allTracks.filter(track => allFavorites.includes(String(track.id)));
            const actionsBlock = document.getElementById('favorites-actions-mobile');

            if (favorites.length === 0) {
                if (actionsBlock) actionsBlock.classList.add('hidden');
                container.innerHTML = '<div class="text-center text-xs text-slate-600 py-12">Você ainda não curtiu nenhuma música. Marque faixas com o ícone de coração para salvá-las aqui!</div>';
                return;
            }

            if (actionsBlock) actionsBlock.classList.remove('hidden');

            let html = '';
            favorites.forEach(track => {
                const highlight = isTrackCurrentlyPlaying(track.id);

                html += `
                    <div class="flex items-center justify-between py-2.5 border-b border-slate-900/30 hover:bg-slate-950/20 rounded-xl px-2 transition">
                        <div class="flex items-center gap-3 flex-grow min-w-0" onclick="playSingleTrackImmediate('${track.id}')">
                            <img src="${track.cover_url || 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=100'}" class="w-9 h-9 rounded-lg object-cover shrink-0" referrerpolicy="no-referrer">
                            <div class="truncate pr-2">
                                <h5 class="text-xs font-bold leading-tight ${highlight ? 'text-sky-400' : 'text-slate-100'}">${track.title}</h5>
                                <p class="text-[9px] text-slate-500 truncate mt-0.5">${track.artist || 'Artista Desconhecido'}</p>
                            </div>
                        </div>
                        <button onclick="toggleFavEvent(event, '${track.id}')" class="p-1 px-2 text-rose-500 hover:text-white">
                            <i data-lucide="heart" class="w-3.5 h-3.5 text-rose-500 fill-current hover:scale-110 transition" title="Remover dos favoritos"></i>
                        </button>
                    </div>
                `;
            });

            container.innerHTML = html;
        }

        // Check if track is active playing highlight
        function isTrackCurrentlyPlaying(id) {
            if (activeQueue.length > 0 && activeQueueIdx >= 0) {
                return String(activeQueue[activeQueueIdx].id) === String(id);
            }
            return false;
        }

        // Switch bottom navigational tabs
        function switchTab(tabId) {
            activeTab = tabId;
            
            // Toggle panes visibility
            const panes = ['inicio', 'albuns', 'buscar', 'favoritos', 'artistas', 'podcast', 'radios', 'shows', 'clipes'];
            panes.forEach(p => {
                const element = document.getElementById('pane-' + p);
                if (element) {
                    if (p === tabId) {
                        element.classList.remove('hidden');
                    } else {
                        element.classList.add('hidden');
                    }
                }
            });

            // Toggle active navigation colors (preservando hidden em abas de vídeo desativadas)
            panes.forEach(p => {
                const navBtn = document.getElementById('navbtn-' + p);
                if (navBtn) {
                    const keepHidden = navBtn.classList.contains('hidden') ? ' hidden' : '';
                    if (p === tabId) {
                        navBtn.className = "flex flex-col items-center justify-center p-1.5 px-2.5 text-sky-450 cursor-pointer shrink-0" + keepHidden;
                    } else {
                        navBtn.className = "flex flex-col items-center justify-center p-1.5 px-2.5 text-slate-500 hover:text-white cursor-pointer shrink-0" + keepHidden;
                    }
                }
            });

            // Re-render favorites inside tab if clicked
            if (tabId === 'inicio') {
                renderInicioCatalog();
                lucide.createIcons();
            } else if (tabId === 'favoritos') {
                renderFavoritesCatalog();
                lucide.createIcons();
            } else if (tabId === 'artistas') {
                renderArtistsCatalog();
                lucide.createIcons();
            } else if (tabId === 'podcast') {
                loadPodcastsPhp();
                if (window.loadPodcastAutoSyncConfigMobile) window.loadPodcastAutoSyncConfigMobile();
                lucide.createIcons();
            } else if (tabId === 'radios') {
                loadRadiosPhp();
                lucide.createIcons();
            } else if (tabId === 'shows') {
                if (window.loadMobileVideos) window.loadMobileVideos('shows');
                lucide.createIcons();
            } else if (tabId === 'clipes') {
                if (window.loadMobileVideos) window.loadMobileVideos('clips');
                lucide.createIcons();
            }
        }

        // Perform instant quick text queries
        function performSearch() {
            const input = document.getElementById('search-input');
            const q = input.value.toLowerCase().trim();
            const resultsBox = document.getElementById('search-results-container');

            if (q === '') {
                resultsBox.innerHTML = '<div class="text-center text-xs text-slate-650 py-8">Resultados da pesquisa aparecerão aqui.</div>';
                return;
            }

            const results = allTracks.filter(track => {
                return (track.title || '').toLowerCase().includes(q) || 
                       (track.artist || '').toLowerCase().includes(q) ||
                       (track.album || '').toLowerCase().includes(q) ||
                       (track.genre || '').toLowerCase().includes(q);
            });

            if (results.length === 0) {
                resultsBox.innerHTML = '<div class="text-center text-xs text-slate-550 py-8">Nenhum resultado encontrado.</div>';
                return;
            }

            let html = '';
            results.forEach(track => {
                const highlight = isTrackCurrentlyPlaying(track.id);
                const isFavorite = allFavorites.includes(String(track.id));

                html += `
                    <div class="flex items-center justify-between py-2 border-b border-slate-900/40 hover:bg-slate-950/20 rounded-xl px-2.5 transition">
                        <div class="flex items-center gap-3 flex-grow min-w-0" onclick="playSingleTrackImmediate('${track.id}')">
                            <img src="${track.cover_url || 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=100'}" class="w-8 h-8 rounded-lg object-cover shrink-0" referrerpolicy="no-referrer">
                            <div class="truncate pr-2">
                                <h5 class="text-xs font-bold leading-tight ${highlight ? 'text-sky-400' : 'text-slate-100'}">${track.title}</h5>
                                <p class="text-[9px] text-slate-500 truncate mt-0.5">${track.artist || 'Artista Desconhecido'}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button onclick="toggleFavEvent(event, '${track.id}')" class="p-1 px-2 text-slate-500 hover:text-white">
                                <i data-lucide="heart" class="w-3.5 h-3.5 ${isFavorite ? 'text-rose-500 fill-current' : ''}"></i>
                            </button>
                        </div>
                    </div>
                `;
            });

            resultsBox.innerHTML = html;
            lucide.createIcons();
        }

        function clearSearch() {
            const input = document.getElementById('search-input');
            input.value = '';
            performSearch();
        }

        // Open Bottom Sheet containing all album tracks
        function openAlbumSheet(encodedTitle) {
            const title = decodeURIComponent(encodedTitle);
            const album = albumsMap[title];
            if (!album) return;

            document.getElementById('sheet-album-title').textContent = album.title;
            document.getElementById('sheet-album-artist').textContent = album.artist;

            // Generate tracks inside bottom sheet list
            const container = document.getElementById('sheet-tracks-container');
            let html = '';

            album.tracks.forEach((track, index) => {
                const highlight = isTrackCurrentlyPlaying(track.id);
                
                html += `
                    <div class="flex items-center justify-between py-2.5 border-b border-slate-900/30 hover:bg-slate-950/20 px-2 rounded-xl transition">
                        <div class="flex items-center gap-3.5 flex-grow min-w-0" onclick="playFromAlbumTracks('${encodedTitle}', ${index})">
                            <span class="text-[10px] font-mono text-slate-600 font-bold w-4 text-center ${highlight ? 'text-sky-450' : ''}">${index + 1}</span>
                            <div class="truncate">
                                <h5 class="text-xs font-bold leading-tight ${highlight ? 'text-sky-400 font-extrabold' : 'text-slate-150'}">${track.title}</h5>
                                <p class="text-[9px] text-slate-500 truncate mt-0.5">${track.artist || 'Artista Desconhecido'}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 pl-2">
                            <span class="text-[9px] text-slate-600 font-mono shrink-0">${formatSecs(track.duration || 180)}</span>
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;

            if (album.tracks.length > 15) {
                container.style.maxHeight = '480px';
                container.style.overflowY = 'auto';
            } else {
                container.style.maxHeight = 'none';
                container.style.overflowY = 'visible';
            }

            // Set up Play All / Shuffle buttons
            document.getElementById('sheet-play-all').onclick = () => {
                playFullQueueList(album.tracks, 0);
                closeAlbumSheet();
            };
            document.getElementById('sheet-shuffle').onclick = () => {
                playFullQueueListShuffled(album.tracks);
                closeAlbumSheet();
            };

            const sheetBg = document.getElementById('album-sheet');
            sheetBg.classList.remove('hidden');
            setTimeout(() => {
                const sheetInner = sheetBg.querySelector('.bottom-sheet');
                sheetInner.classList.remove('bottom-sheet-hidden');
                sheetInner.classList.add('bottom-sheet-visible');
            }, 10);
        }

        function closeAlbumSheet() {
            const sheetBg = document.getElementById('album-sheet');
            const sheetInner = sheetBg.querySelector('.bottom-sheet');
            sheetInner.classList.add('bottom-sheet-hidden');
            sheetInner.classList.remove('bottom-sheet-visible');
            setTimeout(() => {
                sheetBg.classList.add('hidden');
            }, 300);
        }

        // Instant play a single song
        function playSingleTrackImmediate(idStr) {
            const track = allTracks.find(t => String(t.id) === String(idStr));
            if (!track) return;

            activeQueue = [track];
            activeQueueIdx = 0;
            loadAndPlayTrack();
        }

        // Play from sheet contextual tracklist
        function playFromAlbumTracks(encodedTitle, index) {
            const title = decodeURIComponent(encodedTitle);
            const album = albumsMap[title];
            if (!album) return;

            playFullQueueList(album.tracks, index);
        }

        // Set list as active playback queue
        function playFullQueueList(trackList, startIndex = 0) {
            activeQueue = [...trackList];
            activeQueueIdx = startIndex;
            loadAndPlayTrack();
        }

        // Shuffle queue and trigger play
        function playFullQueueListShuffled(trackList) {
            const shuffled = [...trackList].sort(() => Math.random() - 0.5);
            activeQueue = shuffled;
            activeQueueIdx = 0;
            loadAndPlayTrack();
        }

        function logTrackPlay(trackId) {
            try {
                const u = (currentUser && currentUser.username) ? currentUser.username : 'admin';
                const id = parseInt(trackId, 10);
                if (id && id > 0) {
                    fetch('api.php?route=log_play', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Username': u
                        },
                        body: JSON.stringify({
                            username: u,
                            song_id: id
                        })
                    }).catch(() => {});
                }
            } catch (e) {}
        }

        // core streaming loader
        async function loadAndPlayTrack() {
            if (activeQueue.length === 0 || activeQueueIdx < 0 || activeQueueIdx >= activeQueue.length) return;

            // Go to home page when starting to play a track
            switchTab('inicio');

            const track = activeQueue[activeQueueIdx];
            
            const isRadio = track.artist === 'Rádio On-line' || track.album === 'Sintonizada' || String(track.file_name || track.fileName || "").includes('://');

            audio.onerror = null;
            if (isRadio) {
                const streamUrl = track.fileName || track.file_name || track.url;
                audio.src = window.getAbsoluteUrl(API + '?route=proxy_radio&url=' + encodeURIComponent(streamUrl) + '&name=' + encodeURIComponent(track.title || '') + '&_t=' + Date.now());
                audio.onerror = function() {
                    audio.onerror = null;
                    if (!mobileAudioContext && streamUrl && (streamUrl.startsWith('http://') || streamUrl.startsWith('https://')) && !streamUrl.includes('.m3u') && !streamUrl.includes('.pls')) {
                        audio.src = streamUrl;
                        audio.play().catch(() => {});
                    }
                };
            } else {
                // Build streaming URL from api with Cache Support
                const rawUrl = window.getAbsoluteUrl(API + '?route=stream&id=' + track.id);
                try {
                    if (window.getAudioSourceCachedAndFetch) {
                        audio.src = await window.getAudioSourceCachedAndFetch(track.id, rawUrl, track);
                    } else {
                        audio.src = rawUrl;
                    }
                } catch (cacErr) {
                    console.error('Erro de Cache, tocando do link direto:', cacErr);
                    audio.src = rawUrl;
                }
            }
            
            // Show bottom mini player bar
            document.getElementById('mini-player').classList.remove('hidden');
            
            // Update Mini Player metadata label UI
            document.getElementById('mini-title').textContent = track.title;
            document.getElementById('mini-artist').textContent = track.artist || 'Artista Desconhecido';
            document.getElementById('mini-cover-art').src = track.cover_url || 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=200';
            document.getElementById('mini-pulse-dot').classList.remove('hidden');

            // Update Expanded Full Player metadata UI
            document.getElementById('full-title').textContent = track.title;
            document.getElementById('full-artist').textContent = track.artist || 'Artista Desconhecido';
            document.getElementById('full-cover-art').src = track.cover_url || 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=450';
            document.getElementById('full-genre-pill').textContent = track.genre || 'Audio';
            
            // Reset cover spinning rotation
            const coverImg = document.getElementById('full-cover-art');
            coverImg.classList.add('paused-vinyl');
            coverImg.style.animation = 'none';
            coverImg.offsetHeight; // force reflow
            coverImg.style.animation = null;

            // Favorite status on heart icon
            updateFavPillIconStatus(track.id);

            audio.play()
                .then(() => {
                    coverImg.classList.remove('paused-vinyl');
                    updatePlayToggleUIState(true);
                })
                .catch(err => {
                    console.error('Falha de reprodução automática de áudio:', err);
                });

            if (track && track.id && !isRadio) {
                logTrackPlay(track.id);
            }

            // Refresh dashboards highlight state colors
            renderInicioCatalog();
            if (activeTab === 'favoritos') {
                renderFavoritesCatalog();
            }
            lucide.createIcons();

            // Fire queue prefetching (Fila Cache) automatically in background
            triggerMobileQueuePrefetch().catch(err => console.warn('[Prefetch Trigger Failed]', err));
        }

        // Toggle music session play/pause state
        function togglePlayPause() {
            if (audio.paused) {
                audio.play()
                    .then(() => {
                        updatePlayToggleUIState(true);
                        document.getElementById('full-cover-art').classList.remove('paused-vinyl');
                        document.getElementById('mini-pulse-dot').classList.remove('hidden');
                    });
            } else {
                audio.pause();
                updatePlayToggleUIState(false);
                document.getElementById('full-cover-art').classList.add('paused-vinyl');
                document.getElementById('mini-pulse-dot').classList.add('hidden');
            }
        }

        function playPrevious() {
            if (activeQueue.length === 0) return;
            activeQueueIdx--;
            if (activeQueueIdx < 0) {
                activeQueueIdx = activeQueue.length - 1; // go to last
            }
            loadAndPlayTrack();
        }

        function playNext() {
            if (activeQueue.length === 0) return;
            
            if (isShuffleActive) {
                activeQueueIdx = Math.floor(Math.random() * activeQueue.length);
            } else {
                activeQueueIdx++;
                if (activeQueueIdx >= activeQueue.length) {
                    activeQueueIdx = 0; // wrap back
                }
            }
            loadAndPlayTrack();
        }

        // Handle native browser ended state
        function handleTrackEnded() {
            if (isLoopActive) {
                audio.currentTime = 0;
                audio.play();
            } else {
                playNext();
            }
        }

        // Update UI control icons based on playback state
        function updatePlayToggleUIState(playing) {
            const miniBtn = document.getElementById('mini-play-btn');
            const fullBtn = document.getElementById('full-play-btn');

            if (playing) {
                miniBtn.innerHTML = '<i data-lucide="pause" class="w-3.5 h-3.5 fill-current"></i>';
                fullBtn.innerHTML = '<i data-lucide="pause" class="w-6 h-6 fill-current text-white"></i>';
            } else {
                miniBtn.innerHTML = '<i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i>';
                fullBtn.innerHTML = '<i data-lucide="play" class="w-6 h-6 fill-current text-white"></i>';
            }
            lucide.createIcons();
        }

        // Favorite Toggle functions
        async function toggleFavEvent(e, idStr) {
            e.stopPropagation();
            if (!currentUser) return;

            try {
                const response = await fetch('api.php?route=favorites_toggle', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username: currentUser.username, trackId: idStr })
                });
                
                allFavorites = await response.json();
                
                // Refresh visuals
                renderInicioCatalog();
                renderFavoritesCatalog();
                updateFavPillIconStatus(idStr);
                lucide.createIcons();
            } catch (err) {
                console.error('Falha ao alternar favoritos:', err);
            }
        }

        async function toggleFavoriteActiveSong() {
            if (activeQueue.length === 0 || activeQueueIdx < 0) return;
            const track = activeQueue[activeQueueIdx];
            
            // Synthetic click behavior
            const mockEvent = { stopPropagation: () => {} };
            await toggleFavEvent(mockEvent, track.id);
        }

        function updateFavPillIconStatus(idStr) {
            const isFav = allFavorites.includes(String(idStr));
            const favBtn = document.getElementById('full-player-fav-btn');
            if (!favBtn) return;

            if (isFav) {
                favBtn.className = "p-2.5 bg-slate-950/60 border border-slate-900 text-rose-500 rounded-2xl transition cursor-pointer";
                favBtn.innerHTML = '<i data-lucide="heart" class="w-4 h-4 fill-current"></i>';
            } else {
                favBtn.className = "p-2.5 bg-slate-950/60 border border-slate-900 text-slate-400 hover:text-white rounded-2xl transition cursor-pointer";
                favBtn.innerHTML = '<i data-lucide="heart" class="w-4 h-4"></i>';
            }
            lucide.createIcons();
        }

        // Progress timelines & seek controls
        function updateAudioProgress() {
            const total = audio.duration || 0;
            const current = audio.currentTime || 0;
            
            // Avoid sliders glitches on start block
            if (isNaN(total) || total <= 0) return;

            // Updates sliders values
            const percent = (current / total) * 100;
            document.getElementById('mini-progress-filled').style.width = percent + '%';
            
            const slider = document.getElementById('seek-slider');
            slider.max = Math.floor(total);
            slider.value = Math.floor(current);

            // Update timestamps labels text
            document.getElementById('time-current').textContent = formatSecs(current);

            // Auto-scroll lyrics smoothly in PHP mode if lyrics container text exceeds its height
            const lyricsModal = document.getElementById('lyrics-modal');
            const lyricsContent = document.getElementById('lyrics-content');
            if (lyricsModal && !lyricsModal.classList.contains('hidden') && lyricsContent && !audio.paused) {
                const lastScroll = window.phpLyricsLastScroll || 0;
                if (Date.now() - lastScroll > 5000) {
                    const scrollHeight = lyricsContent.scrollHeight;
                    const clientHeight = lyricsContent.clientHeight;
                    if (scrollHeight > clientHeight) {
                        const progress = current / total;
                        const targetScroll = Math.max(0, (scrollHeight - clientHeight) * progress);
                        if (Math.abs(lyricsContent.scrollTop - targetScroll) >= 1.5) {
                            window.phpLyricsIsProgrammaticScroll = true;
                            lyricsContent.scrollTo({
                                top: targetScroll,
                                behavior: 'smooth'
                            });
                        }
                    }
                }
            }
        }

        function updateAudioDuration() {
            const total = audio.duration || 0;
            if (!isNaN(total) && total > 0) {
                document.getElementById('time-total').textContent = formatSecs(total);
                document.getElementById('seek-slider').max = Math.floor(total);
            }
        }

        function handleSeekChange(e) {
            const time = parseFloat(e.target.value);
            if (!isNaN(time)) {
                audio.currentTime = time;
            }
        }

        function handleVolumeChange(e) {
            const vol = parseFloat(e.target.value);
            if (!isNaN(vol)) {
                audio.volume = vol;
            }
        }

        // Toggle Playback shuffle controls
        function toggleShuffle() {
            isShuffleActive = !isShuffleActive;
            const shuffleBtn = document.getElementById('full-shuffle-btn');
            if (isShuffleActive) {
                shuffleBtn.className = "p-2 bg-sky-500/10 border border-sky-500/20 rounded-xl text-sky-400 transition";
            } else {
                shuffleBtn.className = "p-2 bg-slate-950/40 border border-transparent rounded-xl text-slate-500 hover:text-white transition";
            }
        }

        // Toggle repeat loop controls
        function toggleLoop() {
            isLoopActive = !isLoopActive;
            const loopBtn = document.getElementById('full-loop-btn');
            if (isLoopActive) {
                loopBtn.className = "p-2 bg-sky-500/10 border border-sky-500/20 rounded-xl text-sky-400 transition";
            } else {
                loopBtn.className = "p-2 bg-slate-950/40 border border-transparent rounded-xl text-slate-500 hover:text-white transition";
            }
        }

        // Full Interactive HUD layout triggers
        function expandFullPlayer() {
            document.getElementById('expanded-player').classList.remove('hidden');
            document.getElementById('expanded-player').classList.add('flex');
        }

        function collapseFullPlayer() {
            document.getElementById('expanded-player').classList.add('hidden');
            document.getElementById('expanded-player').classList.remove('flex');
        }

        // Library database physical scan trigger for admins
        async function triggerLibraryScan() {
            if (!confirm('Deseja ler e sincronizar a pasta de músicas do servidor agora?')) return;
            
            const btn = document.getElementById('admin-scan-btn');
            btn.classList.add('animate-spin');

            try {
                const response = await fetch('api.php?route=scan', { method: 'POST' });
                const result = await response.json();
                
                btn.classList.remove('animate-spin');
                
                if (result.status === 'ok' || result.success) {
                    showToast('Varredura completa com sucesso! Encontradas novas faixas.', 'success');
                } else {
                    showToast('Resultado da Varredura: ' + JSON.stringify(result));
                }

                // Reload current lists
                await loadCatalogData();
            } catch (err) {
                btn.classList.remove('animate-spin');
                showToast('Erro ao varrer diretório de músicas: ' + err.message);
            }
        }

        // Clear persistence details & logout
        window.nativeLogoutUser = function() {
            localStorage.removeItem('music_user_profile');
            currentUser = null;
            const mPlayer = document.getElementById('mini-player');
            if (mPlayer) mPlayer.classList.add('hidden');
            audio.pause();
            showLogin();
        };

        function handleLogout() {
            if (!confirm('Deseja mesmo desconectar-se do player?')) return;
            window.nativeLogoutUser();
        }

        // Formatter utilities helper
        function formatSecs(secs) {
            if (isNaN(secs) || secs < 0) return '0:00';
            const m = Math.floor(secs / 60);
            const s = Math.floor(secs % 60);
            return `${m}:${s < 10 ? '0' : ''}${s}`;
        }

        function normalizeMobileArtistKey(val) {
            return String(val || '').trim().toLowerCase();
        }
        function normalizeMobileSearchText(val) {
            return String(val || '').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        function isSameMobileArtist(a, b) {
            return normalizeMobileArtistKey(a) === normalizeMobileArtistKey(b);
        }

        window.mobileArtistsActiveLetter = '';
        window.mobileAllArtistsOrdered = [];

        function getMobileArtistIndexLetter(name) {
            const clean = String(name || '').trim().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            const ch = clean.charAt(0).toUpperCase();
            return (ch >= 'A' && ch <= 'Z') ? ch : '#';
        }

        window.jumpMobileArtistsToLetter = function(letter) {
            if (!letter) return;
            const queryEl = document.getElementById('artists-search-input');
            if (queryEl && queryEl.value.trim() !== '') {
                queryEl.value = '';
                window.renderArtistsCatalog();
            }
            const list = Array.isArray(window.mobileAllArtistsOrdered) ? window.mobileAllArtistsOrdered : [];
            const idx = list.findIndex(a => getMobileArtistIndexLetter(a.name) === letter);
            if (idx < 0) return;

            window.mobileArtistsActiveLetter = letter;
            mobileArtistsPage = Math.floor(idx / mobileArtistsPageSize) + 1;
            window.renderArtistsCatalog();
            if (typeof lucide !== 'undefined' && lucide.createIcons) lucide.createIcons();

            const targetCard = document.querySelector(`#artists-grid-container [data-mob-artist-letter="${CSS.escape(letter)}"]`);
            if (targetCard) {
                targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                targetCard.classList.add('ring-2', 'ring-sky-400/70');
                setTimeout(() => targetCard.classList.remove('ring-2', 'ring-sky-400/70'), 900);
            }
        };

        // Render Bento Grid of Artists with Pagination on Top
        window.renderArtistsCatalog = function() {
            const container = document.getElementById('artists-grid-container');
            const alphaBar = document.getElementById('mobile-artists-alpha-bar');
            if (!container) return;

            // Get query if search input exists (ignorando maiúsculas/minúsculas e acentos)
            const queryEl = document.getElementById('artists-search-input');
            const query = queryEl ? normalizeMobileSearchText(queryEl.value) : '';

            // Group by artist name case-insensitively (excluding podcasts)
            const allArtistsMap = {};
            allTracks.forEach(track => {
                const g = String(track.genre || '').trim().toLowerCase();
                const a = String(track.artist || '').trim().toLowerCase();
                const alb = String(track.album || '').trim().toLowerCase();
                const fn = String(track.file_name || track.fileName || '').trim().toLowerCase().replace(/\\/g, '/');
                if (g === 'podcast' || g === 'podcasts' || g.includes('podcast')) return;
                if (a === 'podcast' || a === 'podcasts') return;
                if (alb === 'podcast' || alb === 'podcasts') return;
                if (fn.startsWith('podcast/') || fn.includes('/podcast/')) return;

                const artistName = String(track.artist || 'Artista Desconhecido').trim() || 'Artista Desconhecido';
                const artistKey = normalizeMobileArtistKey(artistName);

                if (!allArtistsMap[artistKey]) {
                    let officialPhoto = '';
                    if (window.customArtistPhotos) {
                        const cleanName = String(artistName).trim();
                        if (window.customArtistPhotos[artistName]) {
                            officialPhoto = window.customArtistPhotos[artistName];
                        } else if (window.customArtistPhotos[cleanName]) {
                            officialPhoto = window.customArtistPhotos[cleanName];
                        } else {
                            const lower = cleanName.toLowerCase();
                            const foundKey = Object.keys(window.customArtistPhotos).find(k => k.trim().toLowerCase() === lower);
                            if (foundKey) officialPhoto = window.customArtistPhotos[foundKey];
                        }
                    }
                    allArtistsMap[artistKey] = {
                        name: artistName,
                        photo: officialPhoto,
                        tracksCount: 0,
                        albums: []
                    };
                }
                allArtistsMap[artistKey].tracksCount++;
                if (track.album && !allArtistsMap[artistKey].albums.includes(track.album)) {
                    allArtistsMap[artistKey].albums.push(track.album);
                }
            });

            const allOrdered = Object.values(allArtistsMap).sort((a, b) => a.name.localeCompare(b.name, 'pt-BR', { sensitivity: 'base' }));
            window.mobileAllArtistsOrdered = allOrdered;

            if (alphaBar) {
                const avail = new Set(allOrdered.map(a => getMobileArtistIndexLetter(a.name)));
                const letters = [...'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split(''), '#'];
                alphaBar.innerHTML = letters.map(l => {
                    const has = avail.has(l);
                    const isAct = has && window.mobileArtistsActiveLetter === l;
                    return `<button type="button" onclick="window.jumpMobileArtistsToLetter('${l}')" ${!has ? 'disabled' : ''} class="shrink-0 min-w-[26px] h-7 px-1.5 rounded-lg text-[10px] font-black uppercase border transition ${isAct ? 'bg-sky-500 text-white border-sky-400' : (has ? 'bg-slate-900/80 text-slate-300 border-slate-800 hover:bg-sky-500/20 hover:text-white cursor-pointer' : 'bg-slate-950/40 text-slate-700 border-transparent opacity-35')}">${l}</button>`;
                }).join('');
            }

            const artists = query
                ? allOrdered.filter(a => normalizeMobileSearchText(a.name).includes(query))
                : allOrdered;

            if (artists.length === 0) {
                container.innerHTML = '<div class="col-span-2 text-center text-xs text-slate-650 py-12">Nenhum artista encontrado no catálogo.</div>';
                return;
            }

            const totalPages = Math.ceil(artists.length / mobileArtistsPageSize);
            if (mobileArtistsPage > totalPages) {
                mobileArtistsPage = 1;
            }

            const startIndex = (mobileArtistsPage - 1) * mobileArtistsPageSize;
            const endIndex = startIndex + mobileArtistsPageSize;
            const pageArtists = artists.slice(startIndex, endIndex);

            let html = '';
            if (totalPages > 1) {
                html += `
                    <div class="col-span-2 flex items-center justify-between pb-3 border-b border-slate-900/60 mb-2 select-none">
                        <button onclick="changeMobileArtistPage(${mobileArtistsPage - 1})" ${mobileArtistsPage === 1 ? 'disabled' : ''} class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 disabled:opacity-30 disabled:pointer-events-none text-[10px] font-bold rounded-lg text-slate-400 hover:text-white transition cursor-pointer flex items-center gap-1 h-8">
                            <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i> Anterior
                        </button>
                        <span class="text-[10px] text-slate-500 font-mono font-bold">Pág. ${mobileArtistsPage} de ${totalPages}</span>
                        <button onclick="changeMobileArtistPage(${mobileArtistsPage + 1})" ${mobileArtistsPage === totalPages ? 'disabled' : ''} class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 disabled:opacity-30 disabled:pointer-events-none text-[10px] font-bold rounded-lg text-slate-400 hover:text-white transition cursor-pointer flex items-center gap-1 h-8">
                            Próxima <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                `;
            }

            const seenPageLetters = new Set();
            pageArtists.forEach(artist => {
                const photoUrl = artist.photo || 'https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?w=200';
                const aLetter = getMobileArtistIndexLetter(artist.name);
                const letterAttr = !seenPageLetters.has(aLetter) ? ` data-mob-artist-letter="${aLetter}"` : '';
                seenPageLetters.add(aLetter);
                
                html += `
                    <div${letterAttr} onclick="openArtistSheet('${encodeURIComponent(artist.name)}')" class="bg-slate-950/40 border border-slate-900 p-3 rounded-2xl flex flex-col items-center text-center gap-2.5 shadow hover:border-sky-500/20 active:scale-98 transition">
                        <div class="w-16 h-16 rounded-full overflow-hidden border-2 border-slate-800 bg-slate-900 shrink-0">
                            <img src="${photoUrl}" class="w-full h-full object-cover" referrerpolicy="no-referrer">
                        </div>
                        <div class="truncate w-full pr-1">
                            <h5 class="text-xs font-black leading-tight text-white truncate">${artist.name}</h5>
                            <p class="text-[9px] text-slate-500 truncate mt-0.5">${artist.albums.length} ${artist.albums.length === 1 ? 'álbum' : 'álbuns'}</p>
                        </div>
                        <div class="w-full space-y-1.5 pt-1.5 border-t border-slate-900/60" onclick="event.stopPropagation()">
                            <div class="flex items-center gap-1.5 w-full">
                                <button onclick="event.stopPropagation(); playArtistAllMobile('${encodeURIComponent(artist.name)}')" class="flex-1 py-1.5 bg-sky-500/20 hover:bg-sky-500 text-sky-400 hover:text-white border border-sky-500/30 rounded-xl text-[10px] font-bold transition flex items-center justify-center gap-1 cursor-pointer" title="Tocar todas as músicas">
                                    <i data-lucide="play" class="w-3 h-3 fill-current"></i> Play
                                </button>
                                <button onclick="event.stopPropagation(); playArtistShuffledMobile('${encodeURIComponent(artist.name)}')" class="flex-1 py-1.5 bg-slate-900 hover:bg-slate-800 text-slate-300 hover:text-white border border-slate-800 rounded-xl text-[10px] font-bold transition flex items-center justify-center gap-1 cursor-pointer" title="Tocar em modo aleatório">
                                    <i data-lucide="shuffle" class="w-3 h-3 text-sky-400"></i> Shuffle
                                </button>
                            </div>
                            <button type="button" onclick="event.stopPropagation(); window.openMobileArtistTop10Sheet('${encodeURIComponent(artist.name)}')" class="w-full py-1.5 bg-rose-500/15 hover:bg-rose-500 text-rose-300 hover:text-white border border-rose-500/30 rounded-xl text-[10px] font-black uppercase tracking-wider transition flex items-center justify-center gap-1 cursor-pointer" title="Abrir Top 10 músicas do artista">
                                <i data-lucide="flame" class="w-3 h-3"></i> Top 10
                            </button>
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;
        };

        window.playArtistAllMobile = function(encodedArtistName) {
            const artistName = decodeURIComponent(encodedArtistName);
            const tracks = allTracks.filter(t => isSameMobileArtist(t.artist, artistName));
            if (tracks.length === 0) return;
            playFullQueueList(tracks);
        };

        window.playArtistShuffledMobile = function(encodedArtistName) {
            const artistName = decodeURIComponent(encodedArtistName);
            const tracks = allTracks.filter(t => isSameMobileArtist(t.artist, artistName));
            if (tracks.length === 0) return;
            playFullQueueListShuffled(tracks);
        };

        window.play50RandomTracksMobile = function() {
            if (!allTracks || allTracks.length === 0) return;
            const shuffled = [...allTracks].sort(() => Math.random() - 0.5);
            const selected50 = shuffled.slice(0, 50);
            if (selected50.length > 0) {
                playFullQueueList(selected50);
            }
        };

        window.performArtistsSearch = function() {
            mobileArtistsPage = 1;
            renderArtistsCatalog();
            lucide.createIcons();
        };

        window.clearArtistsSearch = function() {
            const input = document.getElementById('artists-search-input');
            if (input) {
                input.value = '';
            }
            performArtistsSearch();
        };

        const PODCAST_PRESETS_POOL = [
            { name: 'NerdCast', url: 'https://jnfilter.gabrielgio.me/' },
            { name: 'Inteligência Ltda', url: 'https://anchor.fm/s/6cf4d5a0/podcast/rss' },
            { name: 'Flow', url: 'https://anchor.fm/s/a5637400/podcast/rss' }
        ];

        const RADIO_PRESETS_POOL = [
            { name: 'Kiss FM', url: 'https://playerservices.streamtheworld.com/api/livestream-redirect/RADIO_KISSFM_ADP.aac' },
            { name: '89 FM A Rádio Rock', url: 'https://playerservices.streamtheworld.com/api/livestream-redirect/RADIO_89FM_ADP.aac' },
            { name: 'Jovem Pan News', url: 'https://stream.zeno.fm/vlcraijc6yiuv' },
            { name: 'Antena 1', url: 'https://antenaone.crossradio.com.br/stream/1' }
        ];

        function renderPodcastSuggestionsMobile() {
            const container = document.getElementById('mobile-podcast-suggestions');
            if (!container) return;
            const selected = PODCAST_PRESETS_POOL;
            let html = '';
            selected.forEach(item => {
                html += '<button onclick="setPodcastFeedPreset(\'' + item.url + '\')" class="bg-slate-900 border border-slate-800/40 hover:bg-slate-800 text-slate-300 px-2 py-1 rounded-lg transition text-[9px] cursor-pointer inline-flex items-center gap-0.5"><i data-lucide="plus" class="w-2.5 h-2.5 text-orange-400"></i> ' + item.name + '</button>';
            });
            container.innerHTML = html;
            if (window.lucide) window.lucide.createIcons();
        }

        function renderRadioSuggestionsMobile() {
            const container = document.getElementById('mobile-radio-suggestions');
            if (!container) return;
            const selected = RADIO_PRESETS_POOL;
            let html = '';
            selected.forEach(item => {
                html += '<button onclick="setRadioPreset(\'' + item.name + '\', \'' + item.url + '\')" class="bg-slate-900 border border-slate-800/40 hover:bg-slate-800 text-slate-300 px-2 py-1 rounded-lg transition text-[9px] cursor-pointer inline-flex items-center gap-0.5"><i data-lucide="plus" class="w-2.5 h-2.5 text-emerald-400"></i> ' + item.name + '</button>';
            });
            container.innerHTML = html;
            if (window.lucide) window.lucide.createIcons();
        }

        let allPodcasts = [];

        async function loadPodcastsPhp() {
            renderPodcastSuggestionsMobile();
            const loadingEl = document.getElementById('podcasts-loading');
            const emptyEl = document.getElementById('podcasts-empty');
            const gridEl = document.getElementById('podcasts-grid');
            const detailsEl = document.getElementById('podcast-details');

            loadingEl.classList.remove('hidden');
            emptyEl.classList.add('hidden');
            gridEl.innerHTML = '';
            detailsEl.classList.add('hidden');

            try {
                const res = await fetch(API + '?route=podcasts');
                allPodcasts = await res.json();
                loadingEl.classList.add('hidden');

                if (allPodcasts.length === 0) {
                    emptyEl.classList.remove('hidden');
                    return;
                }

                allPodcasts.forEach(pod => {
                    const card = document.createElement('div');
                    card.className = "group bg-slate-950/40 border border-slate-900 hover:border-slate-800 rounded-2xl p-4 transition duration-300 transform hover:-translate-y-1 cursor-pointer";
                    card.onclick = () => showPodcastDetailsPhp(pod.name);

                    const imgUrl = pod.coverUrl || 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?w=150';
                    card.innerHTML = `
                        <div class="aspect-square relative w-full rounded-xl overflow-hidden bg-slate-900 mb-3 shadow">
                            <img src="${imgUrl}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" referrerpolicy="no-referrer">
                            <div class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center">
                                <div class="w-10 h-10 bg-orange-500 rounded-full flex items-center justify-center text-white shadow-md transform scale-90 group-hover:scale-100 transition">
                                    <i data-lucide="play" class="w-4 h-4 fill-white text-white ml-0.5"></i>
                                </div>
                            </div>
                        </div>
                        <h4 class="text-xs font-bold text-white truncate leading-tight">${pod.name}</h4>
                        <p class="text-[10px] text-slate-500 mt-1 truncate">${pod.episodes.length} episódios no disco</p>
                    `;
                    gridEl.appendChild(card);
                });
                lucide.createIcons();
            } catch (err) {
                console.error(err);
                loadingEl.classList.add('hidden');
                gridEl.innerHTML = '<div class="col-span-1 text-center text-xs text-red-500 py-12">Falha ao ler os podcasts sincronizados.</div>';
            }
        }
        window.loadPodcastsPhp = loadPodcastsPhp;

        function showPodcastDetailsPhp(podName) {
            const pod = allPodcasts.find(p => p.name === podName);
            if (!pod) return;

            const detailsEl = document.getElementById('podcast-details');
            document.getElementById('pod-detail-name').textContent = pod.name;
            document.getElementById('pod-detail-img').src = pod.coverUrl || 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?w=150';

            // Configurar limite e botão de atualização
            const limitSelect = document.getElementById('pod-detail-limit');
            if (limitSelect) {
                limitSelect.value = String(pod.limit || 5);
                limitSelect.onchange = async () => {
                    await window.updateSelectedPodcastLimitMobile(pod.name, limitSelect.value);
                };
            }
            const updateBtn = document.getElementById('pod-detail-update-btn');
            if (updateBtn) {
                updateBtn.onclick = async () => {
                    const currentLimit = limitSelect ? (limitSelect.value === 'all' ? 'all' : parseInt(limitSelect.value)) : 5;
                    await window.runPodcastSync(pod.feedUrl, currentLimit, updateBtn);
                };
            }

            const deleteBtn = document.getElementById('pod-detail-delete-btn');
            if (deleteBtn) {
                deleteBtn.onclick = async () => {
                    if (!confirm(`Deseja realmente remover o canal de podcast "${pod.name}" e seus episódios do servidor?`)) return;
                    await window.deletePodcastMobile(pod.name);
                };
            }

            const listEl = document.getElementById('pod-episodes-list');
            listEl.innerHTML = '';

            if (!pod.episodes || pod.episodes.length === 0) {
                listEl.innerHTML = `
                    <div class="p-6 text-center bg-slate-900/40 border border-slate-900 rounded-xl space-y-1.5">
                        <i data-lucide="headphones" class="w-6 h-6 text-slate-600 mx-auto"></i>
                        <p class="text-xs font-bold text-slate-300">Nenhum episódio no disco</p>
                        <p class="text-[10px] text-slate-500">Podcast ativo. Toque em "Atualizar" para buscar e baixar os episódios do feed RSS.</p>
                    </div>
                `;
            } else {
                pod.episodes.forEach((ep, idx) => {
                    const epEl = document.createElement('div');
                    epEl.className = "group flex items-center justify-between p-3.5 bg-[#0a0f18]/45 hover:bg-orange-500/5 border border-slate-900/60 hover:border-orange-500/10 rounded-xl transition cursor-pointer";
                    
                    const mb = (ep.fileSize / (1024 * 1024)).toFixed(1);
                    
                    const minutes = Math.floor(ep.duration / 60);
                    const secs = ep.duration % 60;
                    const durStr = minutes + ":" + (secs < 10 ? "0" : "") + secs;

                    epEl.innerHTML = `
                        <div class="flex items-center gap-3.5 min-w-0" onclick="playPodcastEpisodePhp('${pod.name}', '${ep.id}')">
                            <div class="w-8 h-8 rounded-lg bg-slate-950 flex items-center justify-center text-slate-500 shrink-0 group-hover:bg-orange-500 group-hover:text-white transition">
                                <span class="text-xs group-hover:hidden font-mono font-bold">${idx + 1}</span>
                                <i data-lucide="play" class="w-3.5 h-3.5 fill-current hidden group-hover:block ml-0.5"></i>
                            </div>
                            <div class="truncate">
                                <h5 class="text-xs font-bold text-white group-hover:text-orange-400 transition truncate">${ep.title}</h5>
                                <p class="text-[10px] text-slate-500 mt-1 flex items-center gap-2">
                                    <span class="bg-slate-900 text-slate-500 px-1.5 py-0.2 rounded uppercase font-bold text-[8px]">${mb} MB</span>
                                    <span>•</span>
                                    <span>Pasta: <span class="font-mono text-slate-600">${ep.fileName}</span></span>
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 text-[11px] text-slate-500 pr-2">
                            <span class="font-mono">${durStr}</span>
                        </div>
                    `;
                    listEl.appendChild(epEl);
                });
            }

            const playAllBtn = document.getElementById('pod-play-all-btn');
            playAllBtn.onclick = () => {
                if (!pod.episodes || pod.episodes.length === 0) {
                    alert("Nenhum episódio disponível para tocar neste podcast. Toque em Atualizar para sincronizar.");
                    return;
                }
                const tracksToPlay = pod.episodes.map(convertPodcastEpisodeToPlayerTrack);
                playQueuePhp(tracksToPlay, 0);
            };

            detailsEl.classList.remove('hidden');
            detailsEl.scrollIntoView({ behavior: 'smooth' });
            lucide.createIcons();
        }
        window.showPodcastDetailsPhp = showPodcastDetailsPhp;

        async function deletePodcastMobile(podName) {
            if (currentUser && currentUser.role !== 'admin') {
                alert("Apenas administradores podem excluir canais de podcast.");
                return;
            }
            try {
                const res = await fetch(API + '?route=podcast_delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ podcastName: podName })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    if (window.loadData) await window.loadData();
                    await loadPodcastsPhp();
                    const detailsEl = document.getElementById('podcast-details');
                    if (detailsEl) detailsEl.classList.add('hidden');
                } else {
                    alert("Erro ao excluir podcast: " + (data.error || 'Falha ao processar.'));
                }
            } catch (e) {
                console.error(e);
                alert("Erro de rede ao excluir podcast.");
            }
        }
        window.deletePodcastMobile = deletePodcastMobile;

        window.playPodcastEpisodePhp = function(podName, epId) {
            const pod = allPodcasts.find(p => p.name === podName);
            if (!pod) return;
            const targetIdx = pod.episodes.findIndex(e => String(e.id) === String(epId));
            const tracksToPlay = pod.episodes.map(convertPodcastEpisodeToPlayerTrack);
            playQueuePhp(tracksToPlay, targetIdx !== -1 ? targetIdx : 0);
        };

        function playQueuePhp(queue, startIndex) {
            if (!queue || queue.length === 0) return;
            activeQueue = queue;
            activeQueueIdx = startIndex;
            loadAndPlayTrack();
        }

        window.setPodcastFeedPreset = function(url) {
            const inputs = document.querySelectorAll('#podcast-feed-input');
            inputs.forEach(input => {
                input.value = url;
            });
            window.runPodcastSync();
        };

        // --- SISTEMA DE ATUALIZAÇÃO AUTOMÁTICA DE PODCASTS (MOBILE) ---
        let podcastAutoSyncConfigMobile = {
            enabled: false,
            interval: 3600,
            retention: '5',
            lastSync: 0
        };
        let podcastAutoSyncTimerMobile = null;

        async function loadPodcastAutoSyncConfigMobile() {
            try {
                const res = await fetch(API + '?route=podcast_config');
                if (res.ok) {
                    podcastAutoSyncConfigMobile = await res.json();
                    updatePodcastAutoSyncUIMobile();
                }
            } catch (e) {
                console.error("Erro ao carregar config auto-sync podcast mobile:", e);
            }
        }
        window.loadPodcastAutoSyncConfigMobile = loadPodcastAutoSyncConfigMobile;

        function updatePodcastAutoSyncUIMobile() {
            const toggle = document.getElementById('podcast-auto-sync-toggle-m');
            const intervalSel = document.getElementById('podcast-auto-interval-m');
            const retentionSel = document.getElementById('podcast-auto-retention-m');
            const statusBadge = document.getElementById('podcast-auto-status-badge-m');
            const lastSyncEl = document.getElementById('podcast-last-sync-time-m');

            if (toggle) toggle.checked = !!podcastAutoSyncConfigMobile.enabled;
            if (intervalSel) intervalSel.value = String(podcastAutoSyncConfigMobile.interval || 3600);
            if (retentionSel) retentionSel.value = String(podcastAutoSyncConfigMobile.retention || '5');

            if (statusBadge) {
                if (podcastAutoSyncConfigMobile.enabled) {
                    statusBadge.className = "text-[8px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-400 border border-emerald-500/30";
                    statusBadge.textContent = "Ativo";
                } else {
                    statusBadge.className = "text-[8px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wider bg-slate-800 text-slate-400 border border-slate-700/50";
                    statusBadge.textContent = "Inativo";
                }
            }

            if (lastSyncEl) {
                if (podcastAutoSyncConfigMobile.lastSync && podcastAutoSyncConfigMobile.lastSync > 0) {
                    const d = new Date(podcastAutoSyncConfigMobile.lastSync * 1000);
                    lastSyncEl.textContent = "Última: " + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                } else {
                    lastSyncEl.textContent = "Última: Nunca";
                }
            }
        }
        window.updatePodcastAutoSyncUIMobile = updatePodcastAutoSyncUIMobile;

        async function savePodcastAutoSyncSettingsMobile() {
            if (currentUser && currentUser.role !== 'admin') return;

            const toggle = document.getElementById('podcast-auto-sync-toggle-m');
            const intervalSel = document.getElementById('podcast-auto-interval-m');
            const retentionSel = document.getElementById('podcast-auto-retention-m');
            const feedbackEl = document.getElementById('podcast-auto-sync-feedback-m');

            const payload = {
                enabled: toggle ? toggle.checked : false,
                interval: intervalSel ? parseInt(intervalSel.value) : 3600,
                retention: retentionSel ? retentionSel.value : '5'
            };

            try {
                const res = await fetch(API + '?route=podcast_config', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                if (res.ok) {
                    const data = await res.json();
                    podcastAutoSyncConfigMobile = data;
                    updatePodcastAutoSyncUIMobile();
                    if (feedbackEl) {
                        feedbackEl.classList.remove('hidden');
                        feedbackEl.textContent = 'Configurações de auto-sync salvas!';
                        setTimeout(() => feedbackEl.classList.add('hidden'), 3500);
                    }
                }
            } catch (e) {
                console.error("Erro ao salvar config auto-sync mobile:", e);
            }
        }
        window.savePodcastAutoSyncSettingsMobile = savePodcastAutoSyncSettingsMobile;

        async function runPodcastAutoSyncNowMobile(btn) {
            if (currentUser && currentUser.role !== 'admin') {
                showToast("Apenas administradores podem acionar a sincronização.");
                return;
            }
            const originalHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i data-lucide="refresh-cw" class="w-3 h-3 animate-spin"></i> Sincronizando...';
                if (window.lucide) lucide.createIcons();
            }

            const feedbackEl = document.getElementById('podcast-auto-sync-feedback-m');
            if (feedbackEl) {
                feedbackEl.classList.remove('hidden');
                feedbackEl.className = "p-2.5 rounded-xl text-[10px] border border-orange-500/20 bg-orange-500/10 text-orange-300";
                feedbackEl.textContent = 'Sincronizando feeds de podcasts salvos...';
            }

            try {
                const res = await fetch(API + '?route=podcasts_auto_sync', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' }
                });
                const data = await res.json();
                if (res.ok) {
                    podcastAutoSyncConfigMobile.lastSync = data.lastSync || Math.floor(Date.now() / 1000);
                    updatePodcastAutoSyncUIMobile();

                    if (feedbackEl) {
                        feedbackEl.className = "p-2.5 rounded-xl text-[10px] border border-emerald-500/20 bg-emerald-500/10 text-emerald-300";
                        feedbackEl.textContent = data.message || 'Sincronização concluída!';
                        setTimeout(() => feedbackEl.classList.add('hidden'), 4000);
                    }
                    if (window.loadCatalogData) await window.loadCatalogData();
                    await loadPodcastsPhp();
                } else {
                    if (feedbackEl) {
                        feedbackEl.className = "p-2.5 rounded-xl text-[10px] border border-red-500/20 bg-red-500/10 text-red-300";
                        feedbackEl.textContent = 'Erro: ' + (data.error || 'Falha ao sincronizar');
                    }
                }
            } catch (e) {
                console.error(e);
                if (feedbackEl) {
                    feedbackEl.className = "p-2.5 rounded-xl text-[10px] border border-red-500/20 bg-red-500/10 text-red-300";
                    feedbackEl.textContent = 'Erro de rede ao sincronizar.';
                }
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                    if (window.lucide) lucide.createIcons();
                }
            }
        }
        window.runPodcastAutoSyncNowMobile = runPodcastAutoSyncNowMobile;

        async function updateSelectedPodcastLimitMobile(podName, newLimit) {
            if (currentUser && currentUser.role !== 'admin') return;
            try {
                const res = await fetch(API + '?route=podcast_update_limit', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ podcastName: podName, limit: newLimit })
                });
                if (res.ok) {
                    const pod = allPodcasts.find(p => p.name === podName);
                    if (pod) pod.limit = newLimit;
                    if (window.loadCatalogData) await window.loadCatalogData();
                    await loadPodcastsPhp();
                    if (window.showPodcastDetailsPhp) window.showPodcastDetailsPhp(podName);
                }
            } catch (e) {
                console.error("Erro ao atualizar limite mobile:", e);
            }
        }
        window.updateSelectedPodcastLimitMobile = updateSelectedPodcastLimitMobile;

        function initPodcastAutoSyncWatcherMobile() {
            if (podcastAutoSyncTimerMobile) clearInterval(podcastAutoSyncTimerMobile);
            loadPodcastAutoSyncConfigMobile();

            podcastAutoSyncTimerMobile = setInterval(async () => {
                try {
                    if (!podcastAutoSyncConfigMobile.enabled) return;
                    const now = Math.floor(Date.now() / 1000);
                    const interval = podcastAutoSyncConfigMobile.interval || 3600;
                    const lastSync = podcastAutoSyncConfigMobile.lastSync || 0;

                    if (now - lastSync >= interval) {
                        const res = await fetch(API + '?route=podcasts_auto_sync', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' }
                        });
                        if (res.ok) {
                            const data = await res.json();
                            podcastAutoSyncConfigMobile.lastSync = data.lastSync || now;
                            updatePodcastAutoSyncUIMobile();
                            if (data.syncedCount > 0 && window.loadCatalogData) {
                                await window.loadCatalogData();
                                if (document.getElementById('pane-podcast') && !document.getElementById('pane-podcast').classList.contains('hidden')) {
                                    await loadPodcastsPhp();
                                }
                            }
                        }
                    }
                } catch (e) {
                    console.error("[Mobile Podcast Auto-Sync Error]:", e);
                }
            }, 60000);
        }
        window.initPodcastAutoSyncWatcherMobile = initPodcastAutoSyncWatcherMobile;

        window.runPodcastSync = async function(feedUrlOverride = null, maxEpisodesOverride = null, customBtn = null) {
            if (currentUser.role !== 'admin') {
                showToast("Apenas administradores podem gerenciar sincronização de Podcast.");
                return;
            }

            const input = document.getElementById('podcast-feed-input');
            const limitSelect = document.getElementById('podcast-max-episodes');
            const btn = customBtn || document.getElementById('btn-sync-podcast');
            if (!btn) return;

            const feedUrl = feedUrlOverride || (input ? input.value.trim() : '');
            if (!feedUrl) return;

            const maxEpisodesVal = maxEpisodesOverride !== null 
                ? maxEpisodesOverride 
                : (limitSelect ? (limitSelect.value === 'all' ? 'all' : parseInt(limitSelect.value)) : 5);

            const statusEl = document.getElementById('podcast-status-msg');
            if (statusEl) {
                statusEl.classList.remove('hidden');
                statusEl.className = "mt-4 p-4 rounded-xl text-xs flex items-center gap-2.5 bg-slate-900 border border-slate-800 text-slate-300";
                statusEl.innerHTML = '<span class="flex items-center gap-2"><i data-lucide="loader" class="w-4 h-4 animate-spin text-orange-500"></i> Sincronizando e baixando os episódios no PHP... Aguarde.</span>';
            }
            if (window.lucide) lucide.createIcons();

            btn.disabled = true;
            if (input) input.disabled = true;

            try {
                const adminUser = (window.currentUser && window.currentUser.username) || (typeof currentUser !== 'undefined' && currentUser && currentUser.username) || '';
                const res = await fetch(API + '?route=podcasts_sync' + (adminUser ? '&admin_username=' + encodeURIComponent(adminUser) : ''), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Username': adminUser
                    },
                    body: JSON.stringify({ 
                        feedUrl, 
                        maxEpisodes: maxEpisodesVal,
                        username: adminUser,
                        admin_username: adminUser
                    })
                });

                let data = null;
                try {
                    data = await res.json();
                } catch (jsonErr) {
                    data = { error: 'Resposta inválida do servidor.' };
                }
                btn.disabled = false;
                if (input) input.disabled = false;

                if (res.ok && data && (data.success || data.podcastName) && !data.error) {
                    const podName = data.podcastName || "Podcast";
                    const epCountMsg = (data.episodeCount !== undefined && data.episodeCount !== null) ? ' (' + data.episodeCount + ' episódios sincronizados)' : '';
                    if (statusEl) {
                        statusEl.className = "mt-4 p-4 rounded-xl text-xs flex items-center gap-2.5 bg-emerald-950/20 border border-emerald-900/30 text-emerald-400";
                        statusEl.innerHTML = '<i data-lucide="check" class="w-4 h-4 shrink-0"></i> Sincronizado com sucesso! Podcast "' + podName + '" atualizado' + epCountMsg + '.';
                    }
                    if (input && !feedUrlOverride) input.value = '';
                    
                    if (window.loadCatalogData) await window.loadCatalogData();
                    await loadPodcastsPhp();

                    if (podName && window.showPodcastDetailsPhp) {
                        window.showPodcastDetailsPhp(podName);
                    }
                } else {
                    const errorMsg = (data && data.error) ? data.error : 'Erro na sincronização.';
                    if (statusEl) {
                        statusEl.className = "mt-4 p-4 rounded-xl text-xs flex items-center gap-2.5 bg-red-950/20 border border-red-900/30 text-red-100";
                        statusEl.innerHTML = '<i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i> Falha: ' + errorMsg;
                    }
                }
            } catch (err) {
                btn.disabled = false;
                if (input) input.disabled = false;
                if (statusEl) {
                    statusEl.className = "mt-4 p-4 rounded-xl text-xs flex items-center gap-2.5 bg-red-950/20 border border-red-900/30 text-red-100";
                    statusEl.innerHTML = '<i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i> Erro de rede ao sincronizar: ' + (err.message || 'Falha na conexão.');
                }
            }
            if (window.lucide) {
                lucide.createIcons();
            }
        };

        let allRadios = [];

        async function loadRadiosPhp() {
            renderRadioSuggestionsMobile();
            const loadingEl = document.getElementById('radios-loading');
            const emptyEl = document.getElementById('radios-empty');
            const gridEl = document.getElementById('radios-grid');

            if (loadingEl) loadingEl.classList.remove('hidden');
            if (emptyEl) emptyEl.classList.add('hidden');
            if (gridEl) gridEl.innerHTML = '';

            try {
                const res = await fetch(API + '?route=radios');
                allRadios = await res.json();
                if (loadingEl) loadingEl.classList.add('hidden');

                if (!allRadios || allRadios.length === 0) {
                    if (emptyEl) emptyEl.classList.remove('hidden');
                    return;
                }

                const currentTrack = (activeQueueIdx >= 0 && activeQueueIdx < activeQueue.length) ? activeQueue[activeQueueIdx] : null;

                allRadios.forEach(radio => {
                    const card = document.createElement('div');
                    const cleanLink = radio.url.toLowerCase();
                    let formatLabel = "STREAM";
                    if (cleanLink.includes('.m3u')) formatLabel = "M3U";
                    else if (cleanLink.includes('.pls')) formatLabel = "PLS";
                    else if (cleanLink.includes('.asx')) formatLabel = "ASX";

                    const isCurrentRadio = currentTrack && currentTrack.id === radio.id && (currentTrack.artist === 'Rádio On-line' || currentTrack.album === 'Sintonizada') && !audio.paused;

                    card.id = "radio-card-" + radio.id;
                    card.className = "group relative bg-slate-950/45 hover:bg-slate-900/50 border rounded-2xl p-4 transition-all duration-300 transform hover:-translate-y-0.5 cursor-pointer flex flex-col justify-between h-36 " +
                        (isCurrentRadio ? "border-emerald-500 shadow-lg shadow-emerald-500/5" : "border-slate-900/90 hover:border-slate-800");

                    card.onclick = () => playRadioPhp(radio.id, radio.name, radio.resolved_url || radio.resolvedUrl || radio.url);

                    const deleteBtnHtml = (currentUser && currentUser.role === 'admin') ? `<button onclick="handleDeleteRadioPhp('${radio.id}', event)" class="p-1.5 text-slate-600 hover:text-red-400 hover:bg-red-500/10 rounded-lg transition" title="Remover Rádio"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>` : '';

                    card.innerHTML = `
                        <div class="flex justify-between items-start w-full">
                            <span class="text-[8px] font-black uppercase px-2 py-0.5 rounded-full select-none ${isCurrentRadio ? 'bg-emerald-500/20 text-emerald-400 animate-pulse' : 'bg-slate-900 text-slate-500'}">
                                ${isCurrentRadio ? 'SINTONIZADA' : formatLabel}
                            </span>
                            ${deleteBtnHtml}
                        </div>
                        <div class="my-2 min-w-0 pr-6">
                            <h4 class="text-xs font-extrabold text-white truncate leading-tight group-hover:text-emerald-400 transition-colors">${radio.name}</h4>
                            <p class="text-[9px] text-slate-600 truncate mt-1 select-all font-mono" title="${radio.url}">${radio.url}</p>
                        </div>
                        <div class="flex items-center justify-between mt-1 pt-1.5 border-t border-slate-900/50">
                            <div class="flex items-center gap-1.5">
                                <div class="w-1.5 h-1.5 rounded-full ${isCurrentRadio ? 'bg-emerald-400 animate-ping' : 'bg-slate-700'}"></div>
                                <span class="text-[9px] font-mono text-slate-500 font-bold uppercase select-none">
                                    ${isCurrentRadio ? 'CONECTADA' : 'PRONTA'}
                                </span>
                            </div>
                            <div class="w-7.5 h-7.5 rounded-full flex items-center justify-center transition-all ${isCurrentRadio ? 'bg-emerald-500 text-white' : 'bg-slate-900 text-slate-400 group-hover:bg-emerald-500 group-hover:text-white'}">
                                ${isCurrentRadio 
                                    ? '<div class="flex gap-0.5 items-end justify-center h-2.5"><span class="w-0.5 bg-white rounded-full animate-bounce" style="animation-delay: 0ms"></span><span class="w-0.5 bg-white rounded-full animate-bounce" style="animation-delay: 150ms; height: 6px"></span><span class="w-0.5 bg-white rounded-full animate-bounce" style="animation-delay: 300ms"></span></div>'
                                    : '<i class="w-3" style="font-size: 8px; display: flex; align-items: center; justify-content: center;"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-play"><polygon points="6 3 20 12 6 21 6 3"/></svg></i>'
                                }
                            </div>
                        </div>
                    `;

                    gridEl.appendChild(card);
                });
                lucide.createIcons();
            } catch (err) {
                console.error(err);
                if (loadingEl) loadingEl.classList.add('hidden');
                if (gridEl) gridEl.innerHTML = '<div class="col-span-1 text-center text-xs text-red-500 py-12">Falha ao ler rádios sintonizadas.</div>';
            }
        }

        window.loadRadiosPhp = loadRadiosPhp;

        window.handleAddRadioPhp = async function(e) {
            if (e) e.preventDefault();
            if (currentUser.role !== 'admin') {
                showToast("Apenas administradores podem gerenciar canais de rádio.");
                return;
            }

            const nameInput = document.getElementById('radio-name-input');
            const urlInput = document.getElementById('radio-url-input');
            const btn = document.getElementById('btn-add-radio');
            const statusEl = document.getElementById('radio-status-msg');

            const name = nameInput.value.trim();
            const url = urlInput.value.trim();

            if (!name || !url) return;

            if (statusEl) {
                statusEl.classList.remove('hidden');
                statusEl.className = "mt-4 p-4 rounded-xl text-xs flex items-center gap-2.5 bg-slate-900 border border-slate-800 text-slate-300";
                statusEl.innerHTML = '<span class="flex items-center gap-2"><i data-lucide="loader" class="w-4 h-4 animate-spin text-emerald-500"></i> Resolvendo playlist e salvando rádio no PHP...</span>';
                lucide.createIcons();
            }

            btn.disabled = true;

            try {
                const res = await fetch(API + '?route=radios', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Username': currentUser.username
                    },
                    body: JSON.stringify({ name, url })
                });

                const data = await res.json();
                btn.disabled = false;

                if (res.ok && data.success) {
                    nameInput.value = '';
                    urlInput.value = '';
                    if (statusEl) {
                        statusEl.className = "mt-4 p-4 rounded-xl text-xs flex items-center gap-2.5 bg-emerald-950/20 border border-emerald-900/30 text-emerald-400";
                        statusEl.innerHTML = '<i data-lucide="check" class="w-4 h-4 shrink-0"></i> Rádio "' + data.radio.name + '" adicionada com sucesso!';
                    }
                    loadRadiosPhp();
                } else {
                    if (statusEl) {
                        statusEl.className = "mt-4 p-4 rounded-xl text-xs flex items-center gap-2.5 bg-red-950/20 border border-red-900/30 text-red-100";
                        statusEl.innerHTML = '<i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i> Erro: ' + (data.error || 'Erro ao sincronizar rádio.');
                    }
                }
            } catch (err) {
                btn.disabled = false;
                if (statusEl) {
                    statusEl.className = "mt-4 p-4 rounded-xl text-xs flex items-center gap-2.5 bg-red-950/20 border border-red-900/30 text-red-100";
                    statusEl.innerHTML = '<i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i> Erro de rede ao sincronizar.';
                }
            }
            lucide.createIcons();
        };

        window.handleDeleteRadioPhp = async function(id, e) {
            if (e) e.stopPropagation();
            if (currentUser.role !== 'admin') return;

            if (!confirm("Deseja realmente remover esta sintonização de rádio?")) return;

            try {
                const res = await fetch(API + '?route=radios_delete&id=' + encodeURIComponent(id), {
                    method: 'DELETE',
                    headers: {
                        'X-Username': currentUser.username
                    }
                });

                if (res.ok) {
                    loadRadiosPhp();
                } else {
                    const data = await res.json();
                    showToast(data.error || 'Falha ao remover rádio.');
                }
            } catch (err) {
                console.error(err);
                showToast('Erro de comunicação.');
            }
        };

        window.playRadioPhp = function(id, name, url) {
            const radioTrack = {
                id: id,
                title: name,
                artist: 'Rádio On-line',
                album: 'Sintonizada',
                duration: 0,
                cover_url: 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?w=150',
                file_name: url,
                file_size: 0
            };
            
            // Set queue & indices
            activeQueue = [radioTrack];
            activeQueueIdx = 0;
            
            loadAndPlayTrack();
            
            // Quick UI update to highlight the clicked card
            loadRadiosPhp();
        };

        window.openArtistSheet = function(encodedArtistName) {
            const artistName = decodeURIComponent(encodedArtistName);
            const sheet = document.getElementById('artist-sheet');
            if (!sheet) return;

            document.getElementById('sheet-artist-title').textContent = artistName;

            // Bind quick actions
            const playBtn = document.getElementById('artist-btn-play');
            if (playBtn) {
                playBtn.onclick = () => {
                    const tracks = allTracks.filter(t => isSameMobileArtist(t.artist, artistName));
                    if (tracks.length === 0) return;
                    closeArtistSheet();
                    playFullQueueList(tracks);
                };
            }

            const randomAlbumBtn = document.getElementById('artist-btn-random-album');
            if (randomAlbumBtn) {
                randomAlbumBtn.onclick = () => {
                    const artistAlbums = [];
                    Object.values(albumsMap).forEach(album => {
                        if (isSameMobileArtist(album.artist, artistName)) {
                            artistAlbums.push(album);
                        }
                    });
                    if (artistAlbums.length === 0) return;
                    const randomAlb = artistAlbums[Math.floor(Math.random() * artistAlbums.length)];
                    closeArtistSheet();
                    if (randomAlb.tracks && randomAlb.tracks.length > 0) {
                        playFullQueueList(randomAlb.tracks);
                    } else {
                        setTimeout(() => {
                            openAlbumSheet(encodeURIComponent(randomAlb.title));
                        }, 300);
                    }
                };
            }

            const randomBtn = document.getElementById('artist-btn-random');
            if (randomBtn) {
                randomBtn.onclick = () => {
                    const tracks = allTracks.filter(t => isSameMobileArtist(t.artist, artistName));
                    if (tracks.length === 0) return;
                    closeArtistSheet();
                    playFullQueueListShuffled(tracks);
                };
            }

            // Top tracks from Last.fm logic
            const topSection = document.getElementById('sheet-artist-top-tracks-section');
            const topList = document.getElementById('sheet-artist-top-tracks-list');
            if (topSection && topList) {
                topSection.classList.remove('hidden');
                topList.innerHTML = `<div class="p-3 text-center text-xs text-slate-500 animate-pulse flex items-center justify-center gap-2"><i data-lucide="loader" class="w-3.5 h-3.5 animate-spin text-sky-400"></i> Buscando mais tocadas no Last.fm...</div>`;
                if (window.lucide) lucide.createIcons();
                
                fetch(API_BASE + 'api.php?route=artist_bio&artist=' + encodeURIComponent(artistName))
                    .then(res => res.json())
                    .then(data => {
                        const topTracks = data.top_tracks || [];
                        const artistSongs = allTracks.filter(t => t.artist && t.artist.trim().toLowerCase() === artistName.trim().toLowerCase());
                        
                        function cleanStr(s) {
                            if (!s) return '';
                            return s.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/\((remastered|remaster|live|deluxe|version|edit|mono|stereo|bonus|feat\.|acoustic|radio edit)[^)]*\)/gi, '').replace(/\[(remastered|remaster|live|deluxe|version|edit|mono|stereo|bonus|feat\.|acoustic|radio edit)[^\]]*\]/gi, '').replace(/[-–—]\s*(remastered|remaster|live|deluxe|version|edit|mono|stereo|bonus|feat\.|acoustic|radio edit).*/gi, '').replace(/[^\w\s]/g, '').replace(/\s+/g, ' ').trim();
                        }
                        
                        const matched = [];
                        const seenIds = new Set();
                        const seenTitles = new Set();
                        
                        for (const item of topTracks) {
                            if (matched.length >= 10) break;
                            const lfmName = typeof item === 'string' ? item : (item.name || '');
                            const normLfm = cleanStr(lfmName);
                            if (!normLfm) continue;
                            
                            let found = null;
                            for (const s of artistSongs) {
                                if (seenIds.has(String(s.id))) continue;
                                if (cleanStr(s.title) === normLfm) { found = s; break; }
                            }
                            if (!found) {
                                for (const s of artistSongs) {
                                    if (seenIds.has(String(s.id))) continue;
                                    const normS = cleanStr(s.title);
                                    if (normS && (normS.startsWith(normLfm) || normLfm.startsWith(normS))) { found = s; break; }
                                }
                            }
                            if (!found && normLfm.length >= 4) {
                                for (const s of artistSongs) {
                                    if (seenIds.has(String(s.id))) continue;
                                    const normS = cleanStr(s.title);
                                    if (normS && normS.length >= 4 && (normS.includes(normLfm) || normLfm.includes(normS))) { found = s; break; }
                                }
                            }
                            
                            if (found) {
                                const normT = cleanStr(found.title);
                                if (!seenTitles.has(normT)) {
                                    seenIds.add(String(found.id));
                                    seenTitles.add(normT);
                                    matched.push(found);
                                }
                            }
                        }
                        
                        window.currentMobileArtistTopTracks = matched;
                        if (matched.length === 0) {
                            topSection.classList.add('hidden');
                        } else {
                            topSection.classList.remove('hidden');
                            let tHtml = '';
                            matched.forEach((trk, idx) => {
                                const durText = trk.duration ? Math.floor(trk.duration / 60) + ':' + String(Math.floor(trk.duration % 60)).padStart(2, '0') : '--:--';
                                const cover = trk.coverUrl || trk.cover_url || 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=100';
                                const rankColor = idx === 0 ? 'bg-amber-500/20 text-amber-300 border-amber-500/30' : (idx === 1 ? 'bg-slate-300/20 text-slate-200 border-slate-300/30' : (idx === 2 ? 'bg-amber-700/20 text-amber-500 border-amber-700/30' : 'text-slate-500 font-mono'));
                                
                                tHtml += `
                                    <div onclick="window.playMobileTopTrackIndex(${idx})" class="p-2 bg-slate-950/40 border border-slate-900/60 rounded-xl flex items-center justify-between gap-2.5 active:bg-sky-500/10 cursor-pointer">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-5 h-5 rounded flex items-center justify-center text-[10px] font-black shrink-0 border border-transparent ${rankColor}">${idx + 1}</span>
                                            <img src="${cover}" class="w-8 h-8 rounded-lg object-cover shrink-0 border border-slate-800" referrerpolicy="no-referrer">
                                            <div class="min-w-0 truncate">
                                                <div class="text-[11px] font-bold text-white truncate leading-tight">${trk.title}</div>
                                                <div class="text-[9px] text-slate-500 truncate mt-0.5">${trk.album || 'Single'}</div>
                                            </div>
                                        </div>
                                        <span class="text-[9px] font-mono text-slate-500 shrink-0">${durText}</span>
                                    </div>
                                `;
                            });
                            topList.innerHTML = tHtml;
                            if (window.lucide) lucide.createIcons();
                        }
                    })
                    .catch(() => {
                        topSection.classList.add('hidden');
                    });
            }

            window.playMobileTopTrackIndex = function(idx) {
                if (!window.currentMobileArtistTopTracks || !window.currentMobileArtistTopTracks[idx]) return;
                closeArtistSheet();
                playFullQueueList(window.currentMobileArtistTopTracks, idx);
            };

            window.playMobileTop10 = function(isShuffle) {
                if (!window.currentMobileArtistTopTracks || window.currentMobileArtistTopTracks.length === 0) return;
                closeArtistSheet();
                if (isShuffle) {
                    playFullQueueListShuffled(window.currentMobileArtistTopTracks);
                } else {
                    playFullQueueList(window.currentMobileArtistTopTracks, 0);
                }
            };

            // Render all albums of this artist separated by album_type
            const albumsContainer = document.getElementById('sheet-artist-albums-container');
            
            function normalizeMobileAlbumType(rawType, albumTitle = '') {
                const val = String(rawType || '').trim().toLowerCase();
                if (['album', 'álbum', 'estudio', 'estúdio', 'studio'].includes(val)) return 'album';
                if (['ep'].includes(val)) return 'ep';
                if (['single', 'singles'].includes(val)) return 'single';
                if (['live', 'ao vivo', 'aovivo'].includes(val)) return 'live';
                if (['compilation', 'compilação', 'compilacao', 'coletânea', 'coletanea'].includes(val)) return 'compilation';
                if (String(albumTitle || '').trim().toLowerCase() === 'single') return 'single';
                return 'album';
            }

            const mobileTypeMeta = {
                album: { singular: 'Álbum', plural: 'Álbuns', badge: 'bg-sky-500/15 text-sky-400 border-sky-500/30' },
                ep: { singular: 'EP', plural: 'EPs', badge: 'bg-violet-500/15 text-violet-400 border-violet-500/30' },
                single: { singular: 'Single', plural: 'Singles', badge: 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' },
                live: { singular: 'Ao Vivo', plural: 'Álbuns ao Vivo', badge: 'bg-amber-500/15 text-amber-400 border-amber-500/30' },
                compilation: { singular: 'Compilação', plural: 'Compilações', badge: 'bg-rose-500/15 text-rose-400 border-rose-500/30' }
            };

            // Group artist tracks directly by album (ignorando maiúsculas/minúsculas)
            const artistTracks = allTracks.filter(t => isSameMobileArtist(t.artist, artistName));
            const artistAlbumsMap = {};
            artistTracks.forEach(trk => {
                const albTitle = trk.album || 'Single';
                if (!artistAlbumsMap[albTitle]) {
                    artistAlbumsMap[albTitle] = {
                        title: albTitle,
                        coverUrl: trk.cover_url || trk.coverUrl || (albumsMap[albTitle] && albumsMap[albTitle].coverUrl) || 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=300',
                        tracks: [],
                        year: null,
                        type: 'album'
                    };
                }
                artistAlbumsMap[albTitle].tracks.push(trk);
                if (!artistAlbumsMap[albTitle].year && trk.album_year) {
                    artistAlbumsMap[albTitle].year = parseInt(trk.album_year);
                }
            });

            const artistAlbums = Object.values(artistAlbumsMap).map(alb => {
                let rawType = '';
                for (const t of alb.tracks) {
                    if (t.album_type && String(t.album_type).trim() !== '' && String(t.album_type).trim().toLowerCase() !== 'album') {
                        rawType = t.album_type;
                        break;
                    }
                }
                if (!rawType && alb.tracks[0] && alb.tracks[0].album_type) {
                    rawType = alb.tracks[0].album_type;
                }
                alb.type = normalizeMobileAlbumType(rawType, alb.title);
                return alb;
            });

            artistAlbums.sort((a, b) => {
                if (a.year && b.year) return a.year - b.year;
                if (a.year) return -1;
                if (b.year) return 1;
                return a.title.localeCompare(b.title, 'pt-BR');
            });

            if (artistAlbums.length === 0) {
                albumsContainer.innerHTML = '<div class="text-center text-xs text-slate-650 py-6">Nenhum álbum encontrado para este artista.</div>';
            } else {
                const typeOrder = ['album', 'ep', 'single', 'live', 'compilation'];
                let html = '';
                typeOrder.forEach(tKey => {
                    const group = artistAlbums.filter(a => a.type === tKey);
                    if (group.length === 0) return;
                    const meta = mobileTypeMeta[tKey] || mobileTypeMeta.album;
                    html += `
                        <div class="space-y-2">
                            <div class="flex items-center justify-between border-b border-slate-900/80 pb-1">
                                <span class="text-[10px] font-black uppercase tracking-wider text-white">${meta.plural}</span>
                                <span class="text-[9px] font-mono text-slate-400 bg-slate-900 px-1.5 py-0.5 rounded-full border border-slate-800">${group.length}</span>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                    `;
                    group.forEach(album => {
                        html += `
                            <div onclick="closeArtistSheet(); setTimeout(() => openAlbumSheet('${encodeURIComponent(album.title)}'), 300)" class="bg-slate-950/50 border border-slate-900/60 p-2.5 rounded-2xl flex flex-col gap-2.5 cursor-pointer active:scale-95 transition">
                                <div class="relative">
                                    <img src="${album.coverUrl}" class="w-full aspect-square object-cover rounded-xl border border-slate-800/40" referrerpolicy="no-referrer">
                                    <span class="absolute top-1.5 right-1.5 px-1.5 py-0.5 rounded border text-[8px] font-black uppercase backdrop-blur-md ${meta.badge}">${meta.singular}</span>
                                </div>
                                <div class="truncate select-none px-1">
                                    <h6 class="text-[10px] font-black text-white truncate leading-tight">${album.title}</h6>
                                    <p class="text-[8px] text-slate-500 mt-0.5 truncate">${album.year ? album.year + ' • ' : ''}${album.tracks.length} ${album.tracks.length === 1 ? 'música' : 'músicas'}</p>
                                </div>
                            </div>
                        `;
                    });
                    html += `
                            </div>
                        </div>
                    `;
                });
                albumsContainer.innerHTML = html;
            }

            sheet.classList.remove('hidden');
            setTimeout(() => {
                const sheetInner = sheet.querySelector('.bottom-sheet');
                if (sheetInner) {
                    sheetInner.classList.remove('bottom-sheet-hidden');
                }
            }, 50);
        };

        window.closeArtistSheet = function() {
            const sheet = document.getElementById('artist-sheet');
            if (!sheet) return;
            const sheetInner = sheet.querySelector('.bottom-sheet');
            if (sheetInner) {
                sheetInner.classList.add('bottom-sheet-hidden');
            }
            setTimeout(() => {
                sheet.classList.add('hidden');
            }, 300);
        };

        window.mobileTop10SheetArtist = '';
        window.mobileTop10SheetTracks = [];
        window.mobileTop10Cache = window.mobileTop10Cache || {};

        function cleanMobileTopTitle(s) {
            if (!s) return '';
            return String(s).toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                .replace(/\((remastered|remaster|live|deluxe|version|edit|mono|stereo|bonus|feat\.|acoustic|radio edit)[^)]*\)/gi, '')
                .replace(/\[(remastered|remaster|live|deluxe|version|edit|mono|stereo|bonus|feat\.|acoustic|radio edit)[^\]]*\]/gi, '')
                .replace(/[-–—]\s*(remastered|remaster|live|deluxe|version|edit|mono|stereo|bonus|feat\.|acoustic|radio edit).*/gi, '')
                .replace(/[^\w\s]/g, '').replace(/\s+/g, ' ').trim();
        }

        function renderMobileTop10SheetList(artistName, topTracksRaw) {
            const listEl = document.getElementById('mobile-top10-list');
            const subEl = document.getElementById('mobile-top10-subtitle');
            const badgeEl = document.getElementById('mobile-top10-badge');
            const playBtn = document.getElementById('mobile-top10-play-btn');
            const shuffleBtn = document.getElementById('mobile-top10-shuffle-btn');
            if (!listEl) return;

            const artistSongs = allTracks.filter(t => isSameMobileArtist(t.artist, artistName));
            const matched = [];
            const seenIds = new Set();
            const seenTitles = new Set();
            let source = 'lastfm';

            if (Array.isArray(topTracksRaw)) {
                for (const item of topTracksRaw) {
                    if (matched.length >= 10) break;
                    const lfmName = typeof item === 'string' ? item : (item.name || '');
                    const normLfm = cleanMobileTopTitle(lfmName);
                    if (!normLfm) continue;

                    let found = null;
                    for (const s of artistSongs) {
                        if (seenIds.has(String(s.id))) continue;
                        if (cleanMobileTopTitle(s.title) === normLfm) { found = s; break; }
                    }
                    if (!found) {
                        for (const s of artistSongs) {
                            if (seenIds.has(String(s.id))) continue;
                            const normS = cleanMobileTopTitle(s.title);
                            if (normS && (normS.startsWith(normLfm) || normLfm.startsWith(normS))) { found = s; break; }
                        }
                    }
                    if (!found && normLfm.length >= 4) {
                        for (const s of artistSongs) {
                            if (seenIds.has(String(s.id))) continue;
                            const normS = cleanMobileTopTitle(s.title);
                            if (normS && normS.length >= 4 && (normS.includes(normLfm) || normLfm.includes(normS))) { found = s; break; }
                        }
                    }
                    if (found) {
                        const normT = cleanMobileTopTitle(found.title);
                        if (!seenTitles.has(normT)) {
                            seenIds.add(String(found.id));
                            seenTitles.add(normT);
                            matched.push(found);
                        }
                    }
                }
            }

            if (matched.length === 0) {
                source = 'library';
                for (const s of artistSongs) {
                    if (matched.length >= 10) break;
                    const normT = cleanMobileTopTitle(s.title) || String(s.id);
                    if (seenTitles.has(normT)) continue;
                    seenTitles.add(normT);
                    matched.push(s);
                }
            }

            window.mobileTop10SheetTracks = matched;
            if (playBtn) playBtn.disabled = matched.length === 0;
            if (shuffleBtn) shuffleBtn.disabled = matched.length === 0;
            if (badgeEl) badgeEl.textContent = source === 'lastfm' ? 'Last.fm' : 'Biblioteca';
            if (subEl) {
                subEl.textContent = matched.length > 0
                    ? `${matched.length} ${matched.length === 1 ? 'música' : 'músicas'} disponíveis na biblioteca`
                    : 'Nenhuma música encontrada na biblioteca';
            }

            if (matched.length === 0) {
                listEl.innerHTML = `<div class="py-8 text-center text-xs text-slate-500">Nenhuma música encontrada para este artista.</div>`;
                return;
            }

            let tHtml = '';
            matched.forEach((trk, idx) => {
                const durText = trk.duration ? Math.floor(trk.duration / 60) + ':' + String(Math.floor(trk.duration % 60)).padStart(2, '0') : '--:--';
                const cover = trk.coverUrl || trk.cover_url || 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=100';
                const rankColor = idx === 0 ? 'bg-amber-500/20 text-amber-300 border-amber-500/30' : (idx === 1 ? 'bg-slate-300/20 text-slate-200 border-slate-300/30' : (idx === 2 ? 'bg-amber-700/20 text-amber-500 border-amber-700/30' : 'text-slate-500 font-mono'));
                tHtml += `
                    <div onclick="window.playMobileSheetTopTrackIndex(${idx})" class="p-2.5 bg-slate-950/50 border border-slate-900/80 rounded-xl flex items-center justify-between gap-2.5 active:bg-sky-500/15 cursor-pointer">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-5 h-5 rounded flex items-center justify-center text-[10px] font-black shrink-0 border border-transparent ${rankColor}">${idx + 1}</span>
                            <img src="${cover}" class="w-9 h-9 rounded-lg object-cover shrink-0 border border-slate-800" referrerpolicy="no-referrer">
                            <div class="min-w-0 truncate">
                                <div class="text-xs font-bold text-white truncate leading-tight">${trk.title}</div>
                                <div class="text-[9px] text-slate-500 truncate mt-0.5">${trk.album || 'Single'}</div>
                            </div>
                        </div>
                        <span class="text-[10px] font-mono text-slate-500 shrink-0">${durText}</span>
                    </div>
                `;
            });
            listEl.innerHTML = tHtml;
            if (window.lucide) lucide.createIcons();
        }

        window.openMobileArtistTop10Sheet = function(encodedArtistName) {
            const artistName = decodeURIComponent(encodedArtistName);
            const sheet = document.getElementById('mobile-artist-top10-sheet');
            const titleEl = document.getElementById('mobile-top10-title');
            const subEl = document.getElementById('mobile-top10-subtitle');
            const listEl = document.getElementById('mobile-top10-list');
            const playBtn = document.getElementById('mobile-top10-play-btn');
            const shuffleBtn = document.getElementById('mobile-top10-shuffle-btn');
            if (!sheet || !listEl) return;

            window.mobileTop10SheetArtist = artistName;
            window.mobileTop10SheetTracks = [];
            if (titleEl) titleEl.textContent = 'Top 10 — ' + artistName;
            if (subEl) subEl.textContent = 'Buscando mais tocadas no Last.fm...';
            if (playBtn) playBtn.disabled = true;
            if (shuffleBtn) shuffleBtn.disabled = true;

            sheet.classList.remove('hidden');

            const cacheKey = artistName.trim().toLowerCase();
            if (window.mobileTop10Cache[cacheKey]) {
                renderMobileTop10SheetList(artistName, window.mobileTop10Cache[cacheKey]);
                return;
            }

            listEl.innerHTML = `<div class="p-6 text-center text-xs text-slate-400 animate-pulse flex items-center justify-center gap-2"><i data-lucide="loader" class="w-4 h-4 animate-spin text-rose-400"></i> Carregando Top 10...</div>`;
            if (window.lucide) lucide.createIcons();

            fetch(API_BASE + 'api.php?route=artist_bio&artist=' + encodeURIComponent(artistName))
                .then(res => res.json())
                .then(data => {
                    const topTracks = (data && Array.isArray(data.top_tracks)) ? data.top_tracks : [];
                    window.mobileTop10Cache[cacheKey] = topTracks;
                    if (window.mobileTop10SheetArtist !== artistName) return;
                    renderMobileTop10SheetList(artistName, topTracks);
                })
                .catch(() => {
                    if (window.mobileTop10SheetArtist !== artistName) return;
                    renderMobileTop10SheetList(artistName, []);
                });
        };

        window.closeMobileArtistTop10Sheet = function() {
            const sheet = document.getElementById('mobile-artist-top10-sheet');
            if (sheet) sheet.classList.add('hidden');
        };

        window.openArtistFromMobileTop10 = function() {
            const art = window.mobileTop10SheetArtist;
            window.closeMobileArtistTop10Sheet();
            if (art) openArtistSheet(encodeURIComponent(art));
        };

        window.playMobileSheetTopTrackIndex = function(idx) {
            if (!window.mobileTop10SheetTracks || !window.mobileTop10SheetTracks[idx]) return;
            window.closeMobileArtistTop10Sheet();
            playFullQueueList(window.mobileTop10SheetTracks, idx);
        };

        window.playMobileSheetTop10 = function(isShuffle) {
            if (!window.mobileTop10SheetTracks || window.mobileTop10SheetTracks.length === 0) return;
            window.closeMobileArtistTop10Sheet();
            if (isShuffle) {
                playFullQueueListShuffled(window.mobileTop10SheetTracks);
            } else {
                playFullQueueList(window.mobileTop10SheetTracks, 0);
            }
        };

        // Cache Management Functions
        function getCacheMeta() {
            try {
                return JSON.parse(localStorage.getItem('mobile_cached_tracks_meta') || '[]');
            } catch (e) {
                return [];
            }
        }

        function saveCacheMeta(metaList) {
            localStorage.setItem('mobile_cached_tracks_meta', JSON.stringify(metaList));
            window.updateCacheSettingsUI();
        }

        function updateTrackLastUsedTime(trackId) {
            let meta = getCacheMeta();
            const idx = meta.findIndex(m => String(m.trackId) === String(trackId));
            if (idx !== -1) {
                meta[idx].lastUsedAt = Date.now();
                localStorage.setItem('mobile_cached_tracks_meta', JSON.stringify(meta));
            }
        }

        async function fetchAndSaveToCache(trackId, rawUrl, fullTrackObj = null) {
            try {
                const cache = await caches.open('audio-tracks-cache');
                let meta = getCacheMeta();
                if (meta.some(m => String(m.trackId) === String(trackId))) {
                    return;
                }

                const response = await fetch(rawUrl);
                if (!response.ok) return;

                const blob = await response.blob();
                await cache.put(rawUrl, new Response(blob));

                const newItem = {
                    trackId: trackId,
                    url: rawUrl,
                    sizeInBytes: blob.size,
                    addedAt: Date.now(),
                    lastUsedAt: Date.now(),
                    trackData: fullTrackObj
                };
                meta.push(newItem);
                saveCacheMeta(meta);

                await pruneCacheIfNeeded();
            } catch (err) {
                console.error('[Cache] Falha ao salvar no cache em background:', err);
            }
        }

        async function deleteCachedTrack(trackItem) {
            try {
                const cache = await caches.open('audio-tracks-cache');
                await cache.delete(trackItem.url);
            } catch (e) {
                console.error('[Cache] Falha ao deletar do Cache Storage:', e);
            }
        }

        async function pruneCacheIfNeeded() {
            const maxMB = parseInt(localStorage.getItem('mobile_max_cache_size') || '250', 10);
            const maxBytes = maxMB * 1024 * 1024;

            let meta = getCacheMeta();
            let totalBytes = meta.reduce((acc, item) => acc + item.sizeInBytes, 0);

            if (totalBytes <= maxBytes) {
                return;
            }

            meta.sort((a, b) => a.lastUsedAt - b.lastUsedAt);

            while (totalBytes > maxBytes && meta.length > 0) {
                const oldest = meta.shift();
                await deleteCachedTrack(oldest);
                totalBytes -= oldest.sizeInBytes;
            }

            saveCacheMeta(meta);
        }

        async function triggerMobileQueuePrefetch() {
            try {
                const prefetchCount = parseInt(localStorage.getItem('mobile_queue_prefetch_count') || '0', 10);
                if (prefetchCount <= 0 || activeQueue.length === 0) return;
                
                const startIndex = activeQueueIdx + 1;
                const tracksToPrefetch = [];
                
                for (let i = 0; i < prefetchCount; i++) {
                    const nextIndex = (startIndex + i) % activeQueue.length;
                    if (nextIndex === activeQueueIdx) break;
                    const track = activeQueue[nextIndex];
                    if (track && track.id && track.artist !== 'Rádio On-line') {
                        tracksToPrefetch.push(track);
                    }
                }
                
                for (let i = 0; i < tracksToPrefetch.length; i++) {
                    const track = tracksToPrefetch[i];
                    const rawUrl = window.getAbsoluteUrl(API + '?route=stream&id=' + track.id);
                    if (window.fetchAndSaveToCache) {
                        await window.fetchAndSaveToCache(String(track.id), rawUrl);
                    }
                }
            } catch (prefErr) {
                console.warn('[Auto Fila Prefetch] Erro ao pré-reproduzir:', prefErr);
            }
        }

        window.toggleMobileCacheState = function(enabled) {
            localStorage.setItem('mobile_cache_enabled', enabled ? 'true' : 'false');
            window.updateCacheSettingsUI();
        };

        window.changeMobileCacheLimit = function(limit) {
            localStorage.setItem('mobile_max_cache_size', limit);
            window.updateCacheSettingsUI();
            pruneCacheIfNeeded().catch(err => console.error(err));
        };

        window.changeMobileQueuePrefetch = function(count) {
            localStorage.setItem('mobile_queue_prefetch_count', count);
            window.updateCacheSettingsUI();
        };

        window.clearMobileCacheStorage = async function() {
            try {
                const cache = await caches.open('audio-tracks-cache');
                const keys = await cache.keys();
                for (const req of keys) {
                    await cache.delete(req);
                }
                localStorage.setItem('mobile_cached_tracks_meta', '[]');
                showToast('Cache limpo com sucesso!', 'success');
                window.updateCacheSettingsUI();
            } catch (e) {
                console.error(e);
                showToast('Erro ao limpar cache.');
            }
        };

        window.updateCacheSettingsUI = function() {
            const cacheEnabled = localStorage.getItem('mobile_cache_enabled') !== 'false';
            const maxMB = parseInt(localStorage.getItem('mobile_max_cache_size') || '250', 10);
            const prefetchCount = localStorage.getItem('mobile_queue_prefetch_count') || '0';
            
            const checkbox = document.getElementById('mobile-cache-enabled');
            if (checkbox) checkbox.checked = cacheEnabled;

            const select = document.getElementById('mobile-cache-limit-select');
            if (select) select.value = String(maxMB);

            const pfSelect = document.getElementById('mobile-queue-prefetch-select');
            if (pfSelect) pfSelect.value = String(prefetchCount);

            const meta = getCacheMeta();
            const totalBytes = meta.reduce((acc, item) => acc + item.sizeInBytes, 0);
            const totalMB = totalBytes / 1024 / 1024;

            const usageLbl = document.getElementById('mobile-cache-usage-lbl');
            if (usageLbl) {
                usageLbl.textContent = totalMB.toFixed(1) + " MB / " + maxMB + " MB";
            }

            const progress = document.getElementById('mobile-cache-progress');
            if (progress) {
                const pct = Math.min(100, (totalMB / maxMB) * 100);
                progress.style.width = pct + "%";
                if (pct > 90) {
                    progress.className = 'bg-rose-500 h-1.5 rounded-full';
                } else if (pct > 75) {
                    progress.className = 'bg-amber-500 h-1.5 rounded-full';
                } else {
                    progress.className = 'bg-sky-500 h-1.5 rounded-full';
                }
            }
        };

        window.loadMobileDlnaSetting = async function() {
            try {
                const res = await fetch('api.php?route=dlna_status');
                if (res.ok) {
                    const data = await res.json();
                    const toggle = document.getElementById('mobile-dlna-enabled');
                    if (toggle) toggle.checked = !!data.enabled;
                    
                    const indicator = document.getElementById('m-dlna-status-indicator');
                    if (indicator) {
                        if (data.enabled) {
                            indicator.innerHTML = '<span class="text-emerald-400 font-bold">ATIVO</span>';
                        } else {
                            indicator.innerHTML = '<span class="text-slate-500">OFFLINE</span>';
                        }
                    }
                }
            } catch (err) {
                console.error("Erro ao obter status DLNA no mobile:", err);
            }
        };

        window.toggleMobileDlna = async function(checked) {
            try {
                const res = await fetch('api.php?route=toggle_dlna', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ enabled: checked ? '1' : '0' })
                });
                if (res.ok) {
                    await window.loadMobileDlnaSetting();
                } else {
                    showToast("Erro ao alterar configuração DLNA.");
                }
            } catch (err) {
                console.error("Erro operacional ao atualizar DLNA:", err);
                showToast("Erro operacional ao atualizar DLNA.");
            }
        };

        // ========================================================
        // MOBILE CAST TO ANDROID TV (UPNP AVTRANSPORT)
        // ========================================================
        window.mobileCastState = {
            devices: [],
            activeDeviceId: null,
            serverIp: '',
            serverPort: 3000,
            isCasting: false
        };

        window.openMobileCastModal = function() {
            const sheet = document.getElementById('mobile-cast-sheet');
            if (!sheet) return;

            // Track info
            const tr = (typeof activeQueue !== 'undefined' && activeQueueIdx >= 0 && activeQueueIdx < activeQueue.length) ? activeQueue[activeQueueIdx] : null;
            const coverEl = document.getElementById('m-cast-track-cover');
            const titleEl = document.getElementById('m-cast-track-title');
            const artistEl = document.getElementById('m-cast-track-artist');

            if (tr) {
                if (coverEl) coverEl.src = tr.cover_url || tr.coverUrl || 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=100';
                if (titleEl) titleEl.textContent = tr.title || 'Música Desconhecida';
                if (artistEl) artistEl.textContent = tr.artist || 'Artista';
            } else {
                const miniTitle = document.getElementById('mini-title')?.textContent;
                const miniArtist = document.getElementById('mini-artist')?.textContent;
                const miniCover = document.getElementById('mini-cover-art')?.src;
                if (miniTitle && miniTitle !== 'Selecione uma faixa') {
                    if (titleEl) titleEl.textContent = miniTitle;
                    if (artistEl) artistEl.textContent = miniArtist || '';
                    if (coverEl && miniCover) coverEl.src = miniCover;
                }
            }

            sheet.classList.remove('hidden');
            window.loadMobileCastDevices();
            if (typeof lucide !== 'undefined' && lucide.createIcons) lucide.createIcons();
        };

        window.closeMobileCastSheet = function() {
            const sheet = document.getElementById('mobile-cast-sheet');
            if (sheet) sheet.classList.add('hidden');
        };

        window.loadMobileCastDevices = async function() {
            try {
                const res = await fetch('api.php?route=cast_devices');
                if (res.ok) {
                    const data = await res.json();
                    window.mobileCastState.devices = data.devices || [];
                    window.mobileCastState.activeDeviceId = data.activeDeviceId || (window.mobileCastState.devices[0]?.id ?? '');
                    window.mobileCastState.serverIp = data.serverIp || '';
                    window.mobileCastState.serverPort = data.serverPort || 3000;
                    window.renderMobileCastDevices();
                }
            } catch (err) {
                console.error("Erro ao carregar dispositivos:", err);
            }
        };

        window.renderMobileCastDevices = function() {
            const container = document.getElementById('m-cast-devices-list');
            if (!container) return;

            if (!window.mobileCastState.devices || window.mobileCastState.devices.length === 0) {
                container.innerHTML = '<div class="text-[10px] text-slate-500 py-2 text-center">Nenhum receptor cadastrado.</div>';
                return;
            }

            let html = '';
            window.mobileCastState.devices.forEach((dev) => {
                const isSelected = dev.id === window.mobileCastState.activeDeviceId;
                const badgeLabel = dev.type === 'kodi' ? 'Kodi' : (dev.type === 'bubbleupnp' ? 'Bubble' : 'DLNA');

                html += `
                    <div onclick="mobileSelectDevice('${dev.id}')" class="p-2.5 rounded-xl border transition flex items-center justify-between cursor-pointer select-none ${isSelected ? 'bg-sky-500/10 border-sky-500/50 text-white' : 'bg-slate-950/40 border-slate-900 text-slate-300'}">
                        <div class="flex items-center gap-2.5 truncate">
                            <div class="p-1.5 rounded-lg ${isSelected ? 'bg-sky-500 text-white' : 'bg-slate-900 text-slate-400'}">
                                <i data-lucide="tv" class="w-3.5 h-3.5"></i>
                            </div>
                            <div class="truncate">
                                <div class="text-xs font-bold flex items-center gap-1.5 truncate">
                                    <span class="truncate">${dev.name}</span>
                                    <span class="text-[8px] px-1 py-0.2 rounded font-mono bg-slate-900 border border-slate-800 text-sky-400">${badgeLabel}</span>
                                </div>
                                <div class="text-[9px] text-slate-500 font-mono">${dev.ip}:${dev.port}</div>
                            </div>
                        </div>
                        <div class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0 ${isSelected ? 'border-sky-500 bg-sky-500' : 'border-slate-700'}">
                            ${isSelected ? '<div class="w-1.5 h-1.5 rounded-full bg-white"></div>' : ''}
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;
            if (typeof lucide !== 'undefined' && lucide.createIcons) lucide.createIcons();
        };

        window.mobileSelectDevice = async function(deviceId) {
            window.mobileCastState.activeDeviceId = deviceId;
            window.renderMobileCastDevices();
            try {
                await fetch('api.php?route=cast_devices', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ activeDeviceId: deviceId })
                });
            } catch (e) {}
        };

        window.mobileCastPlayCurrent = async function() {
            let tr = (typeof activeQueue !== 'undefined' && activeQueueIdx >= 0 && activeQueueIdx < activeQueue.length) ? activeQueue[activeQueueIdx] : null;
            if (!tr) {
                const miniTitle = document.getElementById('mini-title')?.textContent;
                const miniArtist = document.getElementById('mini-artist')?.textContent;
                const miniCover = document.getElementById('mini-cover-art')?.src;
                if (miniTitle && miniTitle !== 'Selecione uma faixa') {
                    tr = { id: 'm-current', title: miniTitle, artist: miniArtist || '', coverUrl: miniCover || '', url: audio?.src || '' };
                }
            }

            if (!tr) {
                showToast("Nenhuma faixa ativa para transmitir.");
                return;
            }

            const activeDev = window.mobileCastState.devices.find(d => d.id === window.mobileCastState.activeDeviceId) || window.mobileCastState.devices[0];
            if (!activeDev) {
                showToast("Adicione um IP de Android TV primeiro.");
                return;
            }

            const playBtn = document.getElementById('m-btn-cast-play-now');
            const originalHtml = playBtn ? playBtn.innerHTML : '';
            if (playBtn) {
                playBtn.disabled = true;
                playBtn.innerHTML = '<i data-lucide="loader" class="w-3.5 h-3.5 animate-spin"></i>';
                if (typeof lucide !== 'undefined' && lucide.createIcons) lucide.createIcons();
            }

            const remoteStatus = document.getElementById('m-cast-remote-status');
            if (remoteStatus) remoteStatus.textContent = 'Conectando...';

            try {
                const payload = {
                    deviceId: activeDev.id,
                    ip: activeDev.ip,
                    port: activeDev.port,
                    controlUrl: activeDev.controlUrl || '/AVTransport/control',
                    track: {
                        id: tr.id,
                        title: tr.title,
                        artist: tr.artist,
                        album: tr.album || 'PHPlayer',
                        coverUrl: tr.cover_url || tr.coverUrl || '',
                        url: tr.url || tr.stream_url || audio?.src || ''
                    },
                    serverIp: window.mobileCastState.serverIp
                };

                const res = await fetch('api.php?route=cast_play', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });

                const data = await res.json();
                if (data.success) {
                    window.mobileCastState.isCasting = true;
                    if (audio && !audio.paused) {
                        audio.pause();
                        isPlaying = false;
                        const miniBtn = document.getElementById('mini-play-btn');
                        if (miniBtn) miniBtn.innerHTML = '<i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i>';
                    }

                    document.getElementById('m-cast-active-dot')?.classList.remove('hidden');
                    document.getElementById('mini-cast-active-dot')?.classList.remove('hidden');

                    if (remoteStatus) {
                        remoteStatus.innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Tocando na TV`;
                    }
                    showToast("Música enviada para a Android TV!");
                } else {
                    showToast(data.error || "Erro ao conectar à Android TV.");
                    if (remoteStatus) remoteStatus.textContent = 'Erro ao conectar';
                }
            } catch (err) {
                console.error(err);
                showToast("Falha de rede ao transmitir.");
            } finally {
                if (playBtn) {
                    playBtn.disabled = false;
                    playBtn.innerHTML = originalHtml;
                    if (typeof lucide !== 'undefined' && lucide.createIcons) lucide.createIcons();
                }
            }
        };

        window.mobileCastPause = async function() {
            const activeDev = window.mobileCastState.devices.find(d => d.id === window.mobileCastState.activeDeviceId) || window.mobileCastState.devices[0];
            if (!activeDev) return;
            try {
                await fetch('api.php?route=cast_pause', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ deviceId: activeDev.id, ip: activeDev.ip, port: activeDev.port, controlUrl: activeDev.controlUrl })
                });
                const remoteStatus = document.getElementById('m-cast-remote-status');
                if (remoteStatus) remoteStatus.innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Pausado`;
            } catch (e) {}
        };

        window.mobileCastStop = async function() {
            const activeDev = window.mobileCastState.devices.find(d => d.id === window.mobileCastState.activeDeviceId) || window.mobileCastState.devices[0];
            if (!activeDev) return;
            try {
                await fetch('api.php?route=cast_stop', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ deviceId: activeDev.id, ip: activeDev.ip, port: activeDev.port, controlUrl: activeDev.controlUrl })
                });
                window.mobileCastState.isCasting = false;
                document.getElementById('m-cast-active-dot')?.classList.add('hidden');
                document.getElementById('mini-cast-active-dot')?.classList.add('hidden');
                const remoteStatus = document.getElementById('m-cast-remote-status');
                if (remoteStatus) remoteStatus.innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span> Parado`;
            } catch (e) {}
        };

        let mCastVolTimeout = null;
        window.mobileCastSetVolume = function(val) {
            const label = document.getElementById('m-cast-tv-volume-label');
            if (label) label.textContent = val + '%';
            clearTimeout(mCastVolTimeout);
            mCastVolTimeout = setTimeout(async () => {
                const activeDev = window.mobileCastState.devices.find(d => d.id === window.mobileCastState.activeDeviceId) || window.mobileCastState.devices[0];
                if (!activeDev) return;
                try {
                    await fetch('api.php?route=cast_volume', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ deviceId: activeDev.id, ip: activeDev.ip, port: activeDev.port, volume: parseInt(val, 10) })
                    });
                } catch (e) {}
            }, 300);
        };

        window.mobileSaveNewDevice = async function() {
            const name = document.getElementById('m-new-tv-name')?.value.trim() || 'Android TV';
            const ip = document.getElementById('m-new-tv-ip')?.value.trim();
            const port = parseInt(document.getElementById('m-new-tv-port')?.value.trim() || '1100', 10);

            if (!ip) {
                showToast("Digite o IP da TV.");
                return;
            }

            const newDev = {
                id: 'tv-' + Date.now(),
                name: name,
                ip: ip,
                port: port,
                controlUrl: '/AVTransport/control',
                type: port === 1100 ? 'kodi' : (port === 58645 ? 'bubbleupnp' : 'smart_tv'),
                isDefault: false
            };

            window.mobileCastState.devices.push(newDev);
            window.mobileCastState.activeDeviceId = newDev.id;

            try {
                await fetch('api.php?route=cast_devices', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        devices: window.mobileCastState.devices,
                        activeDeviceId: newDev.id
                    })
                });
                showToast("TV salva com sucesso!");
            } catch (e) {}

            window.renderMobileCastDevices();
            const nameInput = document.getElementById('m-new-tv-name');
            const ipInput = document.getElementById('m-new-tv-ip');
            if (nameInput) nameInput.value = '';
            if (ipInput) ipInput.value = '';
        };

        window.mobileDiscoverCastDevices = async function(btn) {
            try {
                const res = await fetch('api.php?route=cast_discover');
                if (res.ok) {
                    await window.loadMobileCastDevices();
                    showToast("Busca na rede concluída.");
                }
            } catch (e) {}
        };

        window.getAudioSourceCachedAndFetch = async function(trackId, rawUrl, fullTrackObj = null) {
            const cacheEnabled = localStorage.getItem('mobile_cache_enabled') !== 'false';
            if (!cacheEnabled) {
                return rawUrl;
            }

            try {
                const cache = await caches.open('audio-tracks-cache');
                const cachedResponse = await cache.match(rawUrl);

                if (cachedResponse) {
                    const blob = await cachedResponse.blob();
                    updateTrackLastUsedTime(trackId);
                    return URL.createObjectURL(blob);
                }

                fetchAndSaveToCache(trackId, rawUrl, fullTrackObj).catch(err => console.error('[Cache] Falha background download:', err));
                return rawUrl;
            } catch (err) {
                console.error('[Cache] Erro de cache:', err);
                return rawUrl;
            }
        };

        let selectedMobileTheme = 'default';

        window.selectMobileTheme = function(themeName) {
            selectedMobileTheme = themeName;
            applyUserTheme(themeName);
            
            const mThemeBtns = ['default', 'emerald', 'rose', 'amber', 'violet', 'crimson'];
            mThemeBtns.forEach(t => {
                const btn = document.getElementById('mtheme-' + t);
                if (btn) {
                    if (t === themeName) {
                        btn.className = "p-3 rounded-2xl bg-sky-500/10 border-2 border-sky-500 flex items-center gap-2 text-left transition";
                    } else {
                        btn.className = "p-3 rounded-2xl bg-slate-950/40 border border-slate-900 flex items-center gap-2 text-left active:scale-95 transition";
                    }
                }
            });
        };

        window.openConfigSheet = function() {
            const sheet = document.getElementById('config-sheet');
            if (!sheet) return;
            sheet.classList.remove('hidden');
            
            selectedMobileTheme = currentUser?.theme || 'default';
            selectMobileTheme(selectedMobileTheme);
 
            const activeLang = localStorage.getItem('phplayer_lang') || 'pt';
            if (window.applyMobileLanguage) {
                window.applyMobileLanguage(activeLang);
            }

            if (currentUser) {
                const currentBg = currentUser.sidebarBg || '#020617';
                const picker = document.getElementById('m-layout-bg-picker');
                const text = document.getElementById('m-layout-bg-text');
                if (picker) picker.value = currentBg;
                if (text) text.value = currentBg;
            }

            if (window.updateCacheSettingsUI) {
                window.updateCacheSettingsUI();
            }

            if (window.loadMobileDlnaSetting) {
                window.loadMobileDlnaSetting();
            }
 
            setTimeout(() => {
                const sheetInner = sheet.querySelector('.bottom-sheet');
                if (sheetInner) {
                    sheetInner.classList.remove('bottom-sheet-hidden');
                }
            }, 50);
        };

        window.onMobileLayoutBgLiveChange = function(val) {
            const hexPattern = /^#[0-9a-f]{6}$/i;
            if (hexPattern.test(val)) {
                const picker = document.getElementById('m-layout-bg-picker');
                const text = document.getElementById('m-layout-bg-text');
                if (picker && picker.value !== val) picker.value = val;
                if (text && text.value !== val) text.value = val;

                if (currentUser) {
                    currentUser.sidebarBg = val;
                    currentUser.footerBg = val;
                    currentUser.topBg = val;
                    if (window.applyUserLayoutBg) {
                        window.applyUserLayoutBg();
                    }
                }
            }
        };

        window.applyMobileLayoutColor = async function(val) {
            window.onMobileLayoutBgLiveChange(val);
            await window.saveMobileLayoutColor();
        };

        window.saveMobileLayoutColor = async function() {
            if (!currentUser) return;
            const chosenBg = currentUser.sidebarBg || '#020617';
            try {
                const response = await fetch('api.php?route=users&username=' + encodeURIComponent(currentUser.username), {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ sidebarBg: chosenBg })
                });
                const res = await response.json();
                if (res.success) {
                    localStorage.setItem('music_user_profile', JSON.stringify(currentUser));
                    showToast('Cor do layout salva com sucesso!', 'success');
                } else {
                    showToast('Erro ao salvar cor do layout.');
                }
            } catch (err) {
                console.error(err);
                showToast('Erro de conexão ao salvar cor.');
            }
        };

        window.closePlaylistSheet = function() {
            const sheet = document.getElementById('playlist-sheet');
            if (!sheet) return;
            const sheetInner = sheet.querySelector('.bottom-sheet');
            if (sheetInner) {
                sheetInner.classList.add('bottom-sheet-hidden');
            }
            setTimeout(() => {
                sheet.classList.add('hidden');
            }, 300);
        };

        window.openAddActiveSongToPlaylistSheet = async function() {
            if (activeQueue.length === 0 || activeQueueIdx < 0) {
                showToast('Nenhuma música sendo reproduzida no momento.');
                return;
            }
            if (!currentUser) {
                showToast('Faça login para gerenciar suas playlists.');
                return;
            }
            
            const sheet = document.getElementById('playlist-sheet');
            if (!sheet) return;
            
            // Show bottom sheet with animation
            sheet.classList.remove('hidden');
            setTimeout(() => {
                const sheetInner = sheet.querySelector('.bottom-sheet');
                if (sheetInner) {
                    sheetInner.classList.remove('bottom-sheet-hidden');
                }
            }, 50);
            
            await loadAndRenderPlaylistPicker();
        };

        async function loadAndRenderPlaylistPicker() {
            const container = document.getElementById('mobile-playlists-picker-container');
            if (!container) return;
            
            container.innerHTML = '<div class="text-center py-4 text-[10px] text-slate-500 animate-pulse">Carregando playlists...</div>';
            
            try {
                // Fetch user checklists
                const res = await fetch('api.php?route=playlists&username=' + encodeURIComponent(currentUser.username));
                if (!res.ok) {
                    container.innerHTML = '<p class="text-[10px] text-rose-400 italic">Erro ao buscar playlists.</p>';
                    return;
                }
                const playlists = await res.json();
                
                if (playlists.length === 0) {
                    container.innerHTML = '<p class="text-[10px] text-slate-500 py-3 italic">Nenhuma playlist pessoal encontrada. Digite um nome acima para começar!</p>';
                    return;
                }
                
                const activeTrack = activeQueue[activeQueueIdx];
                let html = '';
                playlists.forEach(pl => {
                    const hasTrack = pl.trackIds && pl.trackIds.map(String).includes(String(activeTrack.id));
                    html += `
                        <div onclick="toggleActiveTrackInPlaylist('${pl.id}', ${hasTrack})" class="flex items-center justify-between p-2.5 rounded-xl bg-slate-950/45 border border-slate-900 hover:border-slate-800 transition cursor-pointer text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="p-1 px-2.5 bg-sky-500/10 text-sky-400 rounded-lg text-[10px] font-mono shrink-0">PL</span>
                                <span class="font-bold text-slate-200 truncate pr-2">${pl.name}</span>
                            </div>
                            <div class="shrink-0">
                                <i data-lucide="${hasTrack ? 'check-circle-2' : 'plus'}" class="w-4 h-4 ${hasTrack ? 'text-sky-450 fill-sky-500/10' : 'text-slate-550'}"></i>
                            </div>
                        </div>
                    `;
                });
                container.innerHTML = html;
                lucide.createIcons();
            } catch (err) {
                console.error(err);
                container.innerHTML = '<p class="text-[10px] text-rose-450 italic">Erro de conexão ao obter playlists.</p>';
            }
        }

        window.createPlaylistFromMobilePlayer = async function() {
            const input = document.getElementById('mobile-new-playlist-input');
            if (!input || !input.value.trim()) {
                showToast('Digite o nome da playlist.');
                return;
            }
            const name = input.value.trim();
            
            try {
                const response = await fetch('api.php?route=playlists', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name: name, trackIds: [], username: currentUser.username })
                });
                
                if (response.ok) {
                    input.value = '';
                    await loadAndRenderPlaylistPicker();
                } else {
                    showToast('Erro ao criar playlist no servidor.');
                }
            } catch (err) {
                console.error(err);
                showToast('Erro de rede ao criar playlist.');
            }
        };

        window.toggleActiveTrackInPlaylist = async function(playlistId, isAlreadyAdded) {
            if (activeQueue.length === 0 || activeQueueIdx < 0) return;
            const activeTrack = activeQueue[activeQueueIdx];
            
            try {
                // Fetch current playlist configuration
                const plRes = await fetch('api.php?route=playlists&username=' + encodeURIComponent(currentUser.username));
                if (!plRes.ok) return;
                const playlists = await plRes.json();
                const pl = playlists.find(p => String(p.id) === String(playlistId));
                if (!pl) return;
                
                let trackIds = pl.trackIds ? pl.trackIds.map(String) : [];
                if (isAlreadyAdded) {
                    trackIds = trackIds.filter(id => String(id) !== String(activeTrack.id));
                } else {
                    trackIds.push(String(activeTrack.id));
                }
                
                const response = await fetch('api.php?route=update_playlist&id=' + encodeURIComponent(playlistId), {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ trackIds: trackIds })
                });
                
                if (response.ok) {
                    await loadAndRenderPlaylistPicker();
                } else {
                    showToast('Erro ao atualizar playlist no servidor.');
                }
            } catch (err) {
                console.error(err);
                showToast('Erro de rede ao salvar faixa na playlist.');
            }
        };
 
        window.closeConfigSheet = function() {
            const sheet = document.getElementById('config-sheet');
            if (!sheet) return;
            const sheetInner = sheet.querySelector('.bottom-sheet');
            if (sheetInner) {
                sheetInner.classList.add('bottom-sheet-hidden');
            }
            setTimeout(() => {
                sheet.classList.add('hidden');
            }, 300);
        };
 
        window.saveMobileTheme = async function() {
            if (!currentUser) return;
            try {
                const res = await fetch('api.php?route=users&username=' + encodeURIComponent(currentUser.username), {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ theme: selectedMobileTheme })
                });
                if (res.ok) {
                    currentUser.theme = selectedMobileTheme;
                    localStorage.setItem('music_user_profile', JSON.stringify(currentUser));
                    closeConfigSheet();
                    window.location.reload();
                } else {
                    showToast('Erro ao atualizar seu tema.');
                }
            } catch (err) {
                console.error(err);
                showToast('Erro na conexão.');
            }
        };
 
        window.applyUserTheme = function(theme) {
            const active = theme || 'default';
            document.documentElement.setAttribute('data-theme', active);
            document.body.setAttribute('data-theme', active);

            let styleTag = document.getElementById('custom-theme-style');
            if (active.indexOf('custom:') === 0) {
                const hexColor = active.replace('custom:', '');
                if (/^#[0-9a-f]{6}$/i.test(hexColor)) {
                    const r = parseInt(hexColor.slice(1, 3), 16);
                    const g = parseInt(hexColor.slice(3, 5), 16);
                    const b = parseInt(hexColor.slice(5, 7), 16);
                    
                    const adjust = (r, g, b, pct) => {
                        const nr = Math.min(255, Math.max(0, Math.round(r + (255 - r) * pct)));
                        const ng = Math.min(255, Math.max(0, Math.round(g + (255 - g) * pct)));
                        const nb = Math.min(255, Math.max(0, Math.round(b + (255 - b) * pct)));
                        return "#" + nr.toString(16).padStart(2, '0') + ng.toString(16).padStart(2, '0') + nb.toString(16).padStart(2, '0');
                    };
                    const darken = (r, g, b, pct) => {
                        const nr = Math.min(255, Math.max(0, Math.round(r * (1 - pct))));
                        const ng = Math.min(255, Math.max(0, Math.round(g * (1 - pct))));
                        const nb = Math.min(255, Math.max(0, Math.round(b * (1 - pct))));
                        return "#" + nr.toString(16).padStart(2, '0') + ng.toString(16).padStart(2, '0') + nb.toString(16).padStart(2, '0');
                    };
                    
                    const sky300 = adjust(r, g, b, 0.4);
                    const sky400 = adjust(r, g, b, 0.2);
                    const sky550 = adjust(r, g, b, 0.1);
                    const sky500 = hexColor;
                    const sky600 = darken(r, g, b, 0.2);
                    const indigo500 = hexColor;
                    const indigo600 = darken(r, g, b, 0.35);
                    
                    const css = ':root, :root[data-theme^="custom:"] { ' +
                        '--theme-sky-300: ' + sky300 + ' !important; ' +
                        '--theme-sky-400: ' + sky400 + ' !important; ' +
                        '--theme-sky-450: ' + sky550 + ' !important; ' +
                        '--theme-sky-500: ' + sky500 + ' !important; ' +
                        '--theme-sky-600: ' + sky600 + ' !important; ' +
                        '--theme-indigo-500: ' + indigo500 + ' !important; ' +
                        '--theme-indigo-600: ' + indigo600 + ' !important; ' +
                    '}';
                    if (!styleTag) {
                        styleTag = document.createElement('style');
                        styleTag.id = 'custom-theme-style';
                        document.head.appendChild(styleTag);
                    }
                    styleTag.textContent = css;
                }
            } else {
                if (styleTag) styleTag.textContent = '';
            }
        };

        window.applyUserLayoutBg = function() {
            if (!currentUser) return;
            const sidebarBg = currentUser.sidebarBg || '';
            const footerBg = currentUser.footerBg || '';
            const topBg = currentUser.topBg || '';

            const sidebarEl = document.querySelector('aside');
            if (sidebarEl) {
                if (sidebarBg) {
                    sidebarEl.style.backgroundColor = sidebarBg;
                    sidebarEl.style.backgroundImage = 'none';
                } else {
                    sidebarEl.style.backgroundColor = '';
                    sidebarEl.style.backgroundImage = '';
                }
            }

            const footerEl = document.getElementById('player-toolbar');
            if (footerEl) {
                if (footerBg) {
                    footerEl.style.backgroundColor = footerBg;
                    footerEl.style.backgroundImage = 'none';
                } else {
                    footerEl.style.backgroundColor = '';
                    footerEl.style.backgroundImage = '';
                }
            }

            const headerEl = document.querySelector('header');
            if (headerEl) {
                if (topBg) {
                    headerEl.style.backgroundColor = topBg;
                    headerEl.style.backgroundImage = 'none';
                } else {
                    headerEl.style.backgroundColor = '';
                    headerEl.style.backgroundImage = '';
                }
            }

            const miniPlayer = document.getElementById('mini-player');
            if (miniPlayer) {
                if (footerBg) {
                    miniPlayer.style.backgroundColor = footerBg;
                    miniPlayer.style.backgroundImage = 'none';
                } else {
                    miniPlayer.style.backgroundColor = '';
                    miniPlayer.style.backgroundImage = '';
                }
            }

            const expPlayer = document.getElementById('expanded-player');
            if (expPlayer) {
                if (sidebarBg) {
                    expPlayer.style.backgroundColor = sidebarBg;
                    expPlayer.style.backgroundImage = 'none';
                } else {
                    expPlayer.style.backgroundColor = '';
                    expPlayer.style.backgroundImage = '';
                }
            }
        };

        const applyUserTheme = window.applyUserTheme;
 
        window.handleMobilePasswordChange = async function(e) {
            e.preventDefault();
            if (!currentUser) return;
            const passInput = document.getElementById('mobile-new-password');
            const passVal = passInput.value.trim();
            if (!passVal) {
                showToast('Nova senha inválida.');
                return;
            }
            try {
                const res = await fetch('api.php?route=users&username=' + encodeURIComponent(currentUser.username), {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ password: passVal })
                });
                if (res.ok) {
                    showToast('Sua senha foi alterada com sucesso!', 'success');
                    passInput.value = '';
                    closeConfigSheet();
                } else {
                    showToast('Erro ao alterar senha.');
                }
            } catch (err) {
                console.error(err);
                showToast('Erro de rede.');
            }
        };
 
        window.playAllMobileFavorites = function() {
            const favorites = allTracks.filter(track => allFavorites.includes(String(track.id)));
            if (favorites.length === 0) return;
            playFullQueueList(favorites, 0);
        };
 
        window.shuffleAllMobileFavorites = function() {
            const favorites = allTracks.filter(track => allFavorites.includes(String(track.id)));
            if (favorites.length === 0) return;
            playFullQueueListShuffled(favorites);
        };

        window.playRandomMobileAlbum = function() {
            const albumsKeys = Object.keys(albumsMap);
            if (albumsKeys.length === 0) return;
            const randomKey = albumsKeys[Math.floor(Math.random() * albumsKeys.length)];
            const randomAlb = albumsMap[randomKey];
            if (randomAlb && randomAlb.tracks && randomAlb.tracks.length > 0) {
                playFullQueueList(randomAlb.tracks, 0);
            }
        };
 
        const mobileTranslations = {
            pt: {
                "m-nav-start": "Início",
                "m-nav-albums": "Álbuns",
                "m-nav-artists": "Artistas",
                "m-nav-podcasts": "Podcasts",
                "m-nav-radios": "Rádios",
                "m-nav-search": "Buscar",
                "m-nav-favorites": "Favoritos",
                "m-stat-tracks": "Músicas",
                "m-stat-albums": "Álbuns",
                "m-sec-recent": "Adicionadas Recentemente",
                "m-sec-view-all": "Ver Todas",
                "m-sec-queue": "Fila de Reprodução",
                "m-btn-clear-queue": "Limpar",
                "m-loading": "Carregando catálogo de áudio...",
                "m-sec-avail-albums": "Álbuns Disponíveis",
                "m-sec-avail-sub": "Selecione um álbum para reproduzir sua lista de faixas",
                "m-btn-random-album": "Álbum Aleatório",
                "m-search-placeholder": "Buscar por música, artista ou álbum...",
                "m-search-empty": "Digite termos para encontrar faixas.",
                "m-sec-likes": "Suas Curtidas",
                "m-sec-likes-sub": "Músicas adicionadas aos favoritos",
                "m-tag-favs": "FAVORITAS",
                "m-btn-play-all": "Tocar Todas",
                "m-btn-shuffle": "Ordem Aleatória",
                "m-sec-artists": "Artistas",
                "m-sec-artists-sub": "Seus artistas e discografias",
                "m-tag-catalog": "CATÁLOGO",
                "m-config-title": "Configurações",
                "m-config-sub": "TEMA E SENHA",
                "m-theme-title": "Tema de Destaque",
                "m-theme-celeste": "Celeste",
                "m-theme-esmeralda": "Esmeralda",
                "m-theme-rosa": "Rosa",
                "m-theme-ambar": "Âmbar",
                "m-theme-violeta": "Violeta",
                "m-theme-rubi": "Rubi",
                "m-theme-apply": "Aplicar Tema",
                "m-lang-title": "Idioma do Sistema",
                "m-pass-title": "Alterar Senha",
                "m-pass-placeholder": "Digite sua nova senha",
                "m-pass-btn": "Atualizar Senha",
                "m-cache-title": "Cache de Áudio (Offline)",
                "m-cache-toggle": "Auto-salvar no Cache",
                "m-cache-limit": "Limite de Armazenamento",
                "m-cache-status": "Espaço em Uso",
                "m-cache-clear-btn": "Limpar Cache"
            },
            en: {
                "m-nav-start": "Home",
                "m-nav-albums": "Albums",
                "m-nav-artists": "Artists",
                "m-nav-podcasts": "Podcasts",
                "m-nav-radios": "Radios",
                "m-nav-search": "Search",
                "m-nav-favorites": "Favorites",
                "m-stat-tracks": "Tracks",
                "m-stat-albums": "Albums",
                "m-sec-recent": "Recently Added",
                "m-sec-view-all": "View All",
                "m-sec-queue": "Playback Queue",
                "m-btn-clear-queue": "Clear",
                "m-loading": "Loading music library...",
                "m-sec-avail-albums": "Available Albums",
                "m-sec-avail-sub": "Select an album to play its tracklist",
                "m-btn-random-album": "Random Album",
                "m-search-placeholder": "Search by track, artist or album...",
                "m-search-empty": "Type keywords to find music.",
                "m-sec-likes": "Your Likes",
                "m-sec-likes-sub": "Tracks added to favorites",
                "m-tag-favs": "FAVORITES",
                "m-btn-play-all": "Play All",
                "m-btn-shuffle": "Shuffle Play",
                "m-sec-artists": "Artists",
                "m-sec-artists-sub": "Your artists and discographies",
                "m-tag-catalog": "CATALOG",
                "m-config-title": "Settings",
                "m-config-sub": "THEME & PASSWORD",
                "m-theme-title": "Accent Theme",
                "m-theme-celeste": "Sky Blue",
                "m-theme-esmeralda": "Emerald",
                "m-theme-rosa": "Rose",
                "m-theme-ambar": "Amber",
                "m-theme-violeta": "Violet",
                "m-theme-rubi": "Ruby",
                "m-theme-apply": "Apply Theme",
                "m-lang-title": "System Language",
                "m-pass-title": "Change Password",
                "m-pass-placeholder": "Enter your new password",
                "m-pass-btn": "Update Password",
                "m-cache-title": "Audio Cache (Offline)",
                "m-cache-toggle": "Auto-save to Cache",
                "m-cache-limit": "Storage Limit",
                "m-cache-status": "Space in Use",
                "m-cache-clear-btn": "Clear Cache"
            },
            es: {
                "m-nav-start": "Inicio",
                "m-nav-albums": "Álbumes",
                "m-nav-artists": "Artistas",
                "m-nav-podcasts": "Podcasts",
                "m-nav-radios": "Radios",
                "m-nav-search": "Buscar",
                "m-nav-favorites": "Favoritos",
                "m-stat-tracks": "Canciones",
                "m-stat-albums": "Álbumes",
                "m-sec-recent": "Añadidas Recientemente",
                "m-sec-view-all": "Ver Todo",
                "m-sec-queue": "Cola de Reproducción",
                "m-btn-clear-queue": "Limpiar",
                "m-loading": "Cargando catálogo musical...",
                "m-sec-avail-albums": "Álbumes Disponibles",
                "m-sec-avail-sub": "Selecciona un álbum para ver sus canciones",
                "m-btn-random-album": "Álbum Aleatorio",
                "m-search-placeholder": "Buscar por canción, artista o álbum...",
                "m-search-empty": "Escribe palabras claves para buscar.",
                "m-sec-likes": "Tus Likes",
                "m-sec-likes-sub": "Canciones marcadas como favoritas",
                "m-tag-favs": "FAVORITOS",
                "m-btn-play-all": "Reproducir Todo",
                "m-btn-shuffle": "Orden Aleatorio",
                "m-sec-artists": "Artistas",
                "m-sec-artists-sub": "Tus artistas y discografías",
                "m-tag-catalog": "CATÁLOGO",
                "m-config-title": "Configuraciones",
                "m-config-sub": "TEMA Y CONTRASEÑA",
                "m-theme-title": "Tema de Acento",
                "m-theme-celeste": "Celeste",
                "m-theme-esmeralda": "Esmeralda",
                "m-theme-rosa": "Rosa",
                "m-theme-ambar": "Ámbar",
                "m-theme-violeta": "Violeta",
                "m-theme-rubi": "Rubí",
                "m-theme-apply": "Aplicar Tema",
                "m-lang-title": "Idioma del Sistema",
                "m-pass-title": "Cambiar Contraseña",
                "m-pass-placeholder": "Introduce tu nueva contraseña",
                "m-pass-btn": "Actualizar Contraseña",
                "m-cache-title": "Caché de Audio (Offline)",
                "m-cache-toggle": "Auto-guardar en Caché",
                "m-cache-limit": "Límite de Almacenamiento",
                "m-cache-status": "Espacio en Uso",
                "m-cache-clear-btn": "Limpiar Caché"
            }
        };
 
        window.applyMobileLanguage = function(langCode) {
            localStorage.setItem('phplayer_lang', langCode);
            const dictionary = mobileTranslations[langCode] || mobileTranslations.pt;
            
            document.querySelectorAll('[data-i18n]').forEach(el => {
                const key = el.getAttribute('data-i18n');
                if (dictionary[key]) {
                    const iconElement = el.querySelector('i, svg');
                    if (iconElement) {
                        const tempText = document.createTextNode(" " + dictionary[key]);
                        Array.from(el.childNodes).forEach(node => {
                            if (node !== iconElement) {
                                el.removeChild(node);
                            }
                        });
                        el.appendChild(tempText);
                    } else {
                        el.textContent = dictionary[key];
                    }
                }
            });
 
            document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
                const key = el.getAttribute('data-i18n-placeholder');
                if (dictionary[key]) {
                    el.setAttribute('placeholder', dictionary[key]);
                }
            });
 
            ['pt', 'en', 'es'].forEach(l => {
                const btn = document.getElementById('mlang-' + l);
                if (btn) {
                    if (l === langCode) {
                        btn.className = "py-2 px-1 rounded-xl bg-sky-500/10 border-2 border-sky-500 flex flex-col items-center justify-center text-center transition";
                    } else {
                        btn.className = "py-2 px-1 rounded-xl bg-slate-950/40 border border-slate-900 flex flex-col items-center justify-center text-center active:scale-95 transition";
                    }
                }
            });
        };
 
        window.selectMobileLang = function(langCode) {
            window.applyMobileLanguage(langCode);
            // Dynamic greeting redraw
            if (currentUser) {
                const greeting = (langCode === 'en' ? 'Hello, ' : langCode === 'es' ? 'Hola, ' : 'Olá, ') + (currentUser.username || 'Ouvinte').toUpperCase();
                const topGreeting = document.getElementById('top-greeting');
                if (topGreeting) {
                    topGreeting.textContent = greeting;
                }
            }
        };

        window.toggleMobileAddons = function() {
            const content = document.getElementById('mobile-addons-content');
            const chevron = document.getElementById('mobile-addons-chevron');
            if (content) {
                if (content.classList.contains('hidden')) {
                    content.classList.remove('hidden');
                    if (chevron) {
                        chevron.style.transform = 'rotate(180deg)';
                    }
                    initMobileEqualizer();
                    if (mobileAudioContext && mobileAudioContext.state === 'suspended') {
                        mobileAudioContext.resume();
                    }
                } else {
                    content.classList.add('hidden');
                    if (chevron) {
                        chevron.style.transform = 'rotate(0deg)';
                    }
                }
            }
        };

        // ====== MOBILE SLEEP TIMER LOGIC ======
        let mobileSleepTimerSecs = null;
        let mobileSleepTimerInterval = null;

        window.setMobileSleepTimer = function(minutes) {
            if (mobileSleepTimerInterval) clearInterval(mobileSleepTimerInterval);
            const statusEl = document.getElementById('mobile-sleep-status');
            const iconEl = document.getElementById('mobile-sleep-icon');
            
            if (minutes === null) {
                mobileSleepTimerSecs = null;
                if (statusEl) {
                    statusEl.textContent = 'Desativado';
                    statusEl.className = 'text-[9px] text-slate-500 font-bold uppercase tracking-wider';
                }
                if (iconEl) {
                    iconEl.className = "w-4 h-4 text-slate-500 transition-all duration-300";
                    if (window.lucide) window.lucide.createIcons();
                }
                return;
            }
            
            mobileSleepTimerSecs = minutes * 60;
            updateMobileSleepDisplay();
            
            mobileSleepTimerInterval = setInterval(() => {
                if (mobileSleepTimerSecs === null) {
                    clearInterval(mobileSleepTimerInterval);
                    return;
                }
                if (mobileSleepTimerSecs <= 0) {
                    if (audio) {
                        audio.pause();
                        updatePlayToggleUIState(false);
                        const coverImg = document.getElementById('full-cover-art');
                        if (coverImg) coverImg.classList.add('paused-vinyl');
                        const pulseDot = document.getElementById('mini-pulse-dot');
                        if (pulseDot) pulseDot.classList.add('hidden');
                    }
                    clearInterval(mobileSleepTimerInterval);
                    window.setMobileSleepTimer(null);
                    return;
                }
                mobileSleepTimerSecs--;
                updateMobileSleepDisplay();
            }, 1000);
        };

        function updateMobileSleepDisplay() {
            const statusEl = document.getElementById('mobile-sleep-status');
            const iconEl = document.getElementById('mobile-sleep-icon');
            if (mobileSleepTimerSecs === null) {
                if (statusEl) {
                    statusEl.textContent = 'Desativado';
                    statusEl.className = 'text-[9px] text-slate-500 font-bold uppercase tracking-wider';
                }
                if (iconEl) {
                    iconEl.className = "w-4 h-4 text-slate-500 transition-all duration-300";
                    if (window.lucide) window.lucide.createIcons();
                }
            } else {
                const mins = Math.floor(mobileSleepTimerSecs / 60);
                const secs = String(mobileSleepTimerSecs % 60).padStart(2, '0');
                if (statusEl) {
                    statusEl.textContent = 'Ativo: ' + mins + ':' + secs;
                    statusEl.className = 'text-[9px] text-emerald-400 font-black font-mono animate-pulse uppercase tracking-wider';
                }
                if (iconEl) {
                    iconEl.className = "w-4 h-4 text-emerald-400 animate-spin-slow transition-all duration-300";
                    if (window.lucide) window.lucide.createIcons();
                }
            }
        }

        // ====== MOBILE EQUALIZER LOGIC VIA WEB AUDIO ======
        let mobileAudioContext = null;
        let mobileSourceNode = null;
        let mobileBiquadFilters = [];
        let mobileEqGains = [0, 0, 0, 0, 0];
        let mobileAnalyserNode = null;
        let mobileVisualizerStyle = 'bars';
        let mobileVisualizerColor = 'wmp';
        let mobileVisualizerAnimFrame = null;
        let mobilePeaks = new Array(256).fill(0);

        const mobilePresets = {
            flat: [0, 0, 0, 0, 0],
            bass: [6, 4, 0, 0, -1],
            pop: [-1, 2, 4, 2, -1],
            rock: [4, 2, -2, 2, 5],
            vocal: [-2, 1, 3, 4, 2],
            electronic: [5, 3, 1, 2, 4],
            suave: [3, 1, 0, 1, -2],
            classical: [3, 2, 1, -1, 3]
        };

        function initMobileEqualizer() {
            if (mobileAudioContext) return;
            
            try {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (!AudioContextClass) return;
                
                mobileAudioContext = new AudioContextClass();
                mobileSourceNode = mobileAudioContext.createMediaElementSource(audio);
                
                const freqs = [60, 230, 910, 4000, 14000];
                mobileBiquadFilters = freqs.map((freq, idx) => {
                    const filter = mobileAudioContext.createBiquadFilter();
                    filter.type = 'peaking';
                    filter.frequency.value = freq;
                    filter.Q.value = 1.0;
                    filter.gain.value = mobileEqGains[idx];
                    return filter;
                });
                
                mobileAnalyserNode = mobileAudioContext.createAnalyser();
                mobileAnalyserNode.fftSize = 256;

                let lastNode = mobileSourceNode;
                mobileBiquadFilters.forEach(filter => {
                    lastNode.connect(filter);
                    lastNode = filter;
                });
                lastNode.connect(mobileAnalyserNode);
                mobileAnalyserNode.connect(mobileAudioContext.destination);
            } catch (err) {
                console.warn('Web Audio error mobile:', err);
            }
        }

        window.setMobileStyle = function(style) {
            initMobileEqualizer();
            if (mobileAudioContext && mobileAudioContext.state === 'suspended') {
                mobileAudioContext.resume();
            }
            mobileVisualizerStyle = style;
            const styles = ['bars', 'scope', 'beat'];
            styles.forEach(s => {
                const btn = document.getElementById('m-v-' + s);
                if (btn) {
                    if (s === style) {
                        btn.className = 'px-1.5 py-0.5 bg-sky-500/10 text-sky-400 text-[8px] font-black uppercase rounded tracking-wider cursor-pointer';
                    } else {
                        btn.className = 'px-1.5 py-0.5 text-slate-400 hover:text-white text-[8px] font-black uppercase rounded tracking-wider cursor-pointer';
                    }
                }
            });
        };

        window.setMobileColor = function(color) {
            initMobileEqualizer();
            if (mobileAudioContext && mobileAudioContext.state === 'suspended') {
                mobileAudioContext.resume();
            }
            mobileVisualizerColor = color;
            const colors = ['wmp', 'neon', 'fire', 'cyber'];
            colors.forEach(c => {
                const btn = document.getElementById('m-c-' + c);
                if (btn) {
                    if (c === color) {
                        let activeBg = 'bg-cyan-500/10 text-cyan-405 border border-cyan-500/10';
                        if (c === 'neon') activeBg = 'bg-purple-500/10 text-purple-400 border border-purple-500/10';
                        if (c === 'fire') activeBg = 'bg-orange-500/10 text-orange-400 border border-orange-500/10';
                        if (c === 'cyber') activeBg = 'bg-green-500/10 text-green-400 border border-green-500/10';
                        btn.className = 'px-1.5 py-0.5 text-[8px] font-black uppercase rounded ' + activeBg + ' cursor-pointer';
                    } else {
                        btn.className = 'px-1.5 py-0.5 text-[8px] font-black uppercase rounded text-slate-400 hover:text-white cursor-pointer';
                    }
                }
            });
        };

        function startMobileVisualizerLoop() {
            if (mobileVisualizerAnimFrame) return;

            const canvas = document.getElementById('mobile-visualizer-canvas');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            if (!ctx) return;

            let angleOffset = 0;

            function draw() {
                mobileVisualizerAnimFrame = requestAnimationFrame(draw);

                const width = canvas.clientWidth;
                const height = canvas.clientHeight;

                if (canvas.width !== width || canvas.height !== height) {
                    canvas.width = width;
                    canvas.height = height;
                }

                ctx.fillStyle = '#020617';
                ctx.fillRect(0, 0, width, height);

                ctx.strokeStyle = 'rgba(15, 23, 42, 0.5)';
                ctx.lineWidth = 1;
                const gridSize = 12;
                for (let x = 0; x < width; x += gridSize) {
                    ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, height); ctx.stroke();
                }
                for (let y = 0; y < height; y += gridSize) {
                    ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(width, y); ctx.stroke();
                }

                const bufferLength = mobileAnalyserNode ? mobileAnalyserNode.frequencyBinCount : 128;
                const dataArray = new Uint8Array(bufferLength);

                let active = false;
                if (mobileAnalyserNode) {
                    if (mobileVisualizerStyle === 'scope') {
                        mobileAnalyserNode.getByteTimeDomainData(dataArray);
                    } else {
                        mobileAnalyserNode.getByteFrequencyData(dataArray);
                    }
                    for (let i = 0; i < bufferLength; i++) {
                        if (dataArray[i] > 0 && dataArray[i] !== 128) {
                            active = true;
                            break;
                        }
                    }
                }

                if (!active) {
                    const time = Date.now() * 0.003;
                    for (let i = 0; i < bufferLength; i++) {
                        if (mobileVisualizerStyle === 'scope') {
                            dataArray[i] = 128 + Math.sin(i * 0.15 + time) * 25 * Math.sin(i * 0.03);
                        } else {
                            dataArray[i] = Math.max(10, (Math.sin(i * 0.1 + time) + 1.0) * 35 * Math.sin(i * 0.01 + 0.5));
                        }
                    }
                }

                let bassSum = 0;
                const bassBins = Math.min(10, bufferLength);
                for (let i = 0; i < bassBins; i++) {
                    bassSum += (mobileVisualizerStyle === 'scope' ? Math.abs(dataArray[i] - 128) * 2 : dataArray[i]);
                }
                const bassAvg = bassSum / bassBins;
                const beatScale = 1.0 + (bassAvg / 255) * 0.35;

                let primaryColor = '#06b6d4';
                let secondaryColor = '#3b82f6';
                let glowColor = 'rgba(6, 182, 212, 0.5)';

                if (mobileVisualizerColor === 'neon') {
                    primaryColor = '#a855f7'; secondaryColor = '#f43f5e'; glowColor = 'rgba(168, 85, 247, 0.5)';
                } else if (mobileVisualizerColor === 'fire') {
                    primaryColor = '#f97316'; secondaryColor = '#eab308'; glowColor = 'rgba(249, 115, 22, 0.55)';
                } else if (mobileVisualizerColor === 'cyber') {
                    primaryColor = '#39ff14'; secondaryColor = '#10b981'; glowColor = 'rgba(57, 255, 20, 0.6)';
                }

                if (mobileVisualizerStyle === 'bars') {
                    const barWidth = (width / bufferLength) * 1.5;
                    let x = 0;
                    for (let i = 0; i < bufferLength; i++) {
                        const barHeight = (dataArray[i] / 255) * height * 0.8;
                        if (barHeight > mobilePeaks[i]) {
                            mobilePeaks[i] = barHeight;
                        } else {
                            mobilePeaks[i] = Math.max(0, mobilePeaks[i] - 1.2);
                        }

                        const grad = ctx.createLinearGradient(x, height, x, height - barHeight);
                        grad.addColorStop(0, 'rgba(15, 23, 42, 0.8)');
                        grad.addColorStop(0.5, secondaryColor);
                        grad.addColorStop(1, primaryColor);

                        ctx.fillStyle = grad;
                        ctx.fillRect(x, height - barHeight, barWidth - 1, barHeight);

                        ctx.fillStyle = primaryColor;
                        ctx.shadowBlur = beatScale > 1.15 ? 8 : 4;
                        ctx.shadowColor = glowColor;
                        ctx.fillRect(x, height - mobilePeaks[i] - 2, barWidth - 1, 1.5);
                        ctx.shadowBlur = 0;

                        x += barWidth;
                        if (x >= width) break;
                    }
                } else if (mobileVisualizerStyle === 'scope') {
                    ctx.beginPath();
                    ctx.lineWidth = 1.8 + (beatScale - 1.0) * 3;
                    ctx.strokeStyle = primaryColor;
                    ctx.shadowBlur = 10 * beatScale;
                    ctx.shadowColor = glowColor;

                    const sliceWidth = width / bufferLength;
                    let x = 0;
                    for (let i = 0; i < bufferLength; i++) {
                        const v = dataArray[i] / 128.0;
                        const y = (v * height) / 2;
                        if (i === 0) ctx.moveTo(x, y);
                        else ctx.lineTo(x, y);
                        x += sliceWidth;
                    }
                    ctx.lineTo(width, height / 2);
                    ctx.stroke();
                    ctx.shadowBlur = 0;

                    ctx.strokeStyle = 'rgba(51, 65, 85, 0.3)';
                    ctx.lineWidth = 1;
                    ctx.beginPath(); ctx.moveTo(0, height / 2); ctx.lineTo(width, height / 2); ctx.stroke();
                } else if (mobileVisualizerStyle === 'beat') {
                    const centerX = width / 2;
                    const centerY = height / 2;
                    const baseRadius = Math.min(width, height) * 0.22 * beatScale;

                    angleOffset += 0.005 + (beatScale - 1.0) * 0.04;

                    ctx.strokeStyle = 'rgba(30, 41, 59, 0.35)';
                    ctx.lineWidth = 1;
                    ctx.beginPath(); ctx.arc(centerX, centerY, baseRadius * 1.4, 0, Math.PI * 2); ctx.stroke();

                    const spikes = Math.min(64, bufferLength);
                    ctx.beginPath();
                    ctx.lineWidth = 1.5;
                    ctx.strokeStyle = primaryColor;
                    ctx.shadowBlur = 6 * beatScale;
                    ctx.shadowColor = glowColor;

                    for (let i = 0; i < spikes; i++) {
                        const angle = (i / spikes) * Math.PI * 2 + angleOffset;
                        const magnitude = (dataArray[i] / 125) * baseRadius * 0.45;
                        const innerR = baseRadius - (magnitude * 0.25);
                        const outerR = baseRadius + magnitude;

                        const p1X = centerX + Math.cos(angle) * innerR;
                        const p1Y = centerY + Math.sin(angle) * innerR;
                        const p2X = centerX + Math.cos(angle) * outerR;
                        const p2Y = centerY + Math.sin(angle) * outerR;

                        ctx.moveTo(p1X, p1Y);
                        ctx.lineTo(p2X, p2Y);
                    }
                    ctx.stroke();
                    ctx.shadowBlur = 0;

                    const solidG = ctx.createRadialGradient(centerX, centerY, 1, centerX, centerY, baseRadius);
                    solidG.addColorStop(0, secondaryColor);
                    solidG.addColorStop(0.8, primaryColor);
                    solidG.addColorStop(1, 'transparent');
                    ctx.fillStyle = solidG;
                    ctx.beginPath(); ctx.arc(centerX, centerY, baseRadius, 0, Math.PI * 2); ctx.fill();

                    ctx.strokeStyle = '#ffffff';
                    ctx.lineWidth = 1.2;
                    ctx.beginPath(); ctx.arc(centerX, centerY, baseRadius, 0, Math.PI * 2); ctx.stroke();
                }
            }

            draw();
        }

        // Initialize mobile visualizer immediately on setup
        setTimeout(startMobileVisualizerLoop, 600);

        window.onMobileEqChange = function(bandIdx, value) {
            initMobileEqualizer();
            if (mobileAudioContext && mobileAudioContext.state === 'suspended') {
                mobileAudioContext.resume();
            }
            
            const numVal = parseFloat(value);
            mobileEqGains[bandIdx] = numVal;
            
            const label = document.getElementById('mobile-eq-gain-val-' + bandIdx);
            if (label) {
                label.textContent = (numVal > 0 ? '+' : '') + numVal + 'dB';
            }
            
            if (mobileBiquadFilters[bandIdx]) {
                mobileBiquadFilters[bandIdx].gain.value = numVal;
            }
            
            // Set preset select to flat/custom if it doesn't match preset
            const select = document.getElementById('mobile-eq-preset-select');
            if (select) {
                let foundPreset = 'custom';
                for (const presetName in mobilePresets) {
                    const presetGains = mobilePresets[presetName];
                    const match = presetGains.every((g, idx) => g === mobileEqGains[idx]);
                    if (match) {
                        foundPreset = presetName;
                        break;
                    }
                }
                
                let hasCustom = false;
                for (let i = 0; i < select.options.length; i++) {
                    if (select.options[i].value === 'custom') {
                        hasCustom = true;
                        break;
                    }
                }
                if (!hasCustom && foundPreset === 'custom') {
                    const opt = document.createElement('option');
                    opt.value = 'custom';
                    opt.textContent = 'PERSONALIZADO';
                    select.appendChild(opt);
                }
                select.value = foundPreset;
            }
        };

        window.applyMobilePreset = function(presetName) {
            if (!mobilePresets[presetName]) return;
            const gains = mobilePresets[presetName];
            
            gains.forEach((gain, idx) => {
                const slider = document.getElementById('mobile-eq-band-' + idx);
                if (slider) {
                    slider.value = gain;
                }
                window.onMobileEqChange(idx, gain);
            });
        };

        // --- MÓDULO VÍDEOS (SHOWS & CLIPES) NO MOBILE ---
        window.mobileVideosState = {
            shows: { loaded: false, artists: [], videos: [], selectedArtist: '', renderedVideos: [] },
            clips: { loaded: false, artists: [], videos: [], selectedArtist: '', renderedVideos: [] }
        };

        function escMobileHtml(s) {
            return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        function safeMobileVideoUrl(u) {
            if (!u || typeof u !== 'string') return '';
            const t = u.trim();
            if (t.startsWith('http://') || t.startsWith('https://') || t.startsWith('images/') || t.startsWith('api.php?route=video_')) return t;
            return '';
        }

        window.loadMobileVideosConfig = async function() {
            try {
                const res = await fetch('api.php?route=videos_config');
                const data = await res.json();
                if (data && data.success) {
                    const btnS = document.getElementById('navbtn-shows');
                    const btnC = document.getElementById('navbtn-clipes');
                    if (btnS) btnS.classList.toggle('hidden', !data.shows_enabled);
                    if (btnC) btnC.classList.toggle('hidden', !data.clips_enabled);
                }
            } catch (e) {}
        };

        window.loadMobileVideos = async function(type, force = false) {
            const norm = type === 'clips' ? 'clips' : 'shows';
            const st = window.mobileVideosState[norm];
            if (st.loaded && !force) {
                renderMobileVideos(norm);
                return;
            }
            const prefix = norm === 'clips' ? 'm-clipes' : 'm-shows';
            const grid = document.getElementById(prefix + '-grid');
            if (grid) grid.innerHTML = '<div class="col-span-2 py-8 text-center text-xs text-slate-500">Carregando...</div>';
            try {
                const res = await fetch('api.php?route=videos_list&type=' + encodeURIComponent(norm));
                const data = await res.json();
                if (data && data.success) {
                    st.loaded = true;
                    st.artists = Array.isArray(data.artists) ? data.artists : [];
                    st.videos = Array.isArray(data.videos) ? data.videos : [];
                }
            } catch (e) {}
            renderMobileVideos(norm);
        };

        window.openMobileVideoArtist = function(type, idx) {
            const norm = type === 'clips' ? 'clips' : 'shows';
            const st = window.mobileVideosState[norm];
            const art = st.artists[idx];
            if (!art) return;
            st.selectedArtist = art.name;
            renderMobileVideos(norm);
        };

        window.clearMobileVideoArtist = function(type) {
            const norm = type === 'clips' ? 'clips' : 'shows';
            window.mobileVideosState[norm].selectedArtist = '';
            renderMobileVideos(norm);
        };

        function renderMobileVideos(type) {
            const norm = type === 'clips' ? 'clips' : 'shows';
            const isClips = norm === 'clips';
            const prefix = isClips ? 'm-clipes' : 'm-shows';
            const st = window.mobileVideosState[norm];
            const grid = document.getElementById(prefix + '-grid');
            const stats = document.getElementById(prefix + '-stats');
            const bc = document.getElementById(prefix + '-breadcrumb');
            const bcName = document.getElementById(prefix + '-artist-name');
            if (stats) stats.textContent = `${st.artists.length} artista(s) • ${st.videos.length} ${isClips ? 'clipe(s)' : 'show(s)'}`;
            if (!grid) return;

            const uNameMobThumb = (typeof currentUser !== 'undefined' && currentUser && currentUser.username) ? currentUser.username : '';
            const buildMobPoster = (raw) => {
                let u = safeMobileVideoUrl(raw);
                if (u && u.startsWith('api.php?route=video_') && uNameMobThumb && !u.includes('admin_username=')) {
                    u += '&admin_username=' + encodeURIComponent(uNameMobThumb);
                }
                return u;
            };

            if (st.selectedArtist) {
                const art = st.artists.find(a => a.name === st.selectedArtist);
                const vids = art ? art.videos : [];
                st.renderedVideos = vids;
                if (bc) bc.classList.remove('hidden');
                if (bcName) bcName.textContent = st.selectedArtist;
                const mobPendingFrames = [];
                if (isClips) {
                    grid.className = 'grid grid-cols-1 gap-3 pb-6';
                    grid.innerHTML = vids.map((v, idx) => {
                        const p = buildMobPoster(v.poster);
                        const fb = buildMobPoster(v.fallback_poster || '');
                        const boxId = `m-vid-poster-${norm}-${idx}`;
                        if (!p && v.needs_auto_frame) mobPendingFrames.push({ type: norm, idx, boxId });
                        const disp = p || fb;
                        return `
                            <div onclick="openMobileVideoPlayer('${norm}', ${idx})" class="bg-slate-950/70 border border-slate-900 rounded-2xl overflow-hidden flex items-center gap-3 p-2.5 cursor-pointer">
                                <div id="${boxId}" class="w-24 aspect-video rounded-xl bg-slate-900 overflow-hidden shrink-0 flex items-center justify-center relative">
                                    ${disp ? `<img src="${escMobileHtml(disp)}" class="w-full h-full object-cover" loading="lazy" onerror="handleMobileAutoFrameError(this, '${norm}', ${idx}, '${boxId}')">` : `<i data-lucide="clapperboard" class="w-6 h-6 text-slate-600"></i>`}
                                    <span class="absolute bottom-1 right-1 px-1 py-0.5 bg-black/75 rounded text-[8px] font-mono text-white">${escMobileHtml(v.ext)}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-white line-clamp-2">${escMobileHtml(v.title)}</p>
                                    <p class="text-[10px] text-slate-400 truncate mt-0.5">${escMobileHtml(v.artist)}</p>
                                </div>
                            </div>
                        `;
                    }).join('') || '<div class="py-8 text-center text-xs text-slate-500">Nenhum vídeo nesta pasta.</div>';
                } else {
                    grid.className = 'grid grid-cols-2 gap-3 pb-6';
                    grid.innerHTML = vids.map((v, idx) => {
                        const p = buildMobPoster(v.poster);
                        const fb = buildMobPoster(v.fallback_poster || '');
                        const boxId = `m-vid-poster-${norm}-${idx}`;
                        if (!p && v.needs_auto_frame) mobPendingFrames.push({ type: norm, idx, boxId });
                        const disp = p || fb;
                        return `
                            <div onclick="openMobileVideoPlayer('${norm}', ${idx})" class="bg-slate-950/70 border border-slate-900 rounded-xl overflow-hidden flex flex-col cursor-pointer shadow-md">
                                <div id="${boxId}" class="w-full aspect-[5/7] bg-slate-900 overflow-hidden flex items-center justify-center relative">
                                    ${disp ? `<img src="${escMobileHtml(disp)}" class="w-full h-full object-cover object-center" loading="lazy" onerror="handleMobileAutoFrameError(this, '${norm}', ${idx}, '${boxId}')">` : `<div class="flex flex-col items-center justify-center gap-1.5"><i data-lucide="disc-3" class="w-8 h-8 text-slate-600"></i><span class="text-[8px] font-black uppercase tracking-[0.2em] text-slate-600">DVD</span></div>`}
                                    <div class="pointer-events-none absolute inset-y-0 left-0 w-2 bg-gradient-to-r from-black/55 via-white/15 to-transparent border-r border-white/10"></div>
                                    <span class="absolute top-1.5 right-1.5 px-1.5 py-0.5 bg-black/75 rounded text-[8px] font-mono text-white">${escMobileHtml(v.ext)}</span>
                                    ${Number(v.chapters_count) > 0 ? `<span class="absolute bottom-1.5 left-1.5 px-1.5 py-0.5 bg-violet-600/85 rounded text-[8px] font-bold text-white inline-flex items-center gap-0.5">${Number(v.chapters_count)} cap.</span>` : ''}
                                </div>
                                <div class="p-2.5 min-w-0 flex-1 flex flex-col justify-between">
                                    <p class="text-xs font-bold text-white line-clamp-2 leading-snug">${escMobileHtml(v.title)}</p>
                                    <p class="text-[10px] text-violet-400 truncate mt-1">${escMobileHtml(v.artist)}</p>
                                </div>
                            </div>
                        `;
                    }).join('') || '<div class="col-span-2 py-8 text-center text-xs text-slate-500">Nenhum show nesta pasta.</div>';
                }
                if (mobPendingFrames.length > 0 && typeof window.enqueueMobileAutoVideoFrames === 'function') {
                    window.enqueueMobileAutoVideoFrames(mobPendingFrames);
                }
            } else {
                if (bc) bc.classList.add('hidden');
                grid.className = 'grid grid-cols-2 gap-3 pb-6';
                grid.innerHTML = st.artists.map((a, idx) => {
                    const p = buildMobPoster(a.photo);
                    return `
                        <div onclick="openMobileVideoArtist('${norm}', ${idx})" class="bg-slate-950/70 border border-slate-900 rounded-2xl p-2.5 text-center space-y-2 cursor-pointer">
                            <div class="w-full aspect-square rounded-xl bg-slate-900 overflow-hidden flex items-center justify-center relative">
                                ${p ? `<img src="${escMobileHtml(p)}" class="w-full h-full object-cover" loading="lazy">` : `<i data-lucide="${isClips ? 'clapperboard' : 'tv'}" class="w-8 h-8 text-slate-600"></i>`}
                                <span class="absolute bottom-1.5 right-1.5 px-1.5 py-0.5 bg-black/80 rounded-md text-[9px] font-bold text-white">${Number(a.count || 0)}</span>
                            </div>
                            <p class="text-xs font-bold text-white truncate">${escMobileHtml(a.name)}</p>
                        </div>
                    `;
                }).join('') || `<div class="col-span-2 py-10 text-center text-xs text-slate-500">Nenhum vídeo encontrado em ${isClips ? 'PASTADECLIPS/ARTISTAS/CLIPES.EXT' : 'PASTADESHOWS/ARTISTAS/SHOW.EXT'}.</div>`;
            }
            lucide.createIcons();
        }

        window._mobileAutoFrameState = { queue: [], running: false, attempted: new Set() };
        window.handleMobileAutoFrameError = function(imgEl, type, idx, boxId) {
            if (!imgEl || imgEl.dataset.fbHandled === '1') return;
            imgEl.dataset.fbHandled = '1';
            const norm = type === 'clips' ? 'clips' : 'shows';
            const st = window.mobileVideosState && window.mobileVideosState[norm];
            const v = st && Array.isArray(st.renderedVideos) ? st.renderedVideos[idx] : null;
            const fb = v ? safeMobileVideoUrl(v.fallback_poster || '') : '';
            if (fb && imgEl.src !== fb) {
                imgEl.src = fb;
            } else {
                imgEl.style.display = 'none';
            }
            if (v && v.is_auto_frame) {
                window.enqueueMobileAutoVideoFrames([{ type: norm, idx, boxId }]);
            }
        };

        window.enqueueMobileAutoVideoFrames = function(tasks) {
            const mgr = window._mobileAutoFrameState;
            if (!Array.isArray(tasks) || tasks.length === 0) return;
            tasks.forEach(t => {
                const st = window.mobileVideosState && window.mobileVideosState[t.type];
                const v = st && Array.isArray(st.renderedVideos) ? st.renderedVideos[t.idx] : null;
                if (!v || !v.file) return;
                const k = t.type + '|' + v.file;
                if (mgr.attempted.has(k)) return;
                mgr.attempted.add(k);
                mgr.queue.push({ type: t.type, item: v, boxId: t.boxId });
            });
            if (mgr.running) return;
            mgr.running = true;

            const captureOne = (sUrl) => new Promise((resolve) => {
                const vid = document.createElement('video');
                vid.muted = true;
                vid.playsInline = true;
                vid.preload = 'metadata';
                let done = false;
                const finish = (r) => {
                    if (done) return;
                    done = true;
                    clearTimeout(tm);
                    try { vid.pause(); vid.removeAttribute('src'); vid.load(); } catch (e) {}
                    resolve(r);
                };
                const tm = setTimeout(() => finish(null), 10000);
                vid.onerror = () => finish(null);
                vid.onloadedmetadata = () => {
                    const d = Number(vid.duration);
                    const sec = (isFinite(d) && d > 0) ? (d >= 20 ? Math.min(Math.max(d * 0.18, 8), 90) : Math.max(0.3, d * 0.35)) : 5;
                    try { vid.currentTime = Math.min(sec, isFinite(d) && d > 1 ? d - 0.5 : sec); } catch (e) { finish(null); }
                };
                vid.onseeked = () => {
                    try {
                        const vw = vid.videoWidth || 0;
                        const vh = vid.videoHeight || 0;
                        if (vw < 32 || vh < 32) { finish(null); return; }
                        const sc = vw > 560 ? (560 / vw) : 1;
                        const c = document.createElement('canvas');
                        c.width = Math.max(64, Math.round(vw * sc));
                        c.height = Math.max(64, Math.round(vh * sc));
                        c.getContext('2d').drawImage(vid, 0, 0, c.width, c.height);
                        const dUrl = c.toDataURL('image/jpeg', 0.8);
                        finish(dUrl && dUrl.startsWith('data:image/') ? dUrl : null);
                    } catch (e) { finish(null); }
                };
                vid.src = sUrl;
            });

            (async function runMobQueue() {
                const uName = (typeof currentUser !== 'undefined' && currentUser && currentUser.username) ? currentUser.username : '';
                while (mgr.queue.length > 0) {
                    const job = mgr.queue.shift();
                    if (!job || !job.item || !job.item.stream_url) continue;
                    const box = document.getElementById(job.boxId);
                    if (!box) continue;
                    let sUrl = safeMobileVideoUrl(job.item.stream_url);
                    if (!sUrl) continue;
                    if (uName && !sUrl.includes('admin_username=')) sUrl += '&admin_username=' + encodeURIComponent(uName);
                    const dataUrl = await captureOne(sUrl);
                    if (!dataUrl) continue;
                    job.item.poster = dataUrl;
                    job.item.needs_auto_frame = false;
                    let img = box.querySelector('img');
                    if (img) {
                        img.style.display = '';
                        img.src = dataUrl;
                    } else {
                        img = document.createElement('img');
                        img.src = dataUrl;
                        img.className = 'w-full h-full object-cover object-center';
                        box.prepend(img);
                    }
                    try {
                        const saveUrl = 'api.php?route=video_auto_frame_save' + (uName ? '&admin_username=' + encodeURIComponent(uName) : '');
                        const res = await fetch(saveUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ type: job.type, file: job.item.file, image_data: dataUrl })
                        });
                        const saved = await res.json();
                        if (saved && saved.success && saved.cover_url) job.item.poster = saved.cover_url;
                    } catch (e) {}
                }
                mgr.running = false;
            })();
        };

        window.mobileVideoPlayerState = {
            sessionId: 0,
            type: 'shows',
            item: null,
            info: null,
            mode: 'direct',
            audioTrack: 0,
            seekOffset: 0,
            scrubbing: false,
            fallbackTried: false,
            chapters: [],
            chaptersLoaded: false,
            chaptersOpen: false,
            activeChapterIdx: -1
        };

        function formatMobileVideoClock(sec) {
            const total = Math.max(0, Math.floor(Number(sec) || 0));
            const h = Math.floor(total / 3600);
            const m = Math.floor((total % 3600) / 60);
            const s = total % 60;
            const pad = n => String(n).padStart(2, '0');
            return h > 0 ? `${h}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
        }

        function mobileBrowserSupportsAc3() {
            if (typeof window._mAc3Native === 'boolean') return window._mAc3Native;
            try {
                const v = document.createElement('video');
                const r1 = v.canPlayType('audio/mp4; codecs="ac-3"');
                const r2 = v.canPlayType('audio/mp4; codecs="ec-3"');
                window._mAc3Native = Boolean((r1 && r1 !== '') || (r2 && r2 !== ''));
            } catch (e) {
                window._mAc3Native = false;
            }
            return window._mAc3Native;
        }

        function attachMobileVideoStream(mode, audioTrack, startSec) {
            const st = window.mobileVideoPlayerState;
            const vEl = document.getElementById('mobile-video-el');
            const badge = document.getElementById('mobile-video-audio-badge');
            const trackSel = document.getElementById('mobile-video-audio-track');
            const seekWrap = document.getElementById('mobile-video-seek-wrap');
            const seekRange = document.getElementById('mobile-video-seek-range');
            const seekCur = document.getElementById('mobile-video-seek-cur');
            const seekDur = document.getElementById('mobile-video-seek-dur');
            if (!vEl || !st.item) return;

            st.mode = mode;
            st.audioTrack = audioTrack;
            st.seekOffset = startSec;

            const streamUrl = safeMobileVideoUrl(st.item.stream_url);
            if (!streamUrl) return;
            const uName = (typeof currentUser !== 'undefined' && currentUser && currentUser.username) ? currentUser.username : '';
            const params = [];
            if (uName) params.push('admin_username=' + encodeURIComponent(uName));
            const isTrans = mode === 'audio' || mode === 'full';
            if (isTrans) {
                params.push('transcode=' + encodeURIComponent(mode));
                if (audioTrack > 0) params.push('audio_track=' + encodeURIComponent(String(audioTrack)));
                if (startSec > 0.5) params.push('t=' + encodeURIComponent(String(Math.floor(startSec))));
            }
            vEl.src = params.length ? (streamUrl + '&' + params.join('&')) : streamUrl;

            const info = st.info;
            const tracks = (info && Array.isArray(info.audio_tracks)) ? info.audio_tracks : [];
            const curTrack = tracks[audioTrack] || tracks[0] || null;
            const cLbl = curTrack && curTrack.codec ? String(curTrack.codec).toUpperCase().replace('AC3', 'AC-3').replace('EAC3', 'E-AC-3') : '';
            const warnEl = document.getElementById('mobile-video-ac3-warning');

            const isDefaultAc3 = Boolean(info && (info.default_audio_is_ac3 || (curTrack && curTrack.is_strict_ac3)));

            if (warnEl) {
                if (!isTrans && info && isDefaultAc3 && !info.ffmpeg_available) {
                    warnEl.classList.remove('hidden');
                    warnEl.textContent = info.ffmpeg_reason || 'Áudio AC-3 detectado. Instale o FFmpeg no servidor PHP para ativar o som automaticamente.';
                } else {
                    warnEl.classList.add('hidden');
                }
            }

            if (badge) {
                if (isTrans) {
                    badge.classList.remove('hidden');
                    badge.className = 'px-2 py-0.5 rounded-md text-[10px] font-bold border bg-emerald-500/15 text-emerald-300 border-emerald-500/35';
                    badge.textContent = (cLbl ? `${cLbl} → AAC` : 'AC-3 → AAC') + ' (FFmpeg)';
                } else if (info && isDefaultAc3 && !info.ffmpeg_available) {
                    badge.classList.remove('hidden');
                    badge.className = 'px-2 py-0.5 rounded-md text-[10px] font-bold border bg-amber-500/15 text-amber-300 border-amber-500/35';
                    badge.textContent = `${cLbl || 'AC-3'} • Instale FFmpeg no servidor`;
                } else if (cLbl) {
                    badge.classList.remove('hidden');
                    badge.className = 'px-2 py-0.5 rounded-md text-[10px] font-bold border bg-slate-800 text-slate-300 border-slate-700';
                    badge.textContent = `Áudio ${cLbl} (Direto)`;
                } else if (info) {
                    badge.classList.remove('hidden');
                    badge.className = 'px-2 py-0.5 rounded-md text-[10px] font-bold border bg-slate-800 text-slate-300 border-slate-700';
                    badge.textContent = 'Stream Direto';
                } else {
                    badge.classList.add('hidden');
                }
            }

            if (trackSel) {
                if (tracks.length > 1 && info && info.ffmpeg_available) {
                    trackSel.innerHTML = tracks.map((tr, i) => {
                        const c = String(tr.codec || 'Áudio').toUpperCase().replace('AC3', 'AC-3').replace('EAC3', 'E-AC-3');
                        const lg = tr.language ? tr.language.toUpperCase() : '';
                        const ch = tr.channel_layout || (tr.channels ? `${tr.channels}ch` : '');
                        return `<option value="${i}" ${i === audioTrack ? 'selected' : ''}>${escMobileHtml([`Faixa ${i + 1}`, c, ch, lg].filter(Boolean).join(' • '))}</option>`;
                    }).join('');
                    trackSel.classList.remove('hidden');
                } else {
                    trackSel.classList.add('hidden');
                }
            }

            const dur = (info && Number(info.duration) > 0) ? Number(info.duration) : 0;
            if (seekWrap && seekRange && seekCur && seekDur) {
                if (isTrans && dur > 0) {
                    seekWrap.classList.remove('hidden');
                    seekRange.max = String(Math.floor(dur));
                    seekRange.value = String(Math.min(Math.floor(dur), Math.floor(startSec || 0)));
                    seekCur.textContent = formatMobileVideoClock(startSec || 0);
                    seekDur.textContent = formatMobileVideoClock(dur);
                } else {
                    seekWrap.classList.add('hidden');
                }
            }

            vEl.ontimeupdate = function() {
                const hasAc3Track = Boolean(st.info && (st.info.default_audio_is_ac3 || st.info.has_ac3));
                if (!isTrans && hasAc3Track && !st.silentAutoSwitched && !vEl.paused && !vEl.muted && vEl.currentTime >= 1.2) {
                    const noFx = (typeof vEl.mozHasAudio === 'boolean' && vEl.mozHasAudio === false);
                    const noWk = (typeof vEl.webkitAudioDecodedByteCount === 'number' && vEl.webkitAudioDecodedByteCount === 0);
                    if (noFx || noWk) {
                        st.silentAutoSwitched = true;
                        st.silentDetected = true;
                        if (st.info && st.info.ffmpeg_available) {
                            attachMobileVideoStream(st.info.needs_video_transcode ? 'full' : 'audio', st.audioTrack || 0, vEl.currentTime || 0);
                            return;
                        } else if (warnEl) {
                            warnEl.classList.remove('hidden');
                            warnEl.textContent = (st.info && st.info.ffmpeg_reason) || 'Áudio AC-3 detectado. Instale o FFmpeg no servidor PHP para ativar o som.';
                        }
                    }
                }
                if (st.type === 'shows') {
                    updateMobileActiveChapterHighlight();
                    updateMobileChapterSubtitleOverlay();
                } else if (st.type === 'clips') {
                    const clipCur = isTrans
                        ? ((st.seekOffset || 0) + (vEl.currentTime || 0))
                        : (vEl.currentTime || 0);
                    const clipDur = dur > 0
                        ? dur
                        : ((Number.isFinite(vEl.duration) && vEl.duration > 0) ? vEl.duration : 0);
                    if (!st.clipMtvIntroShown && clipCur >= 0.15 && clipCur < 15) {
                        st.clipMtvIntroShown = true;
                        showMobileMtvClipCard(st.item, false);
                    } else if (!st.clipMtvOutroShown && clipDur >= 30 && (clipDur - clipCur) <= 12 && (clipDur - clipCur) >= 3) {
                        st.clipMtvOutroShown = true;
                        showMobileMtvClipCard(st.item, true);
                    }
                }
                if (!isTrans || st.scrubbing || dur <= 0) return;
                const abs = Math.min(dur, (st.seekOffset || 0) + (vEl.currentTime || 0));
                if (seekRange) seekRange.value = String(Math.floor(abs));
                if (seekCur) seekCur.textContent = formatMobileVideoClock(abs);
            };
            vEl.onseeked = function() {
                if (st.type === 'shows') {
                    updateMobileActiveChapterHighlight();
                    updateMobileChapterSubtitleOverlay();
                }
            };
            vEl.onerror = function() {
                const isAc3OrTranscoding = st.mode === 'audio' || Boolean(st.info && (st.info.default_audio_is_ac3 || st.info.has_ac3));
                if (!st.fallbackTried && st.info && st.info.ffmpeg_available && st.mode !== 'full' && isAc3OrTranscoding) {
                    st.fallbackTried = true;
                    attachMobileVideoStream('full', st.audioTrack || 0, st.seekOffset || 0);
                }
            };

            vEl.load();
            vEl.play().catch(() => {});

            if (st.type === 'clips' && (!startSec || startSec < 1) && !st.clipMtvIntroShown) {
                const clipSession = st.sessionId;
                clearTimeout(window._mobVideoMtvClipIntroTimer);
                window._mobVideoMtvClipIntroTimer = setTimeout(() => {
                    const curSt = window.mobileVideoPlayerState;
                    if (!curSt || curSt.sessionId !== clipSession || curSt.type !== 'clips' || curSt.clipMtvIntroShown) return;
                    curSt.clipMtvIntroShown = true;
                    showMobileMtvClipCard(curSt.item, false);
                }, 550);
            }
        }

        window.previewMobileTranscodedSeek = function(val) {
            window.mobileVideoPlayerState.scrubbing = true;
            const cur = document.getElementById('mobile-video-seek-cur');
            if (cur) cur.textContent = formatMobileVideoClock(Number(val) || 0);
        };

        window.seekMobileTranscodedVideo = function(val) {
            const st = window.mobileVideoPlayerState;
            st.scrubbing = false;
            attachMobileVideoStream(st.mode === 'direct' ? 'audio' : st.mode, st.audioTrack || 0, Math.max(0, Number(val) || 0));
        };

        window.changeMobileVideoAudioTrack = function(idx) {
            const st = window.mobileVideoPlayerState;
            const vEl = document.getElementById('mobile-video-el');
            const cur = (st.mode === 'direct') ? (vEl ? vEl.currentTime || 0 : 0) : ((st.seekOffset || 0) + (vEl ? vEl.currentTime || 0 : 0));
            const nextTrack = Math.max(0, parseInt(idx, 10) || 0);
            const tracks = (st.info && Array.isArray(st.info.audio_tracks)) ? st.info.audio_tracks : [];
            const selTrack = tracks[nextTrack] || null;
            const selIsAc3 = Boolean(selTrack && selTrack.is_strict_ac3);
            if (nextTrack === 0 && !selIsAc3) {
                attachMobileVideoStream('direct', 0, 0);
                if (vEl && cur > 1) {
                    vEl.addEventListener('loadedmetadata', function onSeekMobDirect() {
                        vEl.removeEventListener('loadedmetadata', onSeekMobDirect);
                        try { vEl.currentTime = cur; } catch (e) {}
                    });
                }
                return;
            }
            const nextMode = (st.info && st.info.needs_video_transcode) ? 'full' : 'audio';
            attachMobileVideoStream(nextMode, nextTrack, cur);
        };

        window.openMobileVideoPlayer = async function(type, idx) {
            const norm = type === 'clips' ? 'clips' : 'shows';
            const item = (window.mobileVideosState[norm].renderedVideos || [])[idx];
            if (!item) return;
            // Pausar áudio se estiver tocando
            document.querySelectorAll('audio').forEach(a => { try { a.pause(); } catch (e) {} });
            const modal = document.getElementById('mobile-video-modal');
            const vEl = document.getElementById('mobile-video-el');
            const tEl = document.getElementById('mobile-video-title');
            const aEl = document.getElementById('mobile-video-artist');
            if (tEl) tEl.textContent = item.title || 'Vídeo';
            if (aEl) aEl.textContent = item.artist || '';

            const st = window.mobileVideoPlayerState;
            const mySession = (st.sessionId || 0) + 1;
            st.sessionId = mySession;
            st.type = norm;
            st.item = item;
            st.info = null;
            st.mode = 'direct';
            st.audioTrack = 0;
            st.seekOffset = 0;
            st.fallbackTried = false;
            st.silentAutoSwitched = false;
            st.silentDetected = false;
            st.chapters = [];
            st.chaptersLoaded = false;
            st.chaptersOpen = false;
            st.activeChapterIdx = -1;
            st.editingChapterIdx = -1;
            st.parsedChapterCues = [];
            st.hasChapterSubtitles = false;
            st.showSubtitle = '';
            st.showSubtitleFile = '';
            st.showSubtitleTargetFile = '';
            st.showSubtitleDir = '';
            st.parsedShowCues = [];
            st.hasShowSubtitle = false;
            st.hasAnySubtitles = false;
            if (typeof st.chapterSubtitlesEnabled !== 'boolean') st.chapterSubtitlesEnabled = true;
            st.lastSubtitleRendered = '';
            st.lastMtvChapterKey = '';
            st.clipMtvIntroShown = false;
            st.clipMtvOutroShown = false;
            if (typeof hideMobileMtvChapterCard === 'function') hideMobileMtvChapterCard();
            if (typeof window.toggleMobileShowSubtitleForm === 'function') window.toggleMobileShowSubtitleForm(false);
            updateMobileChapterSubtitlesUi();
            updateMobileChapterSubtitleOverlay();
            st.expanded = Boolean(st.expanded);
            st.aspectMode = st.aspectMode || 'contain';
            applyMobileVideoExpandedUi();
            applyMobileVideoAspectUi(false);

            const chBtn = document.getElementById('mobile-video-chapters-btn');
            const chPanel = document.getElementById('mobile-video-chapters-panel');
            const chForm = document.getElementById('mobile-video-ch-form');
            if (chForm) chForm.classList.add('hidden');
            setMobileChaptersStatus('', 'info');
            if (norm === 'shows') {
                if (chBtn) chBtn.classList.remove('hidden');
                if (chPanel) chPanel.classList.add('hidden');
                renderMobileVideoChapters();
                loadMobileShowChapters(item, mySession);
            } else {
                if (chBtn) chBtn.classList.add('hidden');
                if (chPanel) chPanel.classList.add('hidden');
            }

            if (vEl) { try { vEl.pause(); vEl.removeAttribute('src'); vEl.load(); } catch (e) {} }
            if (modal) modal.classList.remove('hidden');
            lucide.createIcons();

            let info = null;
            try {
                const uName = (typeof currentUser !== 'undefined' && currentUser && currentUser.username) ? currentUser.username : '';
                const infoUrl = 'api.php?route=video_info&type=' + encodeURIComponent(norm)
                    + '&file=' + encodeURIComponent(item.file || '')
                    + (uName ? '&admin_username=' + encodeURIComponent(uName) : '');
                const res = await fetch(infoUrl);
                const data = await res.json();
                if (data && data.success) info = data;
            } catch (e) {}

            if (window.mobileVideoPlayerState.sessionId !== mySession) return;
            st.info = info;

            // Por padrão usar sempre stream de áudio direto; só mudar para conversão FFmpeg se o áudio padrão for AC-3 / E-AC-3
            let mode = 'direct';
            if (info && info.ffmpeg_available && Boolean(info.default_audio_is_ac3)) {
                mode = info.needs_video_transcode ? 'full' : 'audio';
            }
            attachMobileVideoStream(mode, 0, 0);
        };

        window.closeMobileVideoPlayer = function() {
            const modal = document.getElementById('mobile-video-modal');
            const vEl = document.getElementById('mobile-video-el');
            if (document.fullscreenElement || document.webkitFullscreenElement) {
                try {
                    if (document.exitFullscreen) document.exitFullscreen().catch(() => {});
                    else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
                } catch (e) {}
            }
            if (window.mobileVideoPlayerState) {
                window.mobileVideoPlayerState.sessionId = (window.mobileVideoPlayerState.sessionId || 0) + 1;
                window.mobileVideoPlayerState.expanded = false;
            }
            if (modal) modal.classList.remove('mob-video-expanded');
            if (vEl) {
                try { vEl.ontimeupdate = null; vEl.onseeked = null; vEl.onerror = null; vEl.pause(); vEl.removeAttribute('src'); vEl.load(); } catch (e) {}
            }
            const mobSubOv = document.getElementById('mobile-video-chapter-subtitle-overlay');
            const mobSubTx = document.getElementById('mobile-video-chapter-subtitle-text');
            if (mobSubOv) mobSubOv.classList.add('hidden');
            if (mobSubTx) mobSubTx.textContent = '';
            if (typeof hideMobileMtvChapterCard === 'function') hideMobileMtvChapterCard();
            if (modal) modal.classList.add('hidden');
        };

        function applyMobileVideoExpandedUi() {
            const st = window.mobileVideoPlayerState;
            const isExp = Boolean(st && st.expanded);
            const modal = document.getElementById('mobile-video-modal');
            const btn = document.getElementById('mobile-video-expand-btn');
            const iconWrap = document.getElementById('mobile-video-expand-icon-wrap');
            if (modal) modal.classList.toggle('mob-video-expanded', isExp);
            if (btn) {
                btn.className = isExp
                    ? 'p-2 bg-sky-500/25 border border-sky-500/40 text-sky-200 rounded-xl cursor-pointer'
                    : 'p-2 bg-slate-900 border border-slate-700 text-slate-200 rounded-xl cursor-pointer';
            }
            if (iconWrap) iconWrap.innerHTML = `<i data-lucide="${isExp ? 'minimize-2' : 'maximize-2'}" class="w-4 h-4"></i>`;
            lucide.createIcons();
        }

        window.toggleMobileVideoExpanded = function() {
            const st = window.mobileVideoPlayerState;
            if (!st) return;
            st.expanded = !st.expanded;
            applyMobileVideoExpandedUi();
        };

        function applyMobileVideoAspectUi(showToast) {
            const st = window.mobileVideoPlayerState;
            const mode = (st && st.aspectMode) ? st.aspectMode : 'contain';
            const vEl = document.getElementById('mobile-video-el');
            const btn = document.getElementById('mobile-video-stretch-btn');
            const lbl = document.getElementById('mobile-video-stretch-label');
            const fsBtn = document.getElementById('mobile-video-fs-stretch-btn');
            const fsLbl = document.getElementById('mobile-video-fs-stretch-label');
            const toast = document.getElementById('mobile-video-mode-toast');

            if (vEl) {
                vEl.classList.remove('mob-video-contain', 'mob-video-stretch', 'mob-video-cover');
                if (mode === 'fill') vEl.classList.add('mob-video-stretch');
                else if (mode === 'cover') vEl.classList.add('mob-video-cover');
                else vEl.classList.add('mob-video-contain');
            }
            const shortLbl = mode === 'fill' ? 'Stretch' : (mode === 'cover' ? 'Zoom' : 'Original');
            const fullLbl = mode === 'fill' ? 'Modo: Stretch (Esticado)' : (mode === 'cover' ? 'Modo: Zoom (Preencher)' : 'Proporção: Original');
            if (lbl) lbl.textContent = shortLbl;
            if (btn) {
                btn.className = (mode !== 'contain')
                    ? 'px-2.5 py-1 rounded-lg bg-emerald-500/20 border border-emerald-500/40 text-emerald-200 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer'
                    : 'px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-700 text-slate-200 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer';
            }
            if (fsLbl) fsLbl.textContent = shortLbl;
            if (fsBtn) {
                fsBtn.className = (mode !== 'contain')
                    ? 'px-2.5 py-1.5 rounded-xl bg-emerald-600/85 text-white border border-emerald-300/40 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer shadow-lg'
                    : 'px-2.5 py-1.5 rounded-xl bg-black/75 text-white border border-white/20 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer shadow-lg';
            }
            if (showToast && toast) {
                toast.textContent = fullLbl;
                toast.classList.remove('hidden');
                clearTimeout(window._mobVideoModeToastTimer);
                window._mobVideoModeToastTimer = setTimeout(() => toast.classList.add('hidden'), 1600);
            }
        }

        window.cycleMobileVideoAspectMode = function() {
            const st = window.mobileVideoPlayerState;
            if (!st) return;
            const order = ['contain', 'fill', 'cover'];
            const cur = st.aspectMode || 'contain';
            st.aspectMode = order[(order.indexOf(cur) + 1) % order.length];
            applyMobileVideoAspectUi(true);
            wakeMobileVideoFsOverlay();
        };

        window.wakeMobileVideoFsOverlay = function() {
            const fsEl = document.fullscreenElement || document.webkitFullscreenElement;
            const stage = document.getElementById('mobile-video-stage');
            const overlay = document.getElementById('mobile-video-fs-overlay');
            if (!overlay || !stage || fsEl !== stage) return;
            overlay.classList.remove('hidden', 'opacity-0', 'pointer-events-none');
            clearTimeout(window._mobVideoFsHudTimer);
            window._mobVideoFsHudTimer = setTimeout(() => {
                const curFs = document.fullscreenElement || document.webkitFullscreenElement;
                if (curFs === stage) overlay.classList.add('opacity-0', 'pointer-events-none');
            }, 3000);
        };

        function syncMobileVideoFullscreenUi() {
            const fsEl = document.fullscreenElement || document.webkitFullscreenElement;
            const stage = document.getElementById('mobile-video-stage');
            const overlay = document.getElementById('mobile-video-fs-overlay');
            const isStageFs = Boolean(stage && fsEl === stage);
            if (overlay) {
                if (isStageFs) {
                    overlay.classList.remove('hidden', 'opacity-0', 'pointer-events-none');
                    wakeMobileVideoFsOverlay();
                } else {
                    clearTimeout(window._mobVideoFsHudTimer);
                    overlay.classList.add('hidden');
                    overlay.classList.remove('opacity-0', 'pointer-events-none');
                }
            }
            applyMobileVideoAspectUi(false);
        }

        window.toggleMobileVideoFullscreen = function() {
            const stage = document.getElementById('mobile-video-stage');
            const vEl = document.getElementById('mobile-video-el');
            if (!stage) return;
            const fsEl = document.fullscreenElement || document.webkitFullscreenElement;
            if (fsEl) {
                try {
                    if (document.exitFullscreen) document.exitFullscreen().catch(() => {});
                    else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
                } catch (e) {}
                return;
            }
            try {
                if (stage.requestFullscreen) {
                    stage.requestFullscreen().catch(() => {
                        if (vEl && vEl.requestFullscreen) vEl.requestFullscreen().catch(() => {});
                        else if (vEl && vEl.webkitEnterFullscreen) vEl.webkitEnterFullscreen();
                    });
                } else if (stage.webkitRequestFullscreen) {
                    stage.webkitRequestFullscreen();
                } else if (vEl && vEl.webkitEnterFullscreen) {
                    vEl.webkitEnterFullscreen();
                }
            } catch (e) {}
        };

        document.addEventListener('fullscreenchange', syncMobileVideoFullscreenUi);
        document.addEventListener('webkitfullscreenchange', syncMobileVideoFullscreenUi);

        function parseMobileChapterTime(raw) {
            const cleaned = String(raw || '').trim().replace(/^[\[\(\s]+|[\]\)\s]+$/g, '');
            if (!cleaned) return null;
            if (/^\d+(?:[.,]\d+)?$/.test(cleaned)) {
                const sec = parseFloat(cleaned.replace(',', '.'));
                return (Number.isFinite(sec) && sec >= 0 && sec <= 86400) ? Math.round(sec * 100) / 100 : null;
            }
            const parts = cleaned.split(':').map(p => p.trim());
            if (parts.length < 2 || parts.length > 3) return null;
            if (!parts.every((p, idx) => idx === parts.length - 1 ? /^\d+(?:[.,]\d+)?$/.test(p) : /^\d+$/.test(p))) return null;
            let total = 0;
            if (parts.length === 2) {
                const m = parseInt(parts[0], 10);
                const s = parseFloat(parts[1].replace(',', '.'));
                if (s >= 60 && m > 0) return null;
                total = (m * 60) + s;
            } else {
                const h = parseInt(parts[0], 10);
                const m = parseInt(parts[1], 10);
                const s = parseFloat(parts[2].replace(',', '.'));
                if (m >= 60 || s >= 60) return null;
                total = (h * 3600) + (m * 60) + s;
            }
            return (Number.isFinite(total) && total >= 0 && total <= 86400) ? Math.round(total * 100) / 100 : null;
        }

        function getMobileVideoPlaybackSeconds() {
            const st = window.mobileVideoPlayerState;
            const vEl = document.getElementById('mobile-video-el');
            if (!st || !vEl) return 0;
            if (st.mode === 'audio' || st.mode === 'full') {
                return Math.max(0, (st.seekOffset || 0) + (vEl.currentTime || 0));
            }
            return Math.max(0, vEl.currentTime || 0);
        }

        function setMobileChaptersStatus(msg, kind) {
            const box = document.getElementById('mobile-video-chapters-status');
            if (!box) return;
            if (!msg) { box.classList.add('hidden'); box.textContent = ''; return; }
            box.classList.remove('hidden');
            const cls = kind === 'error'
                ? 'bg-rose-500/10 text-rose-300 border-rose-500/30'
                : (kind === 'success' ? 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30' : 'bg-sky-500/10 text-sky-300 border-sky-500/30');
            box.className = 'mx-3 mt-2 px-2.5 py-1.5 rounded-lg text-[10px] font-semibold border shrink-0 ' + cls;
            box.textContent = msg;
        }

        window.toggleMobileVideoChapters = function() {
            const st = window.mobileVideoPlayerState;
            const panel = document.getElementById('mobile-video-chapters-panel');
            if (!st || st.type !== 'shows' || !panel) return;
            st.chaptersOpen = !st.chaptersOpen;
            panel.classList.toggle('hidden', !st.chaptersOpen);
            renderMobileVideoChapters();
        };

        async function loadMobileShowChapters(item, mySession) {
            const st = window.mobileVideoPlayerState;
            if (!item || !st || st.type !== 'shows') return;
            try {
                const uName = (typeof currentUser !== 'undefined' && currentUser && currentUser.username) ? currentUser.username : '';
                const url = 'api.php?route=video_chapters&type=shows&file=' + encodeURIComponent(item.file || '')
                    + (uName ? '&admin_username=' + encodeURIComponent(uName) : '');
                const res = await fetch(url);
                const data = await res.json();
                if (window.mobileVideoPlayerState.sessionId !== mySession) return;
                st.chapters = (data && data.success && Array.isArray(data.chapters)) ? data.chapters : [];
                st.chaptersLoaded = true;
                st.showSubtitle = (data && typeof data.show_subtitle === 'string') ? data.show_subtitle : '';
                st.showSubtitleFile = (data && typeof data.show_subtitle_file === 'string') ? data.show_subtitle_file : '';
                st.showSubtitleTargetFile = (data && typeof data.show_subtitle_target_file === 'string') ? data.show_subtitle_target_file : '';
                st.showSubtitleDir = (data && typeof data.show_subtitle_dir === 'string') ? data.show_subtitle_dir : '';
                st.hasShowSubtitle = Boolean(st.showSubtitle.trim());
                item.chapters_count = st.chapters.length;
                if (st.chapters.length > 0) {
                    st.chaptersOpen = true;
                    const panel = document.getElementById('mobile-video-chapters-panel');
                    if (panel) panel.classList.remove('hidden');
                }
                renderMobileVideoChapters();
                if (data && data.source === 'txt' && st.chapters.length > 0) {
                    const txtLabel = data.txt_file ? ` (${data.txt_file})` : '';
                    setMobileChaptersStatus(`Carregado do arquivo .txt${txtLabel}.`, 'info');
                    setTimeout(() => setMobileChaptersStatus('', 'info'), 3500);
                }
            } catch (e) {
                if (window.mobileVideoPlayerState.sessionId !== mySession) return;
                st.chapters = [];
                st.chaptersLoaded = true;
                st.showSubtitle = '';
                st.hasShowSubtitle = false;
                renderMobileVideoChapters();
            }
        }

        function hideMobileMtvChapterCard() {
            clearTimeout(window._mobVideoMtvClipIntroTimer);
            clearTimeout(window._mobVideoMtvHoldTimer);
            clearTimeout(window._mobVideoMtvHideTimer);
            const card = document.getElementById('mobile-video-mtv-card');
            if (!card) return;
            card.classList.remove('mtv-enter', 'mtv-exit');
            card.classList.add('hidden');
        }

        function triggerMobileMtvLowerThird(opts) {
            const card = document.getElementById('mobile-video-mtv-card');
            if (!card || !opts) return;

            const tagEl = document.getElementById('mobile-video-mtv-tag');
            const timeEl = document.getElementById('mobile-video-mtv-time');
            const artistEl = document.getElementById('mobile-video-mtv-artist');
            const titleEl = document.getElementById('mobile-video-mtv-title');
            const showEl = document.getElementById('mobile-video-mtv-show');

            const tagText = String(opts.tag || '').trim();
            const timeText = String(opts.time || '').trim();
            const artistText = String(opts.artist || '').trim();
            const titleText = String(opts.title || '').trim();
            const subText = String(opts.sub || '').trim();

            if (tagEl) tagEl.textContent = tagText;
            if (timeEl) {
                timeEl.textContent = timeText;
                timeEl.classList.toggle('hidden', !timeText);
            }
            if (artistEl) {
                artistEl.textContent = artistText;
                artistEl.classList.toggle('hidden', !artistText);
            }
            if (titleEl) titleEl.textContent = titleText ? `"${titleText}"` : '';
            if (showEl) {
                showEl.textContent = subText;
                showEl.classList.toggle('hidden', !subText || subText.toLowerCase() === titleText.toLowerCase() || subText.toLowerCase() === artistText.toLowerCase());
            }

            clearTimeout(window._mobVideoMtvHoldTimer);
            clearTimeout(window._mobVideoMtvHideTimer);
            card.classList.remove('hidden', 'mtv-enter', 'mtv-exit');
            void card.offsetWidth;
            card.classList.add('mtv-enter');

            window._mobVideoMtvHoldTimer = setTimeout(() => {
                card.classList.remove('mtv-enter');
                card.classList.add('mtv-exit');
                window._mobVideoMtvHideTimer = setTimeout(() => {
                    card.classList.remove('mtv-exit');
                    card.classList.add('hidden');
                }, 440);
            }, 6400);
        }

        function showMobileMtvChapterCard(ch, idx, forceReplay) {
            const st = window.mobileVideoPlayerState;
            if (!ch || !st || st.type !== 'shows') return;
            const item = st.item || {};
            const cardKey = `${st.sessionId || 0}:${idx}:${ch.title || ''}`;
            const nowMs = Date.now();
            if (!forceReplay && st.lastMtvChapterKey === cardKey && (nowMs - (st.lastMtvChapterAt || 0)) < 3500) {
                return;
            }
            st.lastMtvChapterKey = cardKey;
            st.lastMtvChapterAt = nowMs;

            const num = String(Math.max(0, Number(idx) || 0) + 1).padStart(2, '0');
            triggerMobileMtvLowerThird({
                tag: `CAP. ${num}`,
                time: formatMobileVideoClock(Number(ch.time_seconds) || 0),
                artist: String(item.artist || '').trim(),
                title: String(ch.title || `Capítulo ${num}`).trim(),
                sub: String(item.title || item.file_name || '').trim()
            });
        }

        function showMobileMtvClipCard(item, forceReplay) {
            const st = window.mobileVideoPlayerState;
            if (!item || !st || st.type !== 'clips') return;
            const clipTitle = String(item.title || item.file_name || 'Clipe').trim();
            const cardKey = `clip:${st.sessionId || 0}:${item.file || clipTitle}`;
            const nowMs = Date.now();
            if (!forceReplay && st.lastMtvChapterKey === cardKey && (nowMs - (st.lastMtvChapterAt || 0)) < 3500) {
                return;
            }
            st.lastMtvChapterKey = cardKey;
            st.lastMtvChapterAt = nowMs;

            const vEl = document.getElementById('mobile-video-el');
            const dur = (st.info && Number(st.info.duration) > 0)
                ? Number(st.info.duration)
                : ((vEl && Number.isFinite(vEl.duration) && vEl.duration > 0) ? vEl.duration : 0);
            const timeLabel = dur > 0 ? formatMobileVideoClock(dur) : String(item.ext || '').toUpperCase();

            triggerMobileMtvLowerThird({
                tag: 'CLIPE',
                time: timeLabel,
                artist: String(item.artist || '').trim(),
                title: clipTitle,
                sub: String(item.subfolder || '').trim()
            });
        }

        function updateMobileActiveChapterHighlight() {
            const st = window.mobileVideoPlayerState;
            if (!st || st.type !== 'shows') return;
            const list = Array.isArray(st.chapters) ? st.chapters : [];
            if (!list.length) { st.activeChapterIdx = -1; return; }
            const curSec = getMobileVideoPlaybackSeconds();
            let actIdx = -1;
            for (let i = 0; i < list.length; i++) {
                if (Number(list[i].time_seconds) <= curSec + 0.5) actIdx = i;
                else break;
            }
            if (actIdx === st.activeChapterIdx) return;
            st.activeChapterIdx = actIdx;
            const listEl = document.getElementById('mobile-video-chapters-list');
            if (listEl) {
                listEl.querySelectorAll('[data-mob-ch-idx]').forEach(row => {
                    const rIdx = parseInt(row.getAttribute('data-mob-ch-idx') || '-1', 10);
                    const isAct = rIdx === actIdx;
                    row.classList.toggle('bg-violet-500/20', isAct);
                    row.classList.toggle('border-violet-500/50', isAct);
                    row.classList.toggle('bg-slate-900/70', !isAct);
                    row.classList.toggle('border-slate-800/80', !isAct);
                });
            }
            if (actIdx >= 0 && list[actIdx]) {
                showMobileMtvChapterCard(list[actIdx], actIdx, false);
            }
        }

        function renderMobileVideoChapters() {
            const st = window.mobileVideoPlayerState;
            const listEl = document.getElementById('mobile-video-chapters-list');
            const countEl = document.getElementById('mobile-video-chapters-count');
            const addToggle = document.getElementById('mobile-video-ch-add-toggle');
            if (!st || st.type !== 'shows') return;
            const isAdmin = Boolean(typeof currentUser !== 'undefined' && currentUser && currentUser.role === 'admin');
            const list = Array.isArray(st.chapters) ? st.chapters : [];
            if (countEl) countEl.textContent = String(list.length);
            if (addToggle) addToggle.classList.toggle('hidden', !isAdmin);
            if (!listEl) return;
            if (!st.chaptersLoaded) {
                listEl.innerHTML = '<div class="py-5 text-center text-xs text-slate-500">Carregando capítulos...</div>';
                return;
            }
            if (!list.length) {
                listEl.innerHTML = `<div class="py-6 text-center text-xs text-slate-500">${isAdmin ? 'Nenhum capítulo ainda. Toque em <strong>+ Novo</strong> para adicionar.' : 'Nenhum capítulo cadastrado para este show.'}</div>`;
                rebuildMobileChapterSubtitleCache();
                updateMobileShowSubtitleBarUi();
                lucide.createIcons();
                updateMobileFsChaptersNavUi();
                updateMobileChapterSubtitleOverlay();
                return;
            }
            st.activeChapterIdx = -1;
            rebuildMobileChapterSubtitleCache();
            updateMobileShowSubtitleBarUi();
            listEl.innerHTML = list.map((ch, idx) => {
                const num = String(idx + 1).padStart(2, '0');
                const ts = formatMobileVideoClock(ch.time_seconds);
                const rawSub = String(ch.subtitle || '').trim();
                const hasSub = rawSub.length > 0;
                const subMeta = hasSub ? analyzeMobileChapterSubtitle(rawSub, Number(ch.time_seconds) || 0, null) : null;
                const subPreview = hasSub
                    ? (subMeta && subMeta.kind === 'plain' ? subMeta.preview : `Legenda sincronizada (${subMeta ? subMeta.count : 0} falas)`)
                    : '';
                return `
                    <div data-mob-ch-idx="${idx}" onclick="jumpMobileVideoChapter(${idx})" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border bg-slate-900/70 border-slate-800/80 cursor-pointer">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <span class="text-[10px] font-mono font-bold text-slate-500 w-5 shrink-0">${num}</span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-white truncate">${escMobileHtml(ch.title)}</p>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="text-[10px] font-mono text-violet-300">${escMobileHtml(ts)}</span>
                                    ${hasSub ? `<span class="px-1 py-0.5 rounded bg-sky-500/15 border border-sky-500/30 text-sky-300 text-[9px] font-black leading-none">CC</span>` : ''}
                                </div>
                                ${hasSub ? `<p class="text-[10px] text-slate-400 italic truncate mt-0.5">${escMobileHtml(subPreview)}</p>` : ''}
                            </div>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            ${hasSub ? `<button type="button" onclick="event.stopPropagation(); downloadMobileChapterSubtitleSrt(${idx})" class="p-1.5 rounded-lg bg-emerald-500/15 text-emerald-300 cursor-pointer" title="Baixar .SRT deste capítulo"><i data-lucide="download" class="w-3.5 h-3.5"></i></button>` : ''}
                            ${isAdmin ? `
                                <button type="button" onclick="event.stopPropagation(); openMobileChapterEdit(${idx}, true)" class="p-1.5 rounded-lg ${hasSub ? 'bg-sky-500/20 text-sky-300' : 'bg-slate-800 text-slate-300'} cursor-pointer" title="Legenda do capítulo"><i data-lucide="subtitles" class="w-3.5 h-3.5"></i></button>
                                <button type="button" onclick="event.stopPropagation(); openMobileChapterEdit(${idx}, false)" class="p-1.5 rounded-lg bg-slate-800 text-slate-300 cursor-pointer" title="Editar"><i data-lucide="pencil" class="w-3.5 h-3.5"></i></button>
                                <button type="button" onclick="event.stopPropagation(); deleteMobileVideoChapter(${idx})" class="p-1.5 rounded-lg bg-slate-800 text-rose-300 cursor-pointer" title="Remover"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
                            ` : `<i data-lucide="play" class="w-3.5 h-3.5 text-violet-400 shrink-0"></i>`}
                        </div>
                    </div>
                `;
            }).join('');
            lucide.createIcons();
            updateMobileFsChaptersNavUi();
            updateMobileActiveChapterHighlight();
            updateMobileChapterSubtitleOverlay();
        }

        function parseMobileSubTs(raw) {
            const clean = String(raw || '').trim().replace(',', '.');
            const m = clean.match(/^(?:(\d{1,2}):)?(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?$/);
            if (!m) return null;
            return (m[1] ? parseInt(m[1], 10) : 0) * 3600 + parseInt(m[2], 10) * 60 + parseInt(m[3], 10) + (m[4] ? parseInt(m[4].padEnd(3, '0'), 10) / 1000 : 0);
        }

        function cleanMobileSubText(text) {
            return String(text || '').replace(/<[^>]+>/g, '').replace(/\r\n?/g, '\n').split('\n').map(l => l.trim()).filter(Boolean).join('\n').trim();
        }

        function analyzeMobileChapterSubtitle(rawText, chapterStartSec, nextChapterStartSec) {
            const raw = String(rawText || '').replace(/^\uFEFF/, '').replace(/\r\n?/g, '\n').trim();
            if (!raw) return { kind: 'none', cues: [], preview: '', count: 0 };
            const chStart = Math.max(0, Number(chapterStartSec) || 0);
            const chEnd = (typeof nextChapterStartSec === 'number' && nextChapterStartSec > chStart) ? nextChapterStartSec : (chStart + 36000);

            if (raw.includes('-->')) {
                const cues = [];
                const lines = raw.split('\n');
                let i = 0;
                while (i < lines.length) {
                    const ln = lines[i].trim();
                    if (ln.includes('-->')) {
                        const m = ln.match(/((?:\d{1,2}:)?\d{1,2}:\d{2}(?:[.,]\d{1,3})?)\s*-->\s*((?:\d{1,2}:)?\d{1,2}:\d{2}(?:[.,]\d{1,3})?)/);
                        if (m) {
                            const s = parseMobileSubTs(m[1]);
                            const e = parseMobileSubTs(m[2]);
                            const tl = [];
                            i++;
                            while (i < lines.length && lines[i].trim() !== '') { tl.push(lines[i]); i++; }
                            const txt = cleanMobileSubText(tl.join('\n'));
                            if (s !== null && e !== null && e > s && txt) cues.push({ start: s, end: e, text: txt });
                            continue;
                        }
                    }
                    i++;
                }
                if (cues.length) {
                    cues.sort((a, b) => a.start - b.start);
                    const shift = chStart > 5 && cues[0].start < Math.max(0, chStart - 2);
                    const finalCues = shift ? cues.map(c => ({ start: c.start + chStart, end: c.end + chStart, text: c.text })) : cues;
                    return { kind: 'srt', cues: finalCues, preview: finalCues[0].text.replace(/\n/g, ' '), count: finalCues.length };
                }
            }

            const lrc = [];
            for (const line of raw.split('\n')) {
                const tags = [...line.matchAll(/\[(\d{1,2}:\d{2}(?:[.,]\d{1,3})?)\]/g)];
                if (!tags.length) continue;
                const txt = cleanMobileSubText(line.replace(/\[[^\]]+\]/g, ''));
                if (!txt) continue;
                for (const tg of tags) {
                    const tSec = parseMobileSubTs(tg[1]);
                    if (tSec !== null) lrc.push({ start: tSec, text: txt });
                }
            }
            if (lrc.length) {
                lrc.sort((a, b) => a.start - b.start);
                const shift = chStart > 5 && lrc[0].start < Math.max(0, chStart - 2);
                const cues = lrc.map((entry, idx) => {
                    const bs = entry.start + (shift ? chStart : 0);
                    const ns = (idx + 1 < lrc.length) ? (lrc[idx + 1].start + (shift ? chStart : 0)) : Math.min(chEnd, bs + 6);
                    return { start: bs, end: Math.max(bs + 1.5, Math.min(ns, bs + 12)), text: entry.text };
                });
                return { kind: 'lrc', cues, preview: cues[0].text.replace(/\n/g, ' '), count: cues.length };
            }

            const plain = cleanMobileSubText(raw);
            if (!plain) return { kind: 'none', cues: [], preview: '', count: 0 };
            return { kind: 'plain', cues: [{ start: chStart, end: chEnd, text: plain }], preview: plain.replace(/\n/g, ' '), count: 1 };
        }

        function rebuildMobileChapterSubtitleCache() {
            const st = window.mobileVideoPlayerState;
            if (!st) return;
            const list = (st.type === 'shows' && Array.isArray(st.chapters)) ? st.chapters : [];
            const allCues = [];
            let anySub = false;
            for (let i = 0; i < list.length; i++) {
                const rawSub = String(list[i].subtitle || '').trim();
                if (!rawSub) continue;
                anySub = true;
                const nextStart = (i + 1 < list.length) ? Number(list[i + 1].time_seconds) : null;
                const parsed = analyzeMobileChapterSubtitle(rawSub, Number(list[i].time_seconds) || 0, nextStart);
                for (const c of parsed.cues) allCues.push(c);
            }
            const rawShowSub = (st.type === 'shows' && typeof st.showSubtitle === 'string') ? st.showSubtitle.trim() : '';
            const showCues = [];
            if (rawShowSub) {
                const parsedShow = analyzeMobileChapterSubtitle(rawShowSub, 0, null);
                for (const c of parsedShow.cues) showCues.push(c);
            }
            st.parsedChapterCues = allCues;
            st.hasChapterSubtitles = anySub;
            st.parsedShowCues = showCues;
            st.hasShowSubtitle = showCues.length > 0;
            st.hasAnySubtitles = Boolean(st.hasShowSubtitle || st.hasChapterSubtitles);
            st.lastSubtitleRendered = '';
            updateMobileChapterSubtitlesUi();
        }

        function updateMobileChapterSubtitlesUi() {
            const st = window.mobileVideoPlayerState;
            const btn = document.getElementById('mobile-video-cc-btn');
            const lbl = document.getElementById('mobile-video-cc-label');
            const fsBtn = document.getElementById('mobile-video-fs-cc-btn');
            const fsLbl = document.getElementById('mobile-video-fs-cc-label');
            const dlBtn = document.getElementById('mobile-video-download-srt-btn');
            const hasSub = Boolean(st && st.type === 'shows' && st.hasAnySubtitles);
            const canDl = Boolean(hasSub || (st && st.type === 'clips' && st.item && st.item.subtitle));
            const on = Boolean(st && st.chapterSubtitlesEnabled !== false);
            if (btn) {
                btn.classList.toggle('hidden', !hasSub);
                if (hasSub) {
                    btn.className = on
                        ? 'px-2.5 py-1 rounded-lg bg-sky-500/20 border border-sky-500/40 text-sky-200 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer'
                        : 'px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-700 text-slate-400 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer';
                }
            }
            if (dlBtn) dlBtn.classList.toggle('hidden', !canDl);
            if (lbl) lbl.textContent = on ? 'CC ON' : 'CC OFF';
            if (fsBtn) {
                fsBtn.classList.toggle('hidden', !hasSub);
                if (hasSub) {
                    fsBtn.className = on
                        ? 'px-2.5 py-1.5 rounded-xl bg-sky-600/85 text-white border border-sky-300/40 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer shadow-lg'
                        : 'px-2.5 py-1.5 rounded-xl bg-black/75 text-slate-300 border border-white/20 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer shadow-lg';
                }
            }
            if (fsLbl) fsLbl.textContent = on ? 'CC ON' : 'CC OFF';
        }

        function updateMobileChapterSubtitleOverlay() {
            const st = window.mobileVideoPlayerState;
            const ov = document.getElementById('mobile-video-chapter-subtitle-overlay');
            const tx = document.getElementById('mobile-video-chapter-subtitle-text');
            if (!ov || !tx) return;
            if (!st || st.type !== 'shows' || !st.hasAnySubtitles || st.chapterSubtitlesEnabled === false) {
                if (st) st.lastSubtitleRendered = '';
                ov.classList.add('hidden');
                tx.textContent = '';
                return;
            }
            const curSec = getMobileVideoPlaybackSeconds();
            const active = [];
            const showCues = Array.isArray(st.parsedShowCues) ? st.parsedShowCues : [];
            const chCues = Array.isArray(st.parsedChapterCues) ? st.parsedChapterCues : [];
            for (let i = 0; i < showCues.length; i++) {
                if (curSec >= showCues[i].start - 0.1 && curSec < showCues[i].end) active.push(showCues[i].text);
            }
            if (!active.length) {
                for (let i = 0; i < chCues.length; i++) {
                    if (curSec >= chCues[i].start - 0.1 && curSec < chCues[i].end) active.push(chCues[i].text);
                }
            }
            const combined = active.join('\n').trim();
            if (combined === st.lastSubtitleRendered) return;
            st.lastSubtitleRendered = combined;
            if (combined) {
                tx.textContent = combined;
                ov.classList.remove('hidden');
            } else {
                tx.textContent = '';
                ov.classList.add('hidden');
            }
        }

        window.toggleMobileChapterSubtitles = function() {
            const st = window.mobileVideoPlayerState;
            if (!st || !st.hasAnySubtitles) return;
            st.chapterSubtitlesEnabled = (st.chapterSubtitlesEnabled === false);
            st.lastSubtitleRendered = '';
            updateMobileChapterSubtitlesUi();
            updateMobileChapterSubtitleOverlay();
            showMobileVideoToast(st.chapterSubtitlesEnabled ? 'Legendas: Ativadas' : 'Legendas: Desativadas');
            wakeMobileVideoFsOverlay();
        };

        function triggerMobileSrtDownload(url) {
            if (!url) return;
            const a = document.createElement('a');
            a.href = url;
            a.style.display = 'none';
            document.body.appendChild(a);
            a.click();
            setTimeout(() => { try { a.remove(); } catch (e) {} }, 1000);
        }

        window.downloadMobileFullShowSubtitle = function(sourceMode) {
            const st = window.mobileVideoPlayerState;
            if (!st || !st.item || !st.item.file) return;
            const uName = (typeof currentUser !== 'undefined' && currentUser && currentUser.username) ? currentUser.username : '';
            const url = 'api.php?route=video_subtitle_download&type=' + encodeURIComponent(st.type || 'shows')
                + '&file=' + encodeURIComponent(st.item.file)
                + '&source=' + encodeURIComponent(sourceMode || 'auto')
                + (uName ? '&admin_username=' + encodeURIComponent(uName) : '');
            triggerMobileSrtDownload(url);
            showMobileVideoToast('Baixando legenda .SRT...');
        };

        window.downloadMobileChapterSubtitleSrt = function(idx) {
            const st = window.mobileVideoPlayerState;
            const ch = (st && Array.isArray(st.chapters)) ? st.chapters[idx] : null;
            if (!st || !st.item || !st.item.file || !ch || !ch.title) return;
            const uName = (typeof currentUser !== 'undefined' && currentUser && currentUser.username) ? currentUser.username : '';
            const url = 'api.php?route=video_subtitle_download&type=shows&file=' + encodeURIComponent(st.item.file)
                + '&chapter=' + encodeURIComponent(ch.title)
                + (uName ? '&admin_username=' + encodeURIComponent(uName) : '');
            triggerMobileSrtDownload(url);
            showMobileVideoToast(`Baixando ${ch.title}.srt...`);
        };

        function updateMobileShowSubtitleBarUi() {
            const st = window.mobileVideoPlayerState;
            const bar = document.getElementById('mobile-show-subtitle-bar');
            const statusEl = document.getElementById('mobile-show-subtitle-status');
            const dlBtn = document.getElementById('mobile-show-subtitle-dl-btn');
            const editBtn = document.getElementById('mobile-show-subtitle-edit-btn');
            const editLbl = document.getElementById('mobile-show-subtitle-edit-label');
            const mergeBtn = document.getElementById('mobile-show-subtitle-merge-btn');
            const delBtn = document.getElementById('mobile-show-subtitle-delete-btn');
            if (!bar || !st) return;

            const isShow = st.type === 'shows';
            const isAdmin = Boolean(typeof currentUser !== 'undefined' && currentUser && currentUser.role === 'admin');
            const hasFull = Boolean(st.hasShowSubtitle);
            const hasChSub = Boolean(st.hasChapterSubtitles);
            const showBar = isShow && (isAdmin || hasFull || hasChSub);
            bar.classList.toggle('hidden', !showBar);
            if (!showBar) return;

            if (statusEl) {
                if (hasFull) {
                    const fn = st.showSubtitleFile || st.showSubtitleTargetFile || 'show.srt';
                    statusEl.textContent = `${fn} (${st.parsedShowCues.length} falas)`;
                    statusEl.className = 'text-[10px] font-bold text-emerald-300 truncate';
                } else if (hasChSub) {
                    statusEl.textContent = 'Show completo (dos capítulos)';
                    statusEl.className = 'text-[10px] font-bold text-sky-300 truncate';
                } else {
                    statusEl.textContent = 'Legenda do show inteiro';
                    statusEl.className = 'text-[10px] font-semibold text-slate-400 truncate';
                }
            }
            if (dlBtn) dlBtn.classList.toggle('hidden', !(hasFull || hasChSub));
            if (editBtn) editBtn.classList.toggle('hidden', !isAdmin);
            if (editLbl) editLbl.textContent = hasFull ? 'Editar .SRT' : '+ .SRT Show';
            if (mergeBtn) mergeBtn.classList.toggle('hidden', !hasChSub);
            if (delBtn) delBtn.classList.toggle('hidden', !hasFull);
        }

        window.toggleMobileShowSubtitleForm = function(forceOpen) {
            const form = document.getElementById('mobile-show-subtitle-form');
            const ta = document.getElementById('mobile-show-subtitle-input');
            const st = window.mobileVideoPlayerState;
            if (!form) return;
            const willOpen = typeof forceOpen === 'boolean' ? forceOpen : form.classList.contains('hidden');
            if (willOpen) {
                if (typeof currentUser === 'undefined' || !currentUser || currentUser.role !== 'admin') return;
                if (typeof window.closeMobileChapterForm === 'function') window.closeMobileChapterForm();
                if (ta && st) ta.value = String(st.showSubtitle || '');
                form.classList.remove('hidden');
                updateMobileShowSubtitleBarUi();
            } else {
                form.classList.add('hidden');
            }
        };

        window.handleMobileShowSubtitleFileSelect = function(fileInput) {
            const file = fileInput && fileInput.files && fileInput.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                setMobileChaptersStatus('Arquivo excede 2 MB.', 'error');
                fileInput.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function() {
                const ta = document.getElementById('mobile-show-subtitle-input');
                if (ta) {
                    ta.value = String(reader.result || '').replace(/^\uFEFF/, '');
                    setMobileChaptersStatus(`"${file.name}" carregado. Toque em Salvar .SRT.`, 'info');
                }
                fileInput.value = '';
            };
            reader.readAsText(file, 'UTF-8');
        };

        async function persistMobileFullShowSubtitle(action, subtitleText) {
            const st = window.mobileVideoPlayerState;
            if (!st || !st.item || !st.item.file) return;
            const uName = (typeof currentUser !== 'undefined' && currentUser && currentUser.username) ? currentUser.username : '';
            setMobileChaptersStatus('Salvando legenda do show...', 'info');
            try {
                const url = 'api.php?route=video_show_subtitle_save' + (uName ? '&admin_username=' + encodeURIComponent(uName) : '');
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        type: 'shows',
                        file: st.item.file,
                        action: action,
                        subtitle: subtitleText || ''
                    })
                });
                const data = await res.json();
                if (!res.ok || !data || !data.success) {
                    setMobileChaptersStatus((data && data.error) ? data.error : 'Erro ao salvar legenda do show.', 'error');
                    return;
                }
                st.showSubtitle = String(data.show_subtitle || '');
                st.showSubtitleFile = String(data.show_subtitle_file || '');
                if (data.show_subtitle_target_file) st.showSubtitleTargetFile = String(data.show_subtitle_target_file);
                if (data.show_subtitle_dir) st.showSubtitleDir = String(data.show_subtitle_dir);
                rebuildMobileChapterSubtitleCache();
                updateMobileShowSubtitleBarUi();
                updateMobileChapterSubtitleOverlay();
                toggleMobileShowSubtitleForm(false);
                setMobileChaptersStatus(data.deleted && !st.hasShowSubtitle ? 'Legenda do show removida.' : `Salvo: ${st.showSubtitleFile}`, 'success');
                setTimeout(() => setMobileChaptersStatus('', 'info'), 3500);
            } catch (e) {
                setMobileChaptersStatus('Falha ao salvar legenda do show.', 'error');
            }
        }

        window.saveMobileFullShowSubtitle = function() {
            const ta = document.getElementById('mobile-show-subtitle-input');
            const raw = ta ? ta.value.trim() : '';
            persistMobileFullShowSubtitle(raw ? 'save' : 'delete', raw);
        };

        window.mergeMobileChaptersIntoShowSubtitle = function() {
            persistMobileFullShowSubtitle('merge_chapters', '');
        };

        window.deleteMobileFullShowSubtitle = function() {
            persistMobileFullShowSubtitle('delete', '');
        };

        function getMobileActiveChapterIndex() {
            const st = window.mobileVideoPlayerState;
            if (!st || st.type !== 'shows') return -1;
            const list = Array.isArray(st.chapters) ? st.chapters : [];
            if (!list.length) return -1;
            const curSec = getMobileVideoPlaybackSeconds();
            let actIdx = -1;
            for (let i = 0; i < list.length; i++) {
                if (Number(list[i].time_seconds) <= curSec + 0.5) actIdx = i;
                else break;
            }
            return actIdx;
        }

        function updateMobileFsChaptersNavUi() {
            const nav = document.getElementById('mobile-video-fs-ch-nav');
            const st = window.mobileVideoPlayerState;
            if (!nav) return;
            const hasCh = Boolean(st && st.type === 'shows' && Array.isArray(st.chapters) && st.chapters.length > 0);
            nav.classList.toggle('hidden', !hasCh);
            nav.classList.toggle('inline-flex', hasCh);
        }

        function showMobileVideoToast(text) {
            const toast = document.getElementById('mobile-video-mode-toast');
            if (!toast) return;
            toast.textContent = text;
            toast.classList.remove('hidden');
            clearTimeout(window._mobVideoModeToastTimer);
            window._mobVideoModeToastTimer = setTimeout(() => toast.classList.add('hidden'), 1600);
        }

        window.jumpMobileVideoChapter = function(idx, opts) {
            const st = window.mobileVideoPlayerState;
            const vEl = document.getElementById('mobile-video-el');
            if (!st || st.type !== 'shows' || !vEl) return;
            const ch = (st.chapters || [])[idx];
            if (!ch) return;
            const targetSec = Math.max(0, Number(ch.time_seconds) || 0);
            if (st.mode === 'audio' || st.mode === 'full') {
                attachMobileVideoStream(st.mode, st.audioTrack || 0, targetSec);
            } else {
                const seekNow = () => {
                    try { vEl.currentTime = targetSec; vEl.play().catch(() => {}); updateMobileActiveChapterHighlight(); updateMobileChapterSubtitleOverlay(); } catch (e) {}
                };
                if (vEl.readyState >= 1) seekNow();
                else vEl.addEventListener('loadedmetadata', function onMobChMeta() {
                    vEl.removeEventListener('loadedmetadata', onMobChMeta);
                    seekNow();
                });
            }
            showMobileMtvChapterCard(ch, idx, true);
        };

        window.jumpMobileAdjacentChapter = function(delta) {
            const st = window.mobileVideoPlayerState;
            if (!st || st.type !== 'shows') return;
            const list = Array.isArray(st.chapters) ? st.chapters : [];
            if (!list.length) { showMobileVideoToast('Sem capítulos cadastrados'); return; }
            const curIdx = getMobileActiveChapterIndex();
            let targetIdx = curIdx;
            if (delta > 0) {
                if (curIdx >= list.length - 1) { showMobileVideoToast('Último capítulo'); return; }
                targetIdx = curIdx < 0 ? 0 : curIdx + 1;
            } else {
                if (curIdx <= 0) {
                    if (curIdx === 0 && getMobileVideoPlaybackSeconds() > Number(list[0].time_seconds) + 2) targetIdx = 0;
                    else { showMobileVideoToast('Primeiro capítulo'); return; }
                } else {
                    targetIdx = curIdx - 1;
                }
            }
            window.jumpMobileVideoChapter(targetIdx, { showToast: true });
            wakeMobileVideoFsOverlay();
        };

        window.closeMobileVideoContextMenu = function() {
            const menu = document.getElementById('mobile-video-context-menu');
            if (menu) menu.classList.add('hidden');
        };

        window.openMobileVideoContextMenu = function(ev) {
            if (!ev) return;
            ev.preventDefault();
            ev.stopPropagation();
            const stage = document.getElementById('mobile-video-stage');
            const menu = document.getElementById('mobile-video-context-menu');
            const st = window.mobileVideoPlayerState;
            if (!stage || !menu || !st) return;

            const isShow = st.type === 'shows';
            const list = (isShow && Array.isArray(st.chapters)) ? st.chapters : [];
            const curIdx = isShow ? getMobileActiveChapterIndex() : -1;
            const prevCh = curIdx > 0 ? list[curIdx - 1] : null;
            const nextCh = curIdx < list.length - 1 ? list[curIdx + 1] : null;
            const mode = st.aspectMode || 'contain';
            const modeLbl = mode === 'fill' ? 'Stretch' : (mode === 'cover' ? 'Zoom' : 'Original');

            let html = '';
            if (isShow) {
                html += `
                    <div class="px-3 py-2 border-b border-slate-800/80 bg-slate-950/90 flex items-center justify-between">
                        <span class="text-[10px] font-black uppercase tracking-wider text-violet-300">Capítulos</span>
                        <span class="text-[10px] font-mono text-slate-400">${list.length}</span>
                    </div>
                    <div class="p-1.5 grid grid-cols-2 gap-1.5 border-b border-slate-800/80">
                        <button type="button" ${prevCh ? `onclick="jumpMobileAdjacentChapter(-1); closeMobileVideoContextMenu();"` : 'disabled'} class="px-2 py-1.5 rounded-xl border text-left ${prevCh ? 'bg-slate-900 border-slate-700 text-white cursor-pointer' : 'bg-slate-950/60 border-slate-800 text-slate-600 cursor-not-allowed'}">
                            <div class="text-[10px] font-black uppercase ${prevCh ? 'text-violet-300' : 'text-slate-600'}">‹ Anterior</div>
                            <div class="text-[10px] truncate">${prevCh ? escMobileHtml(prevCh.title) : 'Início'}</div>
                        </button>
                        <button type="button" ${nextCh ? `onclick="jumpMobileAdjacentChapter(1); closeMobileVideoContextMenu();"` : 'disabled'} class="px-2 py-1.5 rounded-xl border text-right ${nextCh ? 'bg-slate-900 border-slate-700 text-white cursor-pointer' : 'bg-slate-950/60 border-slate-800 text-slate-600 cursor-not-allowed'}">
                            <div class="text-[10px] font-black uppercase ${nextCh ? 'text-violet-300' : 'text-slate-600'}">Próximo ›</div>
                            <div class="text-[10px] truncate">${nextCh ? escMobileHtml(nextCh.title) : 'Fim'}</div>
                        </button>
                    </div>
                `;
                if (list.length) {
                    html += `
                        <div class="max-h-40 overflow-y-auto p-1.5 space-y-0.5 border-b border-slate-800/80">
                            ${list.map((ch, idx) => `
                                <button type="button" onclick="jumpMobileVideoChapter(${idx}, { showToast: true }); closeMobileVideoContextMenu();" class="w-full px-2 py-1.5 rounded-lg flex items-center justify-between gap-2 text-left cursor-pointer ${idx === curIdx ? 'bg-violet-500/25 text-white' : 'text-slate-200 hover:bg-slate-800'}">
                                    <span class="text-[11px] font-semibold truncate">${String(idx + 1).padStart(2, '0')} • ${escMobileHtml(ch.title)}</span>
                                    <span class="text-[10px] font-mono text-violet-300 shrink-0">${escMobileHtml(formatMobileVideoClock(ch.time_seconds))}</span>
                                </button>
                            `).join('')}
                        </div>
                    `;
                }
            }
            html += `
                <div class="p-1.5 space-y-0.5">
                    ${(isShow && st.hasAnySubtitles) ? `
                        <button type="button" onclick="toggleMobileChapterSubtitles(); closeMobileVideoContextMenu();" class="w-full px-2.5 py-1.5 rounded-lg text-slate-200 hover:bg-slate-800 text-xs font-semibold flex items-center justify-between cursor-pointer">
                            <span>Legendas</span><span class="text-[10px] font-mono ${st.chapterSubtitlesEnabled !== false ? 'text-sky-300' : 'text-slate-500'}">${st.chapterSubtitlesEnabled !== false ? 'ON' : 'OFF'}</span>
                        </button>
                        <button type="button" onclick="downloadMobileFullShowSubtitle('auto'); closeMobileVideoContextMenu();" class="w-full px-2.5 py-1.5 rounded-lg text-emerald-300 hover:bg-slate-800 text-xs font-semibold text-left cursor-pointer" title="Baixar legenda do show inteiro (.SRT)">
                            Baixar Legenda (.SRT)
                        </button>
                    ` : ''}
                    <button type="button" onclick="cycleMobileVideoAspectMode(); closeMobileVideoContextMenu();" class="w-full px-2.5 py-1.5 rounded-lg text-slate-200 hover:bg-slate-800 text-xs font-semibold flex items-center justify-between cursor-pointer">
                        <span>Proporção</span><span class="text-[10px] font-mono text-emerald-300">${escMobileHtml(modeLbl)}</span>
                    </button>
                    <button type="button" onclick="toggleMobileVideoFullscreen(); closeMobileVideoContextMenu();" class="w-full px-2.5 py-1.5 rounded-lg text-slate-200 hover:bg-slate-800 text-xs font-semibold text-left cursor-pointer">
                        Alternar Tela Cheia
                    </button>
                </div>
            `;

            menu.innerHTML = html;
            menu.style.visibility = 'hidden';
            menu.classList.remove('hidden');
            const rect = stage.getBoundingClientRect();
            const mw = menu.offsetWidth || 256;
            const mh = menu.offsetHeight || 200;
            let left = ev.clientX - rect.left;
            let top = ev.clientY - rect.top;
            if (left + mw > rect.width - 6) left = Math.max(6, rect.width - mw - 6);
            if (top + mh > rect.height - 6) top = Math.max(6, rect.height - mh - 6);
            menu.style.left = Math.max(6, Math.round(left)) + 'px';
            menu.style.top = Math.max(6, Math.round(top)) + 'px';
            menu.style.visibility = 'visible';
        };

        document.addEventListener('click', function() { closeMobileVideoContextMenu(); });

        window.closeMobileChapterForm = function() {
            const form = document.getElementById('mobile-video-ch-form');
            if (form) form.classList.add('hidden');
            if (window.mobileVideoPlayerState) window.mobileVideoPlayerState.editingChapterIdx = -1;
        };

        window.toggleMobileChapterForm = function() {
            const form = document.getElementById('mobile-video-ch-form');
            const tIn = document.getElementById('mobile-ch-title-input');
            const tmIn = document.getElementById('mobile-ch-time-input');
            const sIn = document.getElementById('mobile-ch-subtitle-input');
            if (!form) return;
            const opening = form.classList.contains('hidden');
            form.classList.toggle('hidden', !opening);
            if (window.mobileVideoPlayerState) window.mobileVideoPlayerState.editingChapterIdx = -1;
            if (opening) {
                if (tIn) tIn.value = '';
                if (tmIn) tmIn.value = formatMobileVideoClock(getMobileVideoPlaybackSeconds());
                if (sIn) sIn.value = '';
                if (tIn) setTimeout(() => tIn.focus(), 40);
            }
        };

        window.openMobileChapterEdit = function(idx, focusSub) {
            const st = window.mobileVideoPlayerState;
            if (!st || !Array.isArray(st.chapters) || !st.chapters[idx]) return;
            const ch = st.chapters[idx];
            const form = document.getElementById('mobile-video-ch-form');
            const tIn = document.getElementById('mobile-ch-title-input');
            const tmIn = document.getElementById('mobile-ch-time-input');
            const sIn = document.getElementById('mobile-ch-subtitle-input');
            st.editingChapterIdx = idx;
            if (tIn) tIn.value = ch.title || '';
            if (tmIn) tmIn.value = formatMobileVideoClock(ch.time_seconds || 0);
            if (sIn) sIn.value = ch.subtitle || '';
            if (form) form.classList.remove('hidden');
            if (focusSub && sIn) setTimeout(() => sIn.focus(), 40);
            else if (tIn) setTimeout(() => tIn.focus(), 40);
        };

        window.clearMobileChapterSubtitleInput = function() {
            const sIn = document.getElementById('mobile-ch-subtitle-input');
            const fIn = document.getElementById('mobile-ch-subtitle-file-input');
            if (sIn) sIn.value = '';
            if (fIn) fIn.value = '';
        };

        window.handleMobileChapterSubtitleFileSelect = function(fileInput) {
            const file = fileInput && fileInput.files && fileInput.files[0];
            if (!file) return;
            if (file.size > 512 * 1024) {
                setMobileChaptersStatus('Arquivo muito grande (máx. 512 KB).', 'error');
                fileInput.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function() {
                const sIn = document.getElementById('mobile-ch-subtitle-input');
                if (sIn) {
                    sIn.value = String(reader.result || '').replace(/^\uFEFF/, '');
                    setMobileChaptersStatus(`"${file.name}" carregado. Toque em Salvar.`, 'info');
                }
                fileInput.value = '';
            };
            reader.onerror = function() {
                setMobileChaptersStatus('Erro ao ler arquivo de legenda.', 'error');
                fileInput.value = '';
            };
            reader.readAsText(file, 'UTF-8');
        };

        window.fillMobileCurrentChapterTime = function() {
            const tmIn = document.getElementById('mobile-ch-time-input');
            if (tmIn) tmIn.value = formatMobileVideoClock(getMobileVideoPlaybackSeconds());
        };

        async function persistMobileShowChapters(nextChapters, okMsg) {
            const st = window.mobileVideoPlayerState;
            if (!st || st.type !== 'shows' || !st.item) return false;
            setMobileChaptersStatus('Salvando...', 'info');
            try {
                const uName = (typeof currentUser !== 'undefined' && currentUser && currentUser.username) ? currentUser.username : '';
                const url = 'api.php?route=video_chapters_save' + (uName ? '&admin_username=' + encodeURIComponent(uName) : '');
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ type: 'shows', file: st.item.file, chapters: nextChapters })
                });
                const data = await res.json();
                if (!res.ok || !data || !data.success) {
                    setMobileChaptersStatus((data && data.error) || 'Erro ao salvar capítulos.', 'error');
                    return false;
                }
                st.chapters = Array.isArray(data.chapters) ? data.chapters : [];
                st.item.chapters_count = st.chapters.length;
                renderMobileVideoChapters();
                let finalMsg = okMsg || 'Salvo!';
                const details = [];
                if (data.txt_saved === true && data.txt_file) {
                    details.push(st.chapters.length === 0 && data.txt_deleted
                        ? `${data.txt_file} removido`
                        : `${data.txt_file}`);
                } else if (data.txt_saved === false) {
                    details.push('sem escrita para .txt');
                }
                const srtCount = Number(data.srt_saved_count || 0);
                if (srtCount > 0) {
                    const srtList = Array.isArray(data.srt_files) ? data.srt_files : [];
                    details.push(srtCount === 1 && srtList[0] ? `${srtList[0]}` : `${srtCount} .srt`);
                }
                if (details.length) {
                    finalMsg += ` (${details.join(' • ')})`;
                }
                setMobileChaptersStatus(finalMsg, 'success');
                setTimeout(() => setMobileChaptersStatus('', 'info'), 3800);
                return true;
            } catch (e) {
                setMobileChaptersStatus('Erro de comunicação.', 'error');
                return false;
            }
        }

        window.saveMobileVideoChapter = async function() {
            const st = window.mobileVideoPlayerState;
            const tIn = document.getElementById('mobile-ch-title-input');
            const tmIn = document.getElementById('mobile-ch-time-input');
            const sIn = document.getElementById('mobile-ch-subtitle-input');
            const title = (tIn ? tIn.value : '').trim();
            const sec = parseMobileChapterTime(tmIn ? tmIn.value : '');
            const subtitle = (sIn ? sIn.value : '').trim();
            if (!title) { setMobileChaptersStatus('Informe o nome do capítulo.', 'error'); return; }
            if (sec === null) { setMobileChaptersStatus('Tempo inválido (use MM:SS ou HH:MM:SS).', 'error'); return; }
            const next = (st.chapters || []).map(c => ({ title: c.title, time_seconds: Number(c.time_seconds) || 0, subtitle: String(c.subtitle || '') }));
            const editIdx = typeof st.editingChapterIdx === 'number' ? st.editingChapterIdx : -1;
            if (editIdx >= 0 && editIdx < next.length) {
                next[editIdx] = { title, time_seconds: sec, subtitle };
            } else {
                next.push({ title, time_seconds: sec, subtitle });
            }
            const ok = await persistMobileShowChapters(next, editIdx >= 0 ? 'Capítulo atualizado!' : 'Capítulo adicionado!');
            if (ok) {
                closeMobileChapterForm();
            }
        };

        window.deleteMobileVideoChapter = async function(idx) {
            const st = window.mobileVideoPlayerState;
            const next = (st.chapters || []).filter((_, i) => i !== idx).map(c => ({ title: c.title, time_seconds: Number(c.time_seconds) || 0, subtitle: String(c.subtitle || '') }));
            await persistMobileShowChapters(next, 'Capítulo removido.');
        };
    </script>


    <!-- TOAST CONTAINER -->
    <div id="toast-container" class="fixed bottom-24 left-1/2 -translate-x-1/2 z-[200] flex flex-col gap-2 pointer-events-none w-full max-w-[90%]"></div>

</body>
</html>
