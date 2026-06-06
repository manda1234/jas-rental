<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Jas Rental</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Tailwind CDN (ganti dengan build jika sudah setup) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        playfair: ['"Playfair Display"', 'serif'],
                        inter: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        cream: {
                            50:  '#FDFAF6',
                            100: '#F8F5F0',
                            200: '#F0E9DE',
                            300: '#E8DED1',
                            400: '#E5DDD2',
                        },
                        gold: {
                            300: '#E8C97A',
                            400: '#D6B98C',
                            500: '#C4A46A',
                            600: '#A8864E',
                        },
                    }
                }
            }
        }
    </script>

    <style>
        body { font-family: 'Inter', sans-serif; }

        .bg-pattern {
            background-color: #F8F5F0;
            background-image:
                radial-gradient(ellipse at 20% 50%, rgba(214,185,140,0.15) 0%, transparent 50%),
                radial-gradient(ellipse at 80% 20%, rgba(214,185,140,0.10) 0%, transparent 40%),
                radial-gradient(ellipse at 60% 80%, rgba(232,222,209,0.20) 0%, transparent 40%);
        }

        .card-glass {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(229,221,210,0.8);
            box-shadow:
                0 4px 6px -1px rgba(43,43,43,0.04),
                0 20px 60px -10px rgba(43,43,43,0.10),
                0 0 0 1px rgba(255,255,255,0.5) inset;
        }

        .input-field {
            width: 100%;
            padding: 0.75rem 1rem;
            background: #FDFAF6;
            border: 1.5px solid #E5DDD2;
            border-radius: 0.75rem;
            font-size: 0.9rem;
            color: #2B2B2B;
            transition: all 0.2s ease;
            outline: none;
            font-family: 'Inter', sans-serif;
        }
        .input-field:focus {
            border-color: #D6B98C;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(214,185,140,0.15);
        }
        .input-field::placeholder { color: #B0A898; }

        .btn-primary {
            width: 100%;
            padding: 0.875rem;
            background: linear-gradient(135deg, #D6B98C 0%, #C4A46A 100%);
            color: white;
            border-radius: 0.75rem;
            font-weight: 600;
            font-size: 0.95rem;
            letter-spacing: 0.025em;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            box-shadow: 0 4px 15px rgba(196,164,106,0.35);
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #C4A46A 0%, #A8864E 100%);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(196,164,106,0.45);
        }
        .btn-primary:active { transform: translateY(0); }
        .btn-primary:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }

        .label {
            display: block;
            font-size: 0.8rem;
            font-weight: 500;
            color: #6B6B6B;
            margin-bottom: 0.4rem;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        .ornament {
            width: 48px;
            height: 2px;
            background: linear-gradient(90deg, transparent, #D6B98C, transparent);
            margin: 0 auto;
        }

        /* Alert */
        .alert-error {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            border-radius: 0.75rem;
            padding: 0.875rem 1rem;
            font-size: 0.875rem;
            color: #DC2626;
        }

        /* Role badge hint */
        .role-hint {
            background: rgba(214,185,140,0.12);
            border: 1px solid rgba(214,185,140,0.3);
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            font-size: 0.75rem;
            color: #8B6F47;
        }

        /* Decoration bars */
        .deco-bar {
            position: absolute;
            border-radius: 100px;
            background: linear-gradient(135deg, rgba(214,185,140,0.3), rgba(232,201,122,0.15));
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-8px) rotate(1deg); }
        }
        .float { animation: float 6s ease-in-out infinite; }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .fade-up { animation: fadeUp 0.5s ease forwards; }
        .fade-up-delay-1 { animation: fadeUp 0.5s ease 0.1s both; }
        .fade-up-delay-2 { animation: fadeUp 0.5s ease 0.2s both; }
        .fade-up-delay-3 { animation: fadeUp 0.5s ease 0.3s both; }
    </style>
</head>

<body class="bg-pattern min-h-screen flex items-center justify-center p-4" x-data="loginPage()">

    <!-- Decorative elements -->
    <div class="deco-bar float" style="width:180px;height:180px;top:8%;left:5%;opacity:0.5;border-radius:40% 60% 60% 40%;"></div>
    <div class="deco-bar float" style="width:120px;height:120px;bottom:15%;right:8%;opacity:0.4;border-radius:60% 40% 40% 60%;animation-delay:-3s"></div>
    <div class="deco-bar" style="width:60px;height:60px;top:30%;right:20%;opacity:0.25;border-radius:50%;"></div>

    <div class="w-full max-w-md relative z-10">

        <!-- Logo / Brand -->
        <div class="text-center mb-8 fade-up">
            <!-- Icon -->
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl mb-4 float"
                 style="background: linear-gradient(135deg, #D6B98C, #C4A46A); box-shadow: 0 8px 25px rgba(196,164,106,0.35);">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M7 21h10M12 21V3m0 0L8 7m4-4l4 4M4 12h16"/>
                </svg>
            </div>

            <h1 class="font-playfair text-3xl font-bold text-gray-800 mb-1">Jas Rental</h1>
            <div class="ornament mb-3"></div>
            <p class="text-sm text-gray-500 font-light tracking-wide">Premium Fashion Rental Management</p>
        </div>

        <!-- Card -->
        <div class="card-glass rounded-2xl p-8 fade-up-delay-1">

            <div class="text-center mb-6">
                <h2 class="font-playfair text-xl font-semibold text-gray-800">Selamat Datang</h2>
                <p class="text-sm text-gray-500 mt-1">Masuk ke akun Anda untuk melanjutkan</p>
            </div>

            <!-- Error / Success Alert -->
            @if ($errors->any())
            <div class="alert-error mb-5 fade-up">
                <div class="flex items-start gap-2">
                    <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <div>
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            @if (session('success'))
            <div class="mb-5 bg-green-50 border border-green-200 rounded-xl p-3.5 text-sm text-green-700 fade-up">
                {{ session('success') }}
            </div>
            @endif

            <!-- Form -->
            <form method="POST" action="{{ route('login.post') }}" @submit="loading = true">
                @csrf

                <!-- Email -->
                <div class="mb-4 fade-up-delay-2">
                    <label for="email" class="label">Email</label>
                    <div class="relative">
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="input-field pl-10"
                            placeholder="email@jasrental.com"
                            autocomplete="email"
                            required
                            autofocus
                        >
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                            <svg class="w-4 h-4" style="color:#D6B98C" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-5 fade-up-delay-2">
                    <label for="password" class="label">Password</label>
                    <div class="relative">
                        <input
                            :type="showPass ? 'text' : 'password'"
                            id="password"
                            name="password"
                            class="input-field pl-10 pr-10"
                            placeholder="••••••••"
                            autocomplete="current-password"
                            required
                        >
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                            <svg class="w-4 h-4" style="color:#D6B98C" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                        <button type="button" @click="showPass = !showPass"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors">
                            <svg x-show="!showPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg x-show="showPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Remember me -->
                <div class="flex items-center justify-between mb-6">
                    <label class="flex items-center gap-2 cursor-pointer group">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-gray-300 text-gold-500 focus:ring-gold-400 cursor-pointer">
                        <span class="text-sm text-gray-500 group-hover:text-gray-700 transition-colors">Ingat saya</span>
                    </label>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn-primary fade-up-delay-3" :disabled="loading">
                    <span x-show="!loading" class="flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                        </svg>
                        Masuk ke Dashboard
                    </span>
                    <span x-show="loading" class="flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        Memproses...
                    </span>
                </button>
            </form>
        </div>

        <!-- Dev hints (hapus di production) -->
        @if (app()->environment('local'))
        <div class="mt-4 fade-up-delay-3">
            <p class="text-center text-xs text-gray-400 mb-2">🔑 Akun Demo</p>
            <div class="grid grid-cols-3 gap-2">
                @foreach([
                    ['Super Admin', 'superadmin@jasrental.com', 'gold'],
                    ['Admin Toko',  'admin@jasrental.com',      'blue'],
                    ['Sales',       'sales@jasrental.com',      'green'],
                ] as [$label, $email, $color])
                <button type="button"
                    onclick="document.getElementById('email').value='{{ $email }}'; document.getElementById('password').value='password';"
                    class="role-hint text-center hover:opacity-80 transition-opacity cursor-pointer">
                    <div class="font-medium text-gray-700">{{ $label }}</div>
                    <div class="text-gray-400 truncate">{{ $email }}</div>
                </button>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Footer -->
        <p class="text-center text-xs text-gray-400 mt-6 fade-up-delay-3">
            &copy; {{ date('Y') }} Jas Rental · Premium Fashion Management
        </p>
    </div>

    <script>
        function loginPage() {
            return {
                showPass: false,
                loading: false,
            }
        }
    </script>
</body>
</html>
