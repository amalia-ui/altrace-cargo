<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Pelanggan — ALTRACE CARGO</title>
    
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
                        },
                        burgundy: {
                            950: '#1A0A0F',
                            700: '#702D40',
                            600: '#8B384F',
                            500: '#A6435F',
                        },
                        gold: {
                            600: '#B59550',
                            500: '#D2B477',
                            400: '#DFCA95',
                            300: '#EBDCB5',
                        },
                        ivory: {
                            50: '#FFFFFF',
                            100: '#FAF8F4',
                            200: '#F3EFE7',
                        },
                        slate: {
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
</head>
<body class="bg-navy-900 text-ivory-200 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full space-y-6">

        <div class="text-center space-y-2">
            <h1 class="text-2xl font-black text-ivory-50 font-serif tracking-wider uppercase">ALTRACE <span class="text-gold-500 font-sans font-light">CARGO</span></h1>
            <p class="text-xs text-gold-400/90 uppercase tracking-widest font-mono">Pendaftaran Portal Pelanggan (Customer Portal)</p>
        </div>

        <div class="bg-navy-850 p-6 sm:p-8 rounded-3xl border border-navy-700/80 shadow-2xl space-y-6">
            
            <form action="{{ route('register.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" required value="{{ old('name') }}" 
                           class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3.5 py-2 text-xs text-white outline-none focus:border-gold-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">Alamat Email *</label>
                    <input type="email" name="email" required value="{{ old('email') }}" 
                           class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3.5 py-2 text-xs text-white outline-none focus:border-gold-400 font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">Nama Perusahaan / Importir</label>
                    <input type="text" name="company_name" value="{{ old('company_name') }}" placeholder="Contoh: PT Global Forwarding"
                           class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3.5 py-2 text-xs text-white outline-none focus:border-gold-400">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Kata Sandi *</label>
                        <input type="password" name="password" required 
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white outline-none focus:border-gold-400 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Konfirmasi Sandi *</label>
                        <input type="password" name="password_confirmation" required 
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white outline-none focus:border-gold-400 font-mono">
                    </div>
                </div>

                <button type="submit" 
                        class="w-full py-3 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 font-black text-xs uppercase tracking-wider transition shadow-lg shadow-gold-500/20 border border-gold-400/50">
                    Daftar Sebagai Pelanggan
                </button>
            </form>

            <div class="text-center text-xs text-slate-400 pt-2 border-t border-navy-700">
                Sudah memiliki akun? <a href="{{ route('login') }}" class="text-gold-400 font-bold hover:underline">Masuk di sini</a>
            </div>

        </div>

    </div>

</body>
</html>