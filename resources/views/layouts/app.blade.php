<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('app.brand_name')) — {{ __('app.platform_subtitle') }}</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        // European Luxury Logistics Palette (Deep Navy, Burgundy, Champagne Gold, Ivory, Slate)
                        navy: {
                            950: '#0B101B', // Deepest obsidian navy
                            900: '#0E1726', // Main canvas background
                            850: '#131F33', // Elevated card surface
                            800: '#17243A', // Deep Navy Blue (#17243A)
                            750: '#1D2D47', // Hover/elevated surface
                            700: '#263959', // Refined border
                            600: '#334B73', // Secondary border
                            500: '#456396',
                            400: '#6182B8',
                            300: '#8CA6D1',
                        },
                        // Alias forest & midnight to navy for complete green elimination
                        forest: {
                            950: '#0B101B',
                            900: '#0E1726',
                            850: '#131F33',
                            800: '#17243A',
                            750: '#1D2D47',
                            700: '#263959',
                            600: '#334B73',
                            500: '#456396',
                            400: '#6182B8',
                        },
                        midnight: {
                            950: '#0B101B',
                            900: '#0E1726',
                            850: '#131F33',
                            800: '#17243A',
                            750: '#1D2D47',
                            700: '#263959',
                        },
                        burgundy: {
                            950: '#1A0A0F',
                            900: '#2E121B',
                            800: '#4B1E2B',
                            700: '#702D40', // Burgundy Accent (#702D40)
                            600: '#8B384F',
                            500: '#A6435F',
                            400: '#C35977',
                            300: '#DD7C96',
                        },
                        gold: {
                            950: '#1F190D',
                            900: '#3B301A',
                            800: '#614F2A',
                            700: '#8F753E',
                            600: '#B59550',
                            500: '#D2B477', // Champagne Gold (#D2B477)
                            400: '#DFCA95',
                            300: '#EBDCB5',
                            200: '#F5ECD6',
                            100: '#FAF6EB',
                        },
                        brass: {
                            // Alias brass to Champagne Gold
                            950: '#1F190D',
                            900: '#3B301A',
                            800: '#614F2A',
                            700: '#8F753E',
                            600: '#B59550',
                            500: '#D2B477',
                            400: '#DFCA95',
                            300: '#EBDCB5',
                            200: '#F5ECD6',
                            100: '#FAF6EB',
                        },
                        ivory: {
                            50: '#FFFFFF',  // Soft White (#FFFFFF)
                            100: '#FAF8F4',
                            200: '#F3EFE7', // Ivory (#F3EFE7)
                            300: '#E4DDD0',
                            400: '#D2C7B4',
                        },
                        slate: {
                            950: '#0C1017',
                            900: '#141A24',
                            800: '#1F2735',
                            700: '#2D374A',
                            600: '#48566E',
                            500: '#778397', // Slate Gray (#778397)
                            400: '#96A1B2',
                            300: '#BAC2CF',
                            200: '#D8DDE6',
                            100: '#F0F3F7',
                        },
                        teal: {
                            // Remap teal to Luxury Sapphire Navy
                            950: '#0B101B',
                            900: '#0E1726',
                            800: '#17243A',
                            700: '#263959',
                            600: '#334B73',
                            500: '#456396',
                            400: '#6182B8',
                            300: '#8CA6D1',
                        },
                        radar: {
                            cyan: '#D2B477', // Champagne Gold
                            teal: '#263959', // Deep Navy
                            ocean: '#3B82F6', // Royal Navy Blue
                            gold: '#D2B477',
                            brass: '#D2B477',
                            burgundy: '#702D40',
                            ivory: '#F3EFE7',
                            emerald: '#D2B477',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'Segoe UI', 'Roboto', 'sans-serif'],
                        serif: ['Cinzel', 'Playfair Display', 'Georgia', 'serif'],
                        mono: ['JetBrains Mono', 'Menlo', 'Consolas', 'monospace'],
                    }
                }
            }
        }
    </script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">

    <!-- Leaflet & MarkerCluster CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Custom CSS for European Luxury Logistics aesthetic (Deep Navy, Burgundy, Champagne Gold, Ivory) -->
    <style>
        body {
            background-color: #0E1726;
            color: #F3EFE7;
            font-family: 'Inter', sans-serif;
        }

        /* Luxury glowing accents */
        .glow-gold {
            box-shadow: 0 0 20px rgba(210, 180, 119, 0.35);
        }
        .glow-burgundy {
            box-shadow: 0 0 20px rgba(112, 45, 64, 0.35);
        }
        .glow-navy {
            box-shadow: 0 0 20px rgba(23, 36, 58, 0.5);
        }
        .border-glow-gold {
            border-color: rgba(210, 180, 119, 0.45);
            box-shadow: inset 0 0 10px rgba(210, 180, 119, 0.12);
        }

        /* Radar scan animation */
        @keyframes pulse-dot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(1.3); }
        }
        .animate-radar-pulse {
            animation: pulse-dot 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #0E1726;
        }
        ::-webkit-scrollbar-thumb {
            background: #263959;
            border-radius: 3px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #D2B477;
        }

        /* Leaflet Dark Map Tile customization */
        .leaflet-container {
            background-color: #0B101B !important;
            font-family: 'Inter', sans-serif !important;
        }

        .leaflet-popup-content-wrapper {
            background: #131F33 !important;
            color: #F3EFE7 !important;
            border: 1px solid #D2B477 !important;
            border-radius: 12px !important;
            box-shadow: 0 15px 35px -5px rgba(0, 0, 0, 0.85), 0 0 20px rgba(210, 180, 119, 0.2) !important;
        }
        .leaflet-popup-tip {
            background: #131F33 !important;
        }

        /* Marker cluster customization */
        .marker-cluster-small, .marker-cluster-medium, .marker-cluster-large {
            background-color: rgba(210, 180, 119, 0.25) !important;
        }
        .marker-cluster-small div, .marker-cluster-medium div, .marker-cluster-large div {
            background-color: #D2B477 !important;
            color: #0E1726 !important;
            font-weight: 800 !important;
            font-size: 12px !important;
        }

        /* Custom European Luxury Scrollbars */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #0E1726;
        }
        ::-webkit-scrollbar-thumb {
            background: #263959;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #D2B477;
        }
        aside::-webkit-scrollbar {
            width: 4px;
        }
        aside::-webkit-scrollbar-track {
            background: transparent;
        }
        aside::-webkit-scrollbar-thumb {
            background: #263959;
            border-radius: 9999px;
        }
        aside::-webkit-scrollbar-thumb:hover {
            background: #D2B477;
        }
    </style>
    @stack('styles')
</head>
<body class="bg-navy-900 text-ivory-50 min-h-screen md:h-screen md:overflow-hidden flex flex-col selection:bg-brass-500 selection:text-charcoal-950">

    <!-- Top Navigation Header -->
    <header class="bg-navy-850/95 backdrop-blur-md border-b border-navy-700/80 sticky top-0 z-40 px-3 sm:px-4 lg:px-6 py-2 sm:py-2.5 shrink-0">
        <div class="flex items-center justify-between gap-2 sm:gap-4">
            
            <!-- Left Branding & Mobile Hamburger Toggle -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Hamburger Menu Button (Mobile Only) -->
                <button type="button" 
                        onclick="toggleMobileMenu()" 
                        id="hamburger-btn"
                        class="md:hidden p-2 rounded-xl bg-navy-800 border border-navy-700 hover:border-gold-500/50 text-gold-400 hover:text-gold-300 transition shadow-sm focus:outline-none focus:ring-2 focus:ring-gold-500/40"
                        aria-label="Toggle Mobile Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>

                <!-- Brand Monogram & Wordmark -->
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 sm:gap-3 group">
                    <div class="relative w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-br from-[#17243A] via-[#1E2D47] to-[#702D40] p-[1.5px] shadow-lg shadow-black/50 group-hover:scale-105 transition-transform border border-gold-500/50 shrink-0">
                        <div class="w-full h-full rounded-[10px] bg-gradient-to-br from-[#131F33] to-[#0E1726] flex items-center justify-center">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-gold-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 2L3 21h18L12 2z" stroke="#D2B477" fill="rgba(210, 180, 119, 0.15)"/>
                                <path d="M7.5 14h9" stroke="#E0C795"/>
                                <circle cx="12" cy="9" r="1.5" fill="#E0C795"/>
                                <path d="M12 2v6" stroke="#D2B477" stroke-dasharray="1 1"/>
                            </svg>
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5 sm:gap-2">
                            <span class="text-base sm:text-lg font-serif font-bold tracking-wider text-ivory-50 uppercase whitespace-nowrap">
                                ALTRACE <span class="text-gold-500 font-sans font-light tracking-widest text-xs sm:text-sm">CARGO</span>
                            </span>
                            <span class="hidden sm:inline px-1.5 py-0.5 text-[9px] font-black tracking-widest uppercase rounded bg-gold-500/15 text-gold-300 border border-gold-500/30">CONTINENTAL</span>
                        </div>
                        <p class="text-[11px] text-ivory-200/80 font-medium tracking-tight hidden lg:block">{{ __('app.platform_subtitle') }}</p>
                    </div>
                </a>
            </div>

            <!-- Center Control Tower Status Badge -->
            <div class="hidden md:flex items-center gap-3 px-3 py-1.5 rounded-full bg-navy-800/80 border border-navy-700">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-gold-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-gold-500"></span>
                </span>
                <span class="text-xs font-semibold text-ivory-100 tracking-wide">{{ __('app.live_sync_active') }}</span>
                <span class="text-[11px] text-slate-500 font-mono">|</span>
                <span class="text-[11px] text-gold-300 font-mono font-medium">{{ date('H:i:s') }} UTC+7</span>
            </div>

            <!-- Right Controls: Language, Quick Demo Role Switcher, Auth -->
            <div class="flex items-center gap-2 sm:gap-3">

                <!-- Language Switcher: ID | EN (Desktop / Tablet) -->
                <div class="hidden sm:flex items-center bg-navy-800 rounded-lg p-0.5 border border-navy-700">
                    <a href="{{ route('set-locale', 'id') }}" 
                       class="px-2.5 py-1 text-xs font-bold rounded-md transition-all {{ app()->getLocale() === 'id' ? 'bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 text-navy-950 font-black shadow-sm' : 'text-slate-400 hover:text-white' }}">
                        ID
                    </a>
                    <a href="{{ route('set-locale', 'en') }}" 
                       class="px-2.5 py-1 text-xs font-bold rounded-md transition-all {{ app()->getLocale() === 'en' ? 'bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 text-navy-950 font-black shadow-sm' : 'text-slate-400 hover:text-white' }}">
                        EN
                    </a>
                </div>

                @auth
                    <!-- Notifications Dropdown Trigger -->
                    @php
                        $unreadCount = Auth::user()->notifications()->where('is_read', false)->count();
                    @endphp
                    <div class="relative" x-data="{ open: false }">
                        <button onclick="document.getElementById('notif-menu').classList.toggle('hidden'); document.getElementById('demo-menu')?.classList.add('hidden')" 
                                class="relative p-2 rounded-lg bg-navy-800 border border-navy-700 hover:border-slate-500 text-slate-300 hover:text-white transition"
                                title="Notifikasi Pengiriman">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                            @if($unreadCount > 0)
                                <span class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-gold-500 text-[10px] font-black text-navy-950 shadow">
                                    {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                                </span>
                            @endif
                        </button>

                        <!-- Notification Flyout -->
                        <div id="notif-menu" class="hidden absolute right-0 mt-2 w-72 sm:w-80 md:w-96 bg-navy-850 border border-navy-700 rounded-xl shadow-2xl z-50 p-3">
                            <div class="flex items-center justify-between pb-2 border-b border-navy-700">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-300">Notifikasi ({{ $unreadCount }} Baru)</h4>
                                @if($unreadCount > 0)
                                    <form action="{{ route('notifications.read-all') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-[11px] text-gold-400 hover:text-gold-300 hover:underline font-semibold">Tandai semua dibaca</button>
                                    </form>
                                @endif
                            </div>
                            <div class="max-h-72 overflow-y-auto divide-y divide-navy-750 text-xs">
                                @forelse(Auth::user()->notifications()->limit(8)->get() as $n)
                                    <div class="py-2.5 px-2 hover:bg-navy-800/50 rounded-lg {{ $n->is_read ? 'opacity-60' : 'bg-navy-800/30' }}">
                                        <div class="flex justify-between items-start gap-2">
                                            @if($n->shipment_id)
                                                <a href="{{ route('shipments.show', $n->shipment_id) }}" class="font-semibold text-slate-100 hover:text-gold-300 transition">
                                                    {{ $n->title }}
                                                </a>
                                            @else
                                                <span class="font-semibold text-slate-100">{{ $n->title }}</span>
                                            @endif
                                            <span class="text-[10px] text-slate-400 whitespace-nowrap">{{ $n->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="text-slate-300 text-[11px] mt-0.5 leading-snug">{{ $n->message }}</p>
                                        @if(!$n->is_read)
                                            <form action="{{ route('notifications.read', $n->id) }}" method="POST" class="mt-1.5">
                                                @csrf
                                                <button type="submit" class="text-[10px] text-gold-400 hover:text-gold-300 font-semibold hover:underline">
                                                    ✓ Tandai dibaca
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-center py-4 text-slate-400 text-xs">Tidak ada notifikasi baru.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- Demo Role Switcher (Logs out and redirects to /login for re-authentication) -->
                    <div class="relative">
                        <button onclick="document.getElementById('demo-menu').classList.toggle('hidden'); document.getElementById('notif-menu')?.classList.add('hidden')" 
                                class="flex items-center gap-1.5 px-2 sm:px-2.5 py-1.5 rounded-lg bg-navy-800 border border-navy-700 hover:border-gold-500/50 text-xs font-medium text-slate-200 transition">
                            <span class="w-2 h-2 rounded-full 
                                @if(Auth::user()->isAdmin()) bg-burgundy-500 
                                @elseif(Auth::user()->isOperator()) bg-gold-400 
                                @else bg-slate-400 @endif">
                            </span>
                            <span class="font-mono text-[10px] sm:text-[11px] font-bold">{{ Auth::user()->role }}</span>
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <div id="demo-menu" class="hidden absolute right-0 mt-2 w-64 bg-navy-850 border border-navy-700 rounded-xl shadow-2xl z-50 p-2">
                            <div class="px-2 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 border-b border-navy-700">
                                {{ __('app.switch_account') }} (UAS Demo)
                            </div>
                            <div class="mt-1 space-y-1">
                                <form action="{{ route('auth.switch-account') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="role" value="ADMIN">
                                    <button type="submit" class="w-full text-left flex items-center justify-between p-2 rounded-lg hover:bg-navy-800 text-xs text-slate-200 transition">
                                        <div>
                                            <div class="font-bold text-burgundy-400">ADMIN</div>
                                            <div class="text-[11px] text-slate-400">Alexander Vance</div>
                                        </div>
                                        @if(Auth::user()->isAdmin()) <span class="text-gold-400 font-bold">✓</span> @endif
                                    </button>
                                </form>
                                <form action="{{ route('auth.switch-account') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="role" value="OPERATOR">
                                    <button type="submit" class="w-full text-left flex items-center justify-between p-2 rounded-lg hover:bg-navy-800 text-xs text-slate-200 transition">
                                        <div>
                                            <div class="font-bold text-gold-400">OPERATOR</div>
                                            <div class="text-[11px] text-slate-400">Budi Santoso</div>
                                        </div>
                                        @if(Auth::user()->isOperator()) <span class="text-gold-400 font-bold">✓</span> @endif
                                    </button>
                                </form>
                                <form action="{{ route('auth.switch-account') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="role" value="CUSTOMER">
                                    <button type="submit" class="w-full text-left flex items-center justify-between p-2 rounded-lg hover:bg-navy-800 text-xs text-slate-200 transition">
                                        <div>
                                            <div class="font-bold text-slate-300">CUSTOMER</div>
                                            <div class="text-[11px] text-slate-400">Sultan Iskandar</div>
                                        </div>
                                        @if(Auth::user()->isCustomer()) <span class="text-gold-400 font-bold">✓</span> @endif
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Logout Button (Desktop / Tablet) -->
                    <form action="{{ route('logout') }}" method="POST" class="hidden sm:inline">
                        @csrf
                        <button type="submit" 
                                class="px-3 py-1.5 rounded-lg bg-burgundy-950/80 hover:bg-burgundy-900 border border-burgundy-700/60 text-burgundy-300 text-xs font-semibold transition flex items-center gap-1.5"
                                title="{{ __('app.logout') }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            <span class="hidden md:inline">{{ __('app.logout') }}</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-1.5 sm:px-3.5 sm:py-1.5 rounded-lg bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 text-xs font-black transition shadow-md shadow-gold-500/20">
                        {{ __('app.login_admin') }}
                    </a>
                @endauth

            </div>
        </div>
    </header>

    <!-- Main Workspace Layout: Sidebar + Main Content -->
    <div class="flex-1 flex flex-col md:flex-row md:overflow-hidden min-h-0">

        <!-- Left Navigation Sidebar (Desktop / Tablet Landscape) -->
        <aside class="hidden md:flex md:w-64 bg-navy-850/95 border-r border-navy-700/60 p-4 flex-col justify-between shrink-0 md:h-full md:overflow-y-auto">
            <div class="space-y-6">

                <!-- Active User Badge (European Luxury Profile Card) -->
                @auth
                    <div class="p-3.5 rounded-xl bg-navy-800/80 border border-navy-700/80 shadow-md flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-gradient-to-tr from-navy-800 via-navy-750 to-burgundy-700 flex items-center justify-center font-serif font-bold text-ivory-50 shadow-md text-base border border-gold-500/40">
                            {{ substr(Auth::user()->name, 0, 1) }}
                        </div>
                        <div class="overflow-hidden">
                            <span class="text-[10px] font-extrabold uppercase tracking-widest text-gold-400 block">{{ __('app.active_account') }}</span>
                            <span class="text-sm font-bold text-ivory-50 truncate block">{{ Auth::user()->name }}</span>
                            <span class="inline-block mt-0.5 px-2 py-0.5 text-[9px] font-mono font-extrabold tracking-wider rounded uppercase
                                @if(Auth::user()->isAdmin()) bg-burgundy-700/80 text-burgundy-200 border border-burgundy-600/60
                                @elseif(Auth::user()->isOperator()) bg-gold-600/30 text-gold-300 border border-gold-500/50
                                @else bg-navy-750 text-slate-300 border border-navy-600 @endif">
                                {{ Auth::user()->role }}
                            </span>
                        </div>
                    </div>
                @endauth

                <!-- Navigation Menu Links (Strict Role-Based Scoping Slide 5) -->
                <nav class="space-y-1">
                    <a href="{{ route('dashboard') }}" 
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('dashboard') ? 'bg-gradient-to-r from-navy-800 to-navy-750 text-gold-300 font-bold shadow-lg shadow-black/40 border border-gold-500/40' : 'text-slate-400 hover:bg-navy-800 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('dashboard') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>
                            @if(Auth::check() && Auth::user()->isCustomer())
                                {{ __('app.nav_customer_dashboard') }}
                            @elseif(Auth::check() && Auth::user()->isOperator())
                                {{ __('app.nav_operator_dashboard') }}
                            @else
                                {{ __('app.nav_live_dashboard') }}
                            @endif
                        </span>
                    </a>

                    <!-- Tracking & Maps (Wajib PPT - Dedicated Menu) -->
                    <a href="{{ route('tracking.index') }}" 
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('tracking.*') ? 'bg-gradient-to-r from-navy-800 to-navy-750 text-gold-300 font-bold shadow-lg shadow-black/40 border border-gold-500/40' : 'text-slate-400 hover:bg-navy-800 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('tracking.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path>
                        </svg>
                        <div class="flex items-center justify-between w-full">
                            <span>{{ __('app.nav_tracking_maps') }}</span>
                            <span class="px-1.5 py-0.5 text-[9px] font-black uppercase rounded bg-gold-500/20 text-gold-300 border border-gold-500/40 font-mono">Radar</span>
                        </div>
                    </a>

                    <!-- Shipments Directory -->
                    <a href="{{ route('shipments.index') }}" 
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('shipments.*') && !request()->routeIs('shipments.create') ? 'bg-navy-750 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-400 hover:bg-navy-800 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('shipments.*') && !request()->routeIs('shipments.create') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"></path>
                        </svg>
                        <span>
                            @if(Auth::check() && Auth::user()->isCustomer())
                                {{ __('app.nav_customer_shipments') }}
                            @else
                                {{ __('app.nav_shipments') }}
                            @endif
                        </span>
                    </a>

                    <!-- Input Cargo (Operator & Admin Only) -->
                    @auth
                        @if(Auth::user()->canManageShipments())
                            <a href="{{ route('shipments.create') }}" 
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('shipments.create') ? 'bg-navy-750 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-400 hover:bg-navy-800 hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('shipments.create') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                </svg>
                                <span>{{ __('app.nav_input_cargo') }}</span>
                            </a>
                        @endif
                    @endauth

                    <!-- Exceptions & Risk -->
                    <a href="{{ route('exceptions.index') }}" 
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('exceptions.*') ? 'bg-navy-750 text-burgundy-400 border border-burgundy-500/30 font-bold' : 'text-slate-400 hover:bg-navy-800 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 text-burgundy-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <span>
                            @if(Auth::check() && Auth::user()->isCustomer())
                                {{ __('app.nav_customer_exceptions') }}
                            @else
                                {{ __('app.nav_exception_risk') }}
                            @endif
                        </span>
                    </a>

                    <!-- Operational Resources: Locations, Carriers, Reports (Operator & Admin Only) -->
                    @auth
                        @if(Auth::user()->canManageShipments())
                            <a href="{{ route('locations.index') }}" 
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('locations.*') ? 'bg-navy-750 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-400 hover:bg-navy-800 hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('locations.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <span>{{ __('app.nav_locations') }}</span>
                            </a>

                            <a href="{{ route('carriers.index') }}" 
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('carriers.*') ? 'bg-navy-750 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-400 hover:bg-navy-800 hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('carriers.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                                <span>{{ __('app.nav_carriers') }}</span>
                            </a>

                            <a href="{{ route('reports.index') }}" 
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('reports.*') ? 'bg-navy-750 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-400 hover:bg-navy-800 hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('reports.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                                <span>{{ __('app.nav_reports') }}</span>
                            </a>
                        @endif

                        <!-- Admin Exclusive: Users & Audit Logs -->
                        @if(Auth::user()->isAdmin())
                            <a href="{{ route('users.index') }}" 
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('users.*') ? 'bg-navy-750 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-400 hover:bg-navy-800 hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('users.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                                </svg>
                                <span>{{ __('app.nav_users') }}</span>
                            </a>

                            <a href="{{ route('audit.index') }}" 
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('audit.*') ? 'bg-navy-750 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-400 hover:bg-navy-800 hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('audit.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <span>{{ __('app.nav_audit_logs') }}</span>
                            </a>
                        @endif

                        <!-- Settings (All authenticated users: Admin has system configs, others have profile) -->
                        <a href="{{ route('settings.index') }}" 
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('settings.*') ? 'bg-navy-750 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-400 hover:bg-navy-800 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('settings.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <span>{{ __('app.nav_settings') }}</span>
                        </a>
                    @endauth

                    <a href="/api/documentation" target="_blank" 
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-400 hover:bg-navy-800 hover:text-gold-300 transition-all">
                        <svg class="w-4 h-4 shrink-0 text-gold-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path>
                        </svg>
                        <span>{{ __('app.nav_api_docs') }}</span>
                    </a>
                </nav>
            </div>

            <!-- Bottom Tech Specs & Attribution -->
            <div class="pt-4 border-t border-navy-700/60 text-[11px] text-slate-400 space-y-1">
                <div class="flex items-center justify-between font-mono">
                    <span>ENGINEERING STACK</span>
                    <span class="text-gold-400 font-bold">PHP 8.2 • L12</span>
                </div>
                <div class="text-[10px] text-slate-400 leading-tight">
                    © 2026 ALTRACE CARGO — Continental Logistics Control Tower.
                </div>
            </div>
        </aside>

        <!-- Mobile Navigation Slide-Over Drawer -->
        <div id="mobile-menu-drawer" class="fixed inset-0 z-50 hidden transition-all duration-300 md:hidden" role="dialog" aria-modal="true">
            <!-- Backdrop Overlay with Blur -->
            <div id="mobile-menu-backdrop" onclick="closeMobileMenu()" class="fixed inset-0 bg-navy-950/85 backdrop-blur-sm transition-opacity duration-300 opacity-0"></div>

            <!-- Slide-over Drawer Panel -->
            <div id="mobile-menu-panel" class="fixed inset-y-0 left-0 w-[85%] max-w-xs bg-navy-900 border-r border-navy-700 shadow-2xl flex flex-col justify-between overflow-y-auto transform -translate-x-full transition-transform duration-300 ease-out p-4 z-10">
                <div class="space-y-4">
                    <!-- Drawer Header: Brand + Close Button -->
                    <div class="flex items-center justify-between pb-3 border-b border-navy-750">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-[#17243A] via-[#1E2D47] to-[#702D40] p-[1.5px] border border-gold-500/50 flex items-center justify-center shrink-0">
                                <div class="w-full h-full rounded-[9px] bg-[#131F33] flex items-center justify-center">
                                    <svg class="w-4 h-4 text-gold-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M12 2L3 21h18L12 2z" stroke="#D2B477" fill="rgba(210, 180, 119, 0.2)"/>
                                        <path d="M7.5 14h9" stroke="#E0C795"/>
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <span class="text-sm font-serif font-bold tracking-wider text-ivory-50 uppercase block">
                                    ALTRACE <span class="text-gold-500 font-sans font-light tracking-widest text-xs">CARGO</span>
                                </span>
                                <span class="text-[9px] font-mono text-gold-400 tracking-wider">CONTINENTAL RADAR</span>
                            </div>
                        </div>

                        <!-- Close Button -->
                        <button type="button" onclick="closeMobileMenu()" class="p-1.5 rounded-lg bg-navy-800 hover:bg-navy-750 text-slate-400 hover:text-white transition border border-navy-700" aria-label="Tutup Menu">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Active User Profile Card in Drawer -->
                    @auth
                        <div class="p-3 rounded-xl bg-navy-850 border border-navy-750 shadow-md flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-tr from-navy-800 via-navy-750 to-burgundy-700 flex items-center justify-center font-serif font-bold text-ivory-50 text-sm border border-gold-500/40 shrink-0">
                                {{ substr(Auth::user()->name, 0, 1) }}
                            </div>
                            <div class="overflow-hidden">
                                <span class="text-[9px] font-extrabold uppercase tracking-widest text-gold-400 block">{{ __('app.active_account') }}</span>
                                <span class="text-xs font-bold text-ivory-50 truncate block">{{ Auth::user()->name }}</span>
                                <span class="inline-block mt-0.5 px-1.5 py-0.5 text-[8px] font-mono font-extrabold tracking-wider rounded uppercase
                                    @if(Auth::user()->isAdmin()) bg-burgundy-700/80 text-burgundy-200 border border-burgundy-600/60
                                    @elseif(Auth::user()->isOperator()) bg-gold-600/30 text-gold-300 border border-gold-500/50
                                    @else bg-navy-750 text-slate-300 border border-navy-600 @endif">
                                    {{ Auth::user()->role }}
                                </span>
                            </div>
                        </div>
                    @endauth

                    <!-- Drawer Navigation Menu Links (Strict Role-Based Scoping) -->
                    <nav class="space-y-1 text-xs">
                        <!-- Dashboard -->
                        <a href="{{ route('dashboard') }}" 
                           onclick="closeMobileMenu()"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold transition-all {{ request()->routeIs('dashboard') ? 'bg-navy-800 text-gold-300 border border-gold-500/40 shadow-md' : 'text-slate-300 hover:bg-navy-800 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('dashboard') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>
                                @if(Auth::check() && Auth::user()->isCustomer())
                                    {{ __('app.nav_customer_dashboard') }}
                                @elseif(Auth::check() && Auth::user()->isOperator())
                                    {{ __('app.nav_operator_dashboard') }}
                                @else
                                    {{ __('app.nav_live_dashboard') }}
                                @endif
                            </span>
                        </a>

                        <!-- Tracking & Maps -->
                        <a href="{{ route('tracking.index') }}" 
                           onclick="closeMobileMenu()"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold transition-all {{ request()->routeIs('tracking.*') ? 'bg-navy-800 text-gold-300 border border-gold-500/40 shadow-md' : 'text-slate-300 hover:bg-navy-800 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('tracking.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path>
                            </svg>
                            <div class="flex items-center justify-between w-full">
                                <span>{{ __('app.nav_tracking_maps') }}</span>
                                <span class="px-1.5 py-0.5 text-[8px] font-black uppercase rounded bg-gold-500/20 text-gold-300 border border-gold-500/40 font-mono">Radar</span>
                            </div>
                        </a>

                        <!-- Shipments Directory -->
                        <a href="{{ route('shipments.index') }}" 
                           onclick="closeMobileMenu()"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition-all {{ request()->routeIs('shipments.*') && !request()->routeIs('shipments.create') ? 'bg-navy-800 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-300 hover:bg-navy-800 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('shipments.*') && !request()->routeIs('shipments.create') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"></path>
                            </svg>
                            <span>
                                @if(Auth::check() && Auth::user()->isCustomer())
                                    {{ __('app.nav_customer_shipments') }}
                                @else
                                    {{ __('app.nav_shipments') }}
                                @endif
                            </span>
                        </a>

                        <!-- Input Cargo (Operator & Admin Only) -->
                        @auth
                            @if(Auth::user()->canManageShipments())
                                <a href="{{ route('shipments.create') }}" 
                                   onclick="closeMobileMenu()"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition-all {{ request()->routeIs('shipments.create') ? 'bg-navy-800 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-300 hover:bg-navy-800 hover:text-white' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('shipments.create') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                    </svg>
                                    <span>{{ __('app.nav_input_cargo') }}</span>
                                </a>
                            @endif
                        @endauth

                        <!-- Exceptions & Risk -->
                        <a href="{{ route('exceptions.index') }}" 
                           onclick="closeMobileMenu()"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition-all {{ request()->routeIs('exceptions.*') ? 'bg-navy-800 text-burgundy-400 border border-burgundy-500/30 font-bold' : 'text-slate-300 hover:bg-navy-800 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 text-burgundy-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                            <span>
                                @if(Auth::check() && Auth::user()->isCustomer())
                                    {{ __('app.nav_customer_exceptions') }}
                                @else
                                    {{ __('app.nav_exception_risk') }}
                                @endif
                            </span>
                        </a>

                        <!-- Operational Resources: Locations, Carriers, Reports (Operator & Admin Only) -->
                        @auth
                            @if(Auth::user()->canManageShipments())
                                <a href="{{ route('locations.index') }}" 
                                   onclick="closeMobileMenu()"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition-all {{ request()->routeIs('locations.*') ? 'bg-navy-800 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-300 hover:bg-navy-800 hover:text-white' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('locations.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    <span>{{ __('app.nav_locations') }}</span>
                                </a>

                                <a href="{{ route('carriers.index') }}" 
                                   onclick="closeMobileMenu()"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition-all {{ request()->routeIs('carriers.*') ? 'bg-navy-800 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-300 hover:bg-navy-800 hover:text-white' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('carriers.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                    </svg>
                                    <span>{{ __('app.nav_carriers') }}</span>
                                </a>

                                <a href="{{ route('reports.index') }}" 
                                   onclick="closeMobileMenu()"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition-all {{ request()->routeIs('reports.*') ? 'bg-navy-800 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-300 hover:bg-navy-800 hover:text-white' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('reports.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                    </svg>
                                    <span>{{ __('app.nav_reports') }}</span>
                                </a>
                            @endif

                            <!-- Admin Exclusive: Users & Audit Logs -->
                            @if(Auth::user()->isAdmin())
                                <a href="{{ route('users.index') }}" 
                                   onclick="closeMobileMenu()"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition-all {{ request()->routeIs('users.*') ? 'bg-navy-800 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-300 hover:bg-navy-800 hover:text-white' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('users.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                                    </svg>
                                    <span>{{ __('app.nav_users') }}</span>
                                </a>

                                <a href="{{ route('audit.index') }}" 
                                   onclick="closeMobileMenu()"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition-all {{ request()->routeIs('audit.*') ? 'bg-navy-800 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-300 hover:bg-navy-800 hover:text-white' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('audit.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                    <span>{{ __('app.nav_audit_logs') }}</span>
                                </a>
                            @endif

                            <!-- Settings -->
                            <a href="{{ route('settings.index') }}" 
                               onclick="closeMobileMenu()"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition-all {{ request()->routeIs('settings.*') ? 'bg-navy-800 text-gold-300 border border-gold-500/30 font-bold' : 'text-slate-300 hover:bg-navy-800 hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('settings.*') ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <span>{{ __('app.nav_settings') }}</span>
                            </a>
                        @endauth

                        <a href="/api/documentation" target="_blank" 
                           onclick="closeMobileMenu()"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold text-slate-300 hover:bg-navy-800 hover:text-gold-300 transition-all">
                            <svg class="w-4 h-4 shrink-0 text-gold-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path>
                            </svg>
                            <span>{{ __('app.nav_api_docs') }}</span>
                        </a>
                    </nav>

                    <!-- Role Switcher in Mobile Drawer (Logs out & redirects to /login) -->
                    @auth
                        <div class="pt-3 border-t border-navy-750 space-y-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 font-mono block">
                                {{ __('app.switch_account') }} (UAS Demo)
                            </span>
                            <div class="grid grid-cols-3 gap-1.5 text-[10px] font-mono font-bold">
                                <form action="{{ route('auth.switch-account') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="role" value="ADMIN">
                                    <button type="submit" class="w-full p-2 rounded-lg text-center border transition {{ Auth::user()->isAdmin() ? 'bg-burgundy-900/60 border-burgundy-500 text-burgundy-200' : 'bg-navy-800 border-navy-700 text-slate-400 hover:text-white' }}">
                                        ADMIN
                                    </button>
                                </form>
                                <form action="{{ route('auth.switch-account') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="role" value="OPERATOR">
                                    <button type="submit" class="w-full p-2 rounded-lg text-center border transition {{ Auth::user()->isOperator() ? 'bg-gold-600/20 border-gold-500 text-gold-300' : 'bg-navy-800 border-navy-700 text-slate-400 hover:text-white' }}">
                                        OPERATOR
                                    </button>
                                </form>
                                <form action="{{ route('auth.switch-account') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="role" value="CUSTOMER">
                                    <button type="submit" class="w-full p-2 rounded-lg text-center border transition {{ Auth::user()->isCustomer() ? 'bg-slate-700 border-slate-400 text-white' : 'bg-navy-800 border-navy-700 text-slate-400 hover:text-white' }}">
                                        CUSTOMER
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endauth
                </div>

                <!-- Mobile Drawer Footer (Language Switcher + Logout) -->
                <div class="pt-4 border-t border-navy-750 space-y-3">
                    <div class="flex items-center justify-between">
                        <!-- Language Selector -->
                        <div class="flex items-center bg-navy-800 rounded-lg p-0.5 border border-navy-700">
                            <a href="{{ route('set-locale', 'id') }}" class="px-2.5 py-1 text-xs font-bold rounded {{ app()->getLocale() === 'id' ? 'bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 text-navy-950 font-black' : 'text-slate-400' }}">ID</a>
                            <a href="{{ route('set-locale', 'en') }}" class="px-2.5 py-1 text-xs font-bold rounded {{ app()->getLocale() === 'en' ? 'bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 text-navy-950 font-black' : 'text-slate-400' }}">EN</a>
                        </div>

                        @auth
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-burgundy-950/80 hover:bg-burgundy-900 border border-burgundy-700/60 text-burgundy-300 text-xs font-semibold flex items-center gap-1.5 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                    </svg>
                                    <span>{{ __('app.logout') }}</span>
                                </button>
                            </form>
                        @endauth
                    </div>

                    <div class="text-[10px] text-slate-400 font-mono text-center">
                        © 2026 ALTRACE CARGO • Mobile Command
                    </div>
                </div>

            </div>
        </div>

        <!-- Main Content View Area -->
        <main class="flex-1 overflow-x-hidden md:overflow-y-auto p-4 lg:p-6 flex flex-col space-y-6">

            <!-- Flash Notifications Alert Bar -->
            @if(session('success'))
                <div class="p-3.5 rounded-xl bg-navy-800/90 border border-gold-500/50 text-ivory-100 text-xs font-medium flex items-center justify-between gap-3 shadow-lg shadow-black/40">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-gold-400 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-gold-400 hover:text-ivory-50 text-sm">✕</button>
                </div>
            @endif

            @if(session('error'))
                <div class="p-3.5 rounded-xl bg-burgundy-950/90 border border-burgundy-600/70 text-burgundy-200 text-xs font-medium flex items-center justify-between gap-3 shadow-lg shadow-black/40">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-burgundy-400 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-burgundy-400 hover:text-white text-sm">✕</button>
                </div>
            @endif

            @if($errors->any())
                <div class="p-3.5 rounded-xl bg-burgundy-950/80 border border-gold-500/50 text-gold-200 text-xs font-medium space-y-1 shadow-lg shadow-black/40">
                    <div class="font-bold text-gold-300">Periksa kembali data yang dimasukkan:</div>
                    <ul class="list-disc list-inside text-ivory-200">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Dynamic View Injected Here -->
            @yield('content')

        </main>
    </div>

    <!-- Leaflet & MarkerCluster JS Scripts -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>

    <!-- Mobile Menu Drawer Toggle Script -->
    <script>
        function openMobileMenu() {
            const drawer = document.getElementById('mobile-menu-drawer');
            const backdrop = document.getElementById('mobile-menu-backdrop');
            const panel = document.getElementById('mobile-menu-panel');
            if (!drawer) return;

            drawer.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            requestAnimationFrame(() => {
                backdrop.classList.remove('opacity-0');
                backdrop.classList.add('opacity-100');
                panel.classList.remove('-translate-x-full');
                panel.classList.add('translate-x-0');
            });
        }

        function closeMobileMenu() {
            const drawer = document.getElementById('mobile-menu-drawer');
            const backdrop = document.getElementById('mobile-menu-backdrop');
            const panel = document.getElementById('mobile-menu-panel');
            if (!drawer) return;

            backdrop.classList.remove('opacity-100');
            backdrop.classList.add('opacity-0');
            panel.classList.remove('translate-x-0');
            panel.classList.add('-translate-x-full');

            setTimeout(() => {
                drawer.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }, 300);
        }

        function toggleMobileMenu() {
            const drawer = document.getElementById('mobile-menu-drawer');
            if (!drawer) return;
            if (drawer.classList.contains('hidden')) {
                openMobileMenu();
            } else {
                closeMobileMenu();
            }
        }

        // Close on Escape key press
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeMobileMenu();
        });
    </script>

    @stack('scripts')
</body>
</html>
