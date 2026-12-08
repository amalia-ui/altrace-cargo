<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('app.login_admin') }} — ALTRACE CARGO European Continental Control Tower</title>
    
    <!-- Google Fonts & Tailwind CSS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        navy: {
                            950: '#0B101B',
                            900: '#0E1726',
                            850: '#131F33',
                            800: '#17243A',
                            750: '#1D2D47',
                            700: '#263959',
                            600: '#334B73',
                            500: '#456396',
                        },
                        burgundy: {
                            950: '#1A0A0F',
                            900: '#2E121B',
                            800: '#4B1E2B',
                            700: '#702D40',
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
                            500: '#D2B477',
                            400: '#DFCA95',
                            300: '#EBDCB5',
                            200: '#F5ECD6',
                        },
                        brass: {
                            500: '#D2B477',
                            400: '#DFCA95',
                            300: '#EBDCB5',
                        },
                        ivory: {
                            50: '#FFFFFF',
                            100: '#FAF8F4',
                            200: '#F3EFE7',
                            300: '#E4DDD0',
                        },
                        slate: {
                            900: '#141A24',
                            800: '#1F2735',
                            700: '#2D374A',
                            600: '#48566E',
                            500: '#778397',
                            400: '#96A1B2',
                            300: '#BAC2CF',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        serif: ['Cinzel', 'Georgia', 'serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        }
    </script>

    <style>
        body {
            background-color: #0E1726;
            font-family: 'Inter', sans-serif;
            color: #F3EFE7;
        }

        .shipping-grid {
            background-image: 
                radial-gradient(circle at 50% 50%, rgba(210, 180, 119, 0.08) 0%, transparent 60%),
                linear-gradient(rgba(38, 57, 89, 0.35) 1px, transparent 1px),
                linear-gradient(90deg, rgba(38, 57, 89, 0.35) 1px, transparent 1px);
            background-size: 100% 100%, 40px 40px, 40px 40px;
        }

        .glow-box-gold {
            box-shadow: 0 0 35px -5px rgba(210, 180, 119, 0.25), 0 25px 50px -12px rgba(0, 0, 0, 0.9);
        }
        .glow-input:focus {
            box-shadow: 0 0 15px rgba(210, 180, 119, 0.3);
        }
    </style>
</head>
<body class="bg-navy-900 text-ivory-200 min-h-screen flex items-center justify-center p-4 sm:p-6 py-8 sm:py-12 relative overflow-x-hidden overflow-y-auto shipping-grid selection:bg-gold-500 selection:text-navy-950">

    <!-- Global Shipping Route Vector Illustration Background Overlay -->
    <div class="absolute inset-0 pointer-events-none opacity-25 overflow-hidden flex items-center justify-center">
        <svg class="w-full h-full min-w-[1200px]" viewBox="0 0 1200 650" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M150 180 Q250 120 380 160 T600 220 T820 180 T1050 210" stroke="#D2B477" stroke-width="1.5" stroke-dasharray="4 6" opacity="0.6"/>
            <path d="M180 340 Q320 280 520 320 T780 380 T1020 340" stroke="#3B82F6" stroke-width="1.5" stroke-dasharray="6 8" opacity="0.5"/>
            <path d="M220 480 Q450 420 700 460 T980 430" stroke="#702D40" stroke-width="1.5" stroke-dasharray="8 8" opacity="0.45"/>
            <path d="M260 210 Q 520 60 760 260" stroke="#DFCA95" stroke-width="2" opacity="0.45"/>
            <path d="M520 320 Q 720 140 920 330" stroke="#60A5FA" stroke-width="2" stroke-dasharray="5 5" opacity="0.5"/>
            <circle cx="260" cy="210" r="4" fill="#D2B477"/>
            <circle cx="760" cy="260" r="5" fill="#702D40"/>
            <circle cx="520" cy="320" r="4" fill="#3B82F6"/>
            <circle cx="920" cy="330" r="5" fill="#DFCA95"/>
        </svg>
    </div>

    <!-- Main Container: Dual-Column Logistics Layout on Desktop -->
    <div class="relative z-10 w-full max-w-4xl mx-auto flex flex-col lg:flex-row items-stretch rounded-3xl bg-navy-850/95 backdrop-blur-2xl border border-gold-500/40 glow-box-gold overflow-hidden shadow-2xl my-auto">

        <!-- Left Column: European Logistics Radar Hero -->
        <div class="lg:w-5/12 p-6 sm:p-8 lg:p-10 bg-gradient-to-br from-navy-950 via-navy-900 to-navy-850 border-b lg:border-b-0 lg:border-r border-navy-700/80 flex flex-col justify-between relative">
            
            <!-- Brand Badge -->
            <div>
                <div class="flex items-center gap-3">
                    <div class="relative w-12 h-12 rounded-2xl bg-gradient-to-br from-[#17243A] via-[#1D2D47] to-[#702D40] p-[1.5px] shadow-xl shadow-black/60 border border-gold-500/60">
                        <div class="w-full h-full rounded-[14px] bg-gradient-to-br from-[#131F33] to-[#0E1726] flex items-center justify-center">
                            <svg class="w-6 h-6 text-gold-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 2L3 21h18L12 2z" stroke="#D2B477" fill="rgba(210, 180, 119, 0.15)"/>
                                <path d="M7.5 14h9" stroke="#EBDCB5"/>
                                <circle cx="12" cy="9" r="1.5" fill="#EBDCB5"/>
                                <path d="M12 2v6" stroke="#D2B477" stroke-dasharray="1 1"/>
                            </svg>
                        </div>
                    </div>
                    <div>
                        <span class="text-2xl font-serif font-bold tracking-wider text-ivory-50 uppercase block leading-none">ALTRACE <span class="text-gold-400 font-sans font-light tracking-widest text-base">CARGO</span></span>
                        <span class="text-[10px] font-mono font-bold tracking-widest text-gold-400 uppercase">Continental Control Tower</span>
                    </div>
                </div>

                <div class="mt-8 space-y-3">
                    <h2 class="text-xl sm:text-2xl font-serif font-bold text-ivory-50 leading-tight">
                        Continental & Maritime Logistics Visibility
                    </h2>
                    <p class="text-xs text-ivory-200/80 leading-relaxed font-sans">
                        {{ __('app.login_subtitle') }}
                    </p>
                </div>
            </div>

            <!-- Telemetry Indicator Badges -->
            <div class="mt-8 pt-6 border-t border-navy-700/80 space-y-3">
                <div class="flex items-center gap-2.5 text-xs text-ivory-100">
                    <span class="w-2.5 h-2.5 rounded-full bg-gold-400 shadow-sm shadow-gold-400 animate-pulse"></span>
                    <span class="font-mono font-medium">50 Hub Pelabuhan & Terminal Kontinental</span>
                </div>
                <div class="flex items-center gap-2.5 text-xs text-ivory-100">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-400 shadow-sm shadow-blue-400"></span>
                    <span class="font-mono font-medium">3 Koridor Multimoda (Laut • Udara • Darat)</span>
                </div>
                <div class="flex items-center gap-2.5 text-xs text-ivory-100">
                    <span class="w-2.5 h-2.5 rounded-full bg-burgundy-400 shadow-sm shadow-burgundy-400"></span>
                    <span class="font-mono font-medium">Sistem Peringatan Dini Cuaca Open-Meteo</span>
                </div>
            </div>

        </div>

        <!-- Right Column: Authentication Card -->
        <div class="lg:w-7/12 p-6 sm:p-8 lg:p-10 flex flex-col justify-between space-y-6">
            
            <!-- Card Header: Title & Language Switcher -->
            <div class="flex items-center justify-between border-b border-navy-700 pb-4">
                <div>
                    <h3 class="text-sm font-bold uppercase tracking-wider text-ivory-50 font-mono">
                        {{ __('app.login_admin') }}
                    </h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Otentikasi Kredensial Terenkripsi</p>
                </div>

                <!-- Language Selector Pill (ID | EN) -->
                <div class="flex items-center bg-navy-800 rounded-lg p-0.5 border border-navy-700 text-xs font-mono font-bold">
                    <a href="{{ route('set-locale', 'id') }}" 
                       class="px-3 py-1 rounded-md transition-all {{ app()->getLocale() === 'id' ? 'bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 text-navy-950 font-black shadow-sm' : 'text-slate-400 hover:text-white' }}">
                        ID
                    </a>
                    <a href="{{ route('set-locale', 'en') }}" 
                       class="px-3 py-1 rounded-md transition-all {{ app()->getLocale() === 'en' ? 'bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 text-navy-950 font-black shadow-sm' : 'text-slate-400 hover:text-white' }}">
                        EN
                    </a>
                </div>
            </div>

            <!-- Error Feedback Notifications -->
            @if(session('error'))
                <div class="p-3.5 rounded-xl bg-burgundy-950/90 border border-burgundy-600/70 text-burgundy-200 text-xs flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-burgundy-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="p-3.5 rounded-xl bg-burgundy-950/90 border border-burgundy-600/70 text-burgundy-200 text-xs space-y-1">
                    @foreach($errors->all() as $err)
                        <div class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-burgundy-400"></span>
                            <span>{{ $err }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            @if(session('success'))
                <div class="p-3.5 rounded-xl bg-navy-800/90 border border-gold-500/60 text-ivory-100 text-xs flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-gold-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Main Form -->
            <form action="{{ route('login.post') }}" method="POST" id="form-login" class="space-y-4">
                @csrf

                <!-- Email Input -->
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5 font-mono">
                        {{ __('app.login_email_label') }}
                    </label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-3 text-slate-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"></path>
                            </svg>
                        </span>
                        <input type="email" name="email" id="input-email" required 
                               value="{{ old('email', request('email', 'admin@cargotrace.com')) }}" 
                               placeholder="user@cargotrace.com"
                               class="w-full bg-navy-950 border border-navy-700 rounded-xl pl-10 pr-4 py-2.5 text-xs text-white outline-none focus:border-gold-400 glow-input font-mono transition">
                    </div>
                </div>

                <!-- Password Input with Show/Hide Toggle Button -->
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5 font-mono">
                        {{ __('app.login_password_label') }}
                    </label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-3 text-slate-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                        </span>
                        <input type="password" name="password" id="input-password" required 
                               value=""
                               placeholder="••••••••••••"
                               class="w-full bg-navy-950 border border-navy-700 rounded-xl pl-10 pr-11 py-2.5 text-xs text-white outline-none focus:border-gold-400 glow-input font-mono transition">
                        
                        <!-- Toggle Show/Hide Button -->
                        <button type="button" onclick="togglePasswordVisibility()" 
                                title="{{ __('app.login_show_password') }}"
                                class="absolute right-3 top-2.5 p-1 rounded-md text-slate-400 hover:text-gold-400 hover:bg-navy-800 transition">
                            <!-- Eye icon -->
                            <svg id="icon-eye" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            <!-- Eye-slash icon (hidden initially) -->
                            <svg id="icon-eye-slash" class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between text-xs text-slate-400 pt-1">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded bg-navy-950 border-navy-700 text-gold-500 focus:ring-0 focus:ring-offset-0">
                        <span class="hover:text-slate-200 transition">{{ __('app.login_remember_me') }}</span>
                    </label>
                </div>

                <!-- Submit Button with Loading State -->
                <button type="submit" id="btn-submit"
                        class="w-full py-3 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 font-black text-xs uppercase tracking-wider transition-all shadow-lg shadow-gold-500/20 border border-gold-400/50 flex items-center justify-center gap-2">
                    <span id="btn-text">{{ __('app.login_submit_btn') }}</span>
                    <svg id="btn-spinner" class="animate-spin h-4 w-4 text-navy-950 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </button>
            </form>

            <!-- 1-Click Quick Demo Login Switcher (for lecturers, reviewers, and testers) -->
            <div class="pt-4 border-t border-navy-700 space-y-2.5">
                <div class="flex items-center justify-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-gold-400 animate-ping"></span>
                    <span class="text-[10px] font-mono font-extrabold uppercase tracking-widest text-gold-300 text-center">
                        {{ __('app.login_quick_access') }}
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <button type="button" onclick="fillDemo('admin@cargotrace.com')" 
                            class="p-2.5 rounded-xl bg-navy-950 border border-burgundy-500/50 hover:bg-burgundy-950/40 text-center transition group">
                        <span class="block text-[11px] font-bold text-burgundy-300 font-mono group-hover:scale-105 transition-transform">ADMIN</span>
                        <span class="block text-[9px] text-slate-400 truncate">Alexander Vance</span>
                    </button>
                    <button type="button" onclick="fillDemo('operator@cargotrace.com')" 
                            class="p-2.5 rounded-xl bg-navy-950 border border-gold-500/50 hover:bg-gold-950/40 text-center transition group">
                        <span class="block text-[11px] font-bold text-gold-300 font-mono group-hover:scale-105 transition-transform">OPERATOR</span>
                        <span class="block text-[9px] text-slate-400 truncate">Budi Santoso</span>
                    </button>
                    <button type="button" onclick="fillDemo('sultan@cargotrace.com')" 
                            class="p-2.5 rounded-xl bg-navy-950 border border-slate-600 hover:bg-navy-800 text-center transition group">
                        <span class="block text-[11px] font-bold text-slate-300 font-mono group-hover:scale-105 transition-transform">CUSTOMER</span>
                        <span class="block text-[9px] text-slate-400 truncate">Sultan Iskandar</span>
                    </button>
                </div>
            </div>

            <!-- Footer Link -->
            <div class="text-center text-xs text-slate-400 pt-1">
                {{ __('app.login_no_account') }} 
                <a href="{{ route('register') }}" class="text-gold-400 font-bold hover:underline ml-1">
                    {{ __('app.login_register_link') }} →
                </a>
            </div>

        </div>

    </div>

    <!-- Client-side Scripts -->
    <script>
        function fillDemo(email) {
            document.getElementById('input-email').value = email;
            document.getElementById('input-password').value = 'password123';
        }

        function togglePasswordVisibility() {
            const passInput = document.getElementById('input-password');
            const eyeIcon = document.getElementById('icon-eye');
            const eyeSlashIcon = document.getElementById('icon-eye-slash');

            if (passInput.type === 'password') {
                passInput.type = 'text';
                eyeIcon.classList.add('hidden');
                eyeSlashIcon.classList.remove('hidden');
            } else {
                passInput.type = 'password';
                eyeIcon.classList.remove('hidden');
                eyeSlashIcon.classList.add('hidden');
            }
        }

        // Form submit loading state
        document.getElementById('form-login').addEventListener('submit', () => {
            const btn = document.getElementById('btn-submit');
            const text = document.getElementById('btn-text');
            const spinner = document.getElementById('btn-spinner');

            text.innerText = '{{ __("app.login_loading_btn") }}';
            spinner.classList.remove('hidden');
            btn.classList.add('opacity-80', 'cursor-not-allowed');
        });
    </script>
</body>
</html>