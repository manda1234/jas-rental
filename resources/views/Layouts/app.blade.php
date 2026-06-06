<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="{
          darkMode: {{ auth()->user()?->theme === 'dark' ? 'true' : 'false' }},
          sidebarOpen: window.innerWidth >= 1024,
          sidebarMobileOpen: false,
          notifOpen: false
      }"
      :class="{ 'dark': darkMode }">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'MaisonSewa Premium') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        :root {
            --bg-main: #F8F5F0;
            --card: #FFFFFF;
            --primary: #D6B98C;
            --primary-dark: #C4A478;
            --secondary: #E8DED1;
            --border: #E5DDD2;
            --text-dark: #2B2B2B;
            --text-soft: #6B6B6B;
            --gold: #C9A84C;
            --gold-light: #F0E4C4;
            --bg-navbar: rgba(248, 245, 240, 0.95);
            --bg-input: #FFFFFF;
            --bg-dropdown: #FFFFFF;
            --sidebar-w: 256px;
            --sidebar-w-collapsed: 64px;
        }

        .dark {
            --bg-main: #1A1612;
            --card: #252118;
            --secondary: #2A2318;
            --border: #3A3228;
            --text-dark: #E8DED1;
            --text-soft: #9A8F85;
            --gold-light: #3A2E1A;
            --bg-navbar: rgba(30, 26, 22, 0.95);
            --bg-input: #2A2318;
            --bg-dropdown: #252118;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-main);
            color: var(--text-dark);
            margin: 0;
            overflow-x: hidden;
        }

        .font-playfair { font-family: 'Playfair Display', serif; }

        /* ── Sidebar ── */
        .sidebar {
            background: linear-gradient(180deg, #2B2520 0%, #1A1612 100%);
            box-shadow: 4px 0 24px rgba(0,0,0,0.15);
            position: fixed;
            left: 0; top: 0; bottom: 0;
            z-index: 40;
            display: flex;
            flex-direction: column;
            transition: width 0.3s ease, transform 0.3s ease;
            width: var(--sidebar-w);
            overflow: hidden;
        }

        .sidebar.collapsed { width: var(--sidebar-w-collapsed); }

        @media (max-width: 1023px) {
            .sidebar {
                width: var(--sidebar-w) !important;
                transform: translateX(-100%);
            }
            .sidebar.mobile-open {
                transform: translateX(0);
            }
        }

        .sidebar-overlay {
            display: none;
            position: fixed; inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 39;
            backdrop-filter: blur(2px);
        }
        @media (max-width: 1023px) {
            .sidebar-overlay.active { display: block; }
        }

        .main-wrap {
            transition: margin-left 0.3s ease;
        }
        @media (min-width: 1024px) {
            .main-wrap { margin-left: var(--sidebar-w); }
            .main-wrap.sidebar-collapsed { margin-left: var(--sidebar-w-collapsed); }
        }
        @media (max-width: 1023px) {
            .main-wrap { margin-left: 0 !important; }
        }

        /* ── Sidebar Items ── */
        .sidebar-item {
            transition: all 0.2s ease;
            border-radius: 10px;
            margin: 2px 8px;
        }
        .sidebar-item:hover {
            background: rgba(214,185,140,0.15);
            color: #D6B98C;
        }
        .sidebar-item.active {
            background: linear-gradient(135deg, #D6B98C, #C4A478);
            color: #1E1A16;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(214,185,140,0.4);
        }

        /* ── Cards ── */
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(43,37,32,0.06);
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }
        .card:hover {
            box-shadow: 0 8px 32px rgba(43,37,32,0.1);
            transform: translateY(-1px);
        }

        /* ── Stat Cards ── */
        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 1.25rem;
            box-shadow: 0 2px 12px rgba(43,37,32,0.06);
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0; right: 0;
            width: 80px; height: 80px;
            background: var(--secondary);
            border-radius: 0 16px 0 80px;
            opacity: 0.5;
        }

        /* ── Tables ── */
        .elegant-table { width: 100%; border-collapse: collapse; }
        .elegant-table thead { background: linear-gradient(135deg, #F8F5F0, #EDE7DE); }
        .elegant-table thead th {
            color: var(--text-soft);
            font-weight: 600;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 10px 14px;
            border-bottom: 2px solid var(--border);
            white-space: nowrap;
        }
        .elegant-table tbody tr {
            border-bottom: 1px solid #F5F0EA;
            transition: background-color 0.15s ease;
        }
        .elegant-table tbody tr:hover { background-color: #FFFDF9; }
        .elegant-table tbody td {
            padding: 10px 14px;
            font-size: 0.875rem;
        }

        .table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }

        /* ── Buttons ── */
        .btn-primary {
            background: linear-gradient(135deg, #D6B98C, #C4A478);
            color: #1E1A16;
            font-weight: 600;
            padding: 0.5rem 1.25rem;
            border-radius: 10px;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(214,185,140,0.3);
            display: inline-flex; align-items: center; gap: 0.5rem;
            border: none; cursor: pointer; text-decoration: none;
            font-size: 0.875rem;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #C4A478, #B09060);
            box-shadow: 0 4px 16px rgba(214,185,140,0.5);
            transform: translateY(-1px);
        }
        .btn-secondary {
            background: var(--secondary);
            color: var(--text-dark);
            border: 1px solid var(--border);
            font-weight: 500;
            padding: 0.5rem 1.25rem;
            border-radius: 10px;
            transition: all 0.2s ease;
            display: inline-flex; align-items: center; gap: 0.5rem;
            cursor: pointer; text-decoration: none; font-size: 0.875rem;
        }
        .btn-secondary:hover { background: var(--secondary); border-color: #D6B98C; }

        /* ── Form Inputs ── */
        .form-input {
            width: 100%;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            padding: 0.625rem 0.875rem;
            font-size: 0.875rem;
            background: var(--bg-input);
            color: var(--text-dark);
            transition: all 0.2s ease;
            outline: none;
        }
        .form-input:focus {
            border-color: #D6B98C;
            box-shadow: 0 0 0 3px rgba(214,185,140,0.15);
        }

        /* ── Badges ── */
        .badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .badge-yellow  { background:#FFF8E7; color:#B7791F; border:1px solid #F6E4B0; }
        .badge-blue    { background:#EFF6FF; color:#1D4ED8; border:1px solid #BFDBFE; }
        .badge-red     { background:#FFF1F0; color:#C0392B; border:1px solid #FECACA; }
        .badge-green   { background:#F0FDF4; color:#15803D; border:1px solid #BBF7D0; }
        .badge-gray    { background:#F9FAFB; color:#6B7280; border:1px solid #E5E7EB; }
        .badge-gold    { background:var(--gold-light); color:#92681A; border:1px solid #E0C97A; }

        /* ── Modal ── */
        .modal-overlay {
            backdrop-filter: blur(4px);
            background: rgba(0,0,0,0.4);
        }
        .modal-box {
            background: var(--card);
            border-radius: 20px;
            box-shadow: 0 24px 64px rgba(0,0,0,0.2);
            border: 1px solid var(--border);
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }

        /* Mobile: modal full width dari bawah */
        @media (max-width: 639px) {
            .modal-box {
                width: 100% !important;
                max-width: 100% !important;
                max-height: 92vh !important;
                margin: 0 !important;
                border-radius: 20px 20px 0 0 !important;
                padding-bottom: max(1.5rem, env(safe-area-inset-bottom)) !important;
            }
        }

        /* ── Glass ── */
        .glass {
            background: rgba(255,255,255,0.8);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.5);
        }

        /* ── Animations ── */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in { animation: fadeInUp 0.3s ease forwards; }

        /* ── Scrollbar ── */
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: var(--bg-main); }
        ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--primary); }

        /* ── Dark mode overrides ── */
        .dark .card, .dark .stat-card { background: var(--card); border-color: var(--border); }
        .dark .form-input { background: var(--bg-input); border-color: var(--border); color: var(--text-dark); }
        .dark .btn-secondary { background: var(--secondary); border-color: var(--border); color: var(--text-dark); }
        .dark .modal-box { background: var(--card); border-color: var(--border); }
        .dark .elegant-table thead { background: linear-gradient(135deg, #252118, #2A2318); }
        .dark .elegant-table tbody tr { border-color: var(--border); }
        .dark .elegant-table tbody tr:hover { background: #2F2820; }
        .dark .glass { background: rgba(37,33,24,0.85); border-color: rgba(58,50,40,0.5); }

        /* ── Bottom Nav (Mobile Only) ── */
        .bottom-nav {
            display: none;
            position: fixed;
            bottom: 0; left: 0; right: 0;
            z-index: 50;
            background: var(--bg-navbar);
            border-top: 1px solid var(--border);
            backdrop-filter: blur(12px);
            padding: 8px 0 max(8px, env(safe-area-inset-bottom));
        }
        @media (max-width: 1023px) { .bottom-nav { display: flex; } }

        .bottom-nav-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            padding: 6px 4px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-soft);
            font-size: 10px;
            font-weight: 500;
            transition: all 0.2s;
            position: relative;
        }
        .bottom-nav-item.active { color: var(--primary); }
        .bottom-nav-item.active svg { color: var(--primary); }
        .bottom-nav-item svg { transition: transform 0.2s; }
        .bottom-nav-item:active svg { transform: scale(0.9); }
        .bottom-nav-badge {
            position: absolute;
            top: 2px; right: calc(50% - 18px);
            min-width: 16px; height: 16px;
            background: #e74c3c; color: #fff;
            font-size: 9px; font-weight: 700;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            padding: 0 3px;
        }

        @media (max-width: 1023px) {
            main { padding-bottom: 80px !important; }
        }

        /* ── Notification Panel ── */
        :root {
            --notif-cream: #FAF8F3; --notif-cream2: #F2EFE6;
            --notif-gold: #C9A84C; --notif-gold-light: #E8C96A;
            --notif-charcoal: #1E1E1E; --notif-charcoal2: #2A2A2A;
            --notif-charcoal3: #3A3836; --notif-border: #E8E2D5;
            --notif-muted: #7A7168; --notif-light: #B5AFA0;
        }
        .notif-bell-btn {
            position: relative; width: 40px; height: 40px; border-radius: 50%;
            background: var(--notif-charcoal3); border: 1.5px solid rgba(201,168,76,0.25);
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: background 0.2s, border-color 0.2s; flex-shrink: 0;
        }
        .notif-bell-btn:hover, .notif-bell-btn.bell-active {
            background: rgba(201,168,76,0.15); border-color: var(--notif-gold);
        }
        .notif-badge {
            position: absolute; top: -4px; right: -4px;
            min-width: 18px; height: 18px;
            background: #e74c3c; color: #fff; font-size: 10px; font-weight: 500;
            border-radius: 9px; display: flex; align-items: center; justify-content: center;
            padding: 0 4px; border: 2px solid var(--notif-charcoal2);
        }
        .notif-panel {
            position: fixed; right: 12px; top: 80px;
            width: min(400px, calc(100vw - 24px));
            background: var(--notif-cream); border: 1px solid var(--notif-border);
            border-radius: 16px; box-shadow: 0 8px 40px rgba(30,20,0,0.16);
            z-index: 999; display: flex; flex-direction: column; max-height: 70vh; overflow: hidden;
        }
        @media (max-width: 480px) {
            .notif-panel { right: 8px; left: 8px; width: auto; }
        }
        .notif-panel-head {
            background: var(--notif-charcoal2); padding: 14px 18px;
            display: flex; align-items: flex-start; justify-content: space-between; flex-shrink: 0;
        }
        .notif-panel-title { color: #FAF8F3; font-size: 17px; font-weight: 500; font-family: 'Playfair Display', serif; }
        .notif-panel-sub { color: var(--notif-light); font-size: 11px; margin-top: 2px; }
        .notif-panel-actions { display: flex; align-items: center; gap: 8px; }
        .notif-btn-markall {
            display: flex; align-items: center; gap: 5px;
            background: rgba(201,168,76,0.12); border: 1px solid rgba(201,168,76,0.3);
            color: #E8C96A; font-size: 11px; padding: 4px 10px; border-radius: 8px;
            cursor: pointer; transition: background 0.2s;
        }
        .notif-btn-markall:hover { background: rgba(201,168,76,0.22); }
        .notif-btn-close {
            width: 28px; height: 28px; border-radius: 50%; background: rgba(255,255,255,0.08);
            border: none; cursor: pointer; display: flex; align-items: center; justify-content: center;
            color: #FAF8F3; transition: background 0.2s;
        }
        .notif-btn-close:hover { background: rgba(255,255,255,0.18); }
        .notif-filter-tabs {
            display: flex; background: var(--notif-cream2); border-bottom: 1px solid var(--notif-border);
            overflow-x: auto; flex-shrink: 0; scrollbar-width: none;
        }
        .notif-filter-tabs::-webkit-scrollbar { display: none; }
        .notif-tab {
            padding: 8px 12px; font-size: 12px; color: var(--notif-muted); cursor: pointer;
            border-bottom: 2px solid transparent; transition: all 0.15s; white-space: nowrap;
            display: flex; align-items: center; gap: 5px; background: none;
            border-top: none; border-left: none; border-right: none;
        }
        .notif-tab-active { color: var(--notif-gold); border-bottom-color: var(--notif-gold); font-weight: 500; }
        .notif-tab-count { font-size: 10px; background: #E8E2D5; border: 1px solid #D8D2C5; color: var(--notif-muted); padding: 0 6px; border-radius: 9px; }
        .notif-tab-count-active { font-size: 10px; background: rgba(201,168,76,0.12); border: 1px solid rgba(201,168,76,0.3); color: var(--notif-gold); padding: 0 6px; border-radius: 9px; }
        .notif-list { overflow-y: auto; flex: 1; scrollbar-width: thin; scrollbar-color: #E8E2D5 transparent; }
        .notif-list::-webkit-scrollbar { width: 4px; }
        .notif-list::-webkit-scrollbar-thumb { background: var(--notif-border); border-radius: 2px; }
        .notif-loading { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; padding: 40px; color: var(--notif-muted); font-size: 13px; }
        .notif-spinner { width: 24px; height: 24px; border: 2px solid var(--notif-border); border-top-color: var(--notif-gold); border-radius: 50%; animation: notif-spin 0.6s linear infinite; }
        @keyframes notif-spin { to { transform: rotate(360deg); } }
        .notif-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 40px 20px; gap: 8px; }
        .notif-empty-text { font-size: 14px; color: var(--notif-muted); }
        .notif-empty-sub { font-size: 12px; color: var(--notif-light); }
        .notif-item {
            position: relative; display: flex; gap: 12px; padding: 13px 18px;
            border-bottom: 0.5px solid var(--notif-border); cursor: pointer; transition: background 0.15s;
        }
        .notif-item:hover { background: var(--notif-cream2); }
        .notif-item.unread { background: rgba(201,168,76,0.04); }
        .notif-unread-bar { position: absolute; left: 0; top: 0; bottom: 0; width: 3px; background: var(--notif-gold); border-radius: 0 2px 2px 0; }
        .notif-icon-wrap { flex-shrink: 0; width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .notif-icon-emoji { font-size: 17px; }
        .ni-blue{background:#EBF2FB;} .ni-green{background:#EAF5EE;} .ni-red{background:#FDECEA;} .ni-emerald{background:#E8F8F2;} .ni-amber{background:#FEF3E2;} .ni-slate{background:#F1EFF8;}
        .notif-body { flex: 1; min-width: 0; }
        .notif-row-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
        .notif-title { font-size: 13px; font-weight: 500; color: var(--notif-charcoal); line-height: 1.3; }
        .notif-time { font-size: 11px; color: var(--notif-light); white-space: nowrap; flex-shrink: 0; }
        .notif-msg { font-size: 12px; color: var(--notif-muted); margin-top: 3px; line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .notif-tag { display: inline-block; margin-top: 5px; font-size: 10px; background: var(--notif-cream2); border: 1px solid var(--notif-border); color: var(--notif-muted); padding: 1px 7px; border-radius: 5px; }
        .notif-delete-btn { position: absolute; right: 10px; top: 10px; opacity: 0; padding: 5px; border-radius: 6px; border: none; background: none; color: var(--notif-light); cursor: pointer; transition: opacity 0.15s, color 0.15s; }
        .notif-item:hover .notif-delete-btn { opacity: 1; }
        .notif-delete-btn:hover { color: #c0392b; background: #fdecea; }
        .notif-panel-footer { background: var(--notif-cream2); border-top: 1px solid var(--notif-border); padding: 10px 18px; display: flex; justify-content: center; flex-shrink: 0; }
        .notif-see-all { display: flex; align-items: center; gap: 5px; color: var(--notif-gold); font-size: 13px; font-weight: 500; text-decoration: none; transition: gap 0.2s; }
        .notif-see-all:hover { gap: 9px; }
    </style>

    @stack('styles')
</head>

<body class="antialiased">

    <!-- Mobile sidebar overlay -->
    <div class="sidebar-overlay" :class="{ 'active': sidebarMobileOpen }" @click="sidebarMobileOpen = false"></div>

    <div class="flex h-screen overflow-hidden" id="app">

        <!-- Sidebar -->
        <aside class="sidebar"
               :class="{
                   'collapsed': !sidebarOpen && $el.offsetWidth >= 1024,
                   'mobile-open': sidebarMobileOpen
               }">
            @include('layouts.sidebar')
        </aside>

        <!-- Main Content -->
        <div class="main-wrap flex-1 flex flex-col overflow-hidden"
             :class="{ 'sidebar-collapsed': !sidebarOpen }">

            <!-- Top Navbar -->
            @include('layouts.navbar')

            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto p-4 lg:p-6" style="background: var(--bg-main)">

                @include('components.flash-messages')

                @hasSection('breadcrumb')
                    <div class="mb-4">@yield('breadcrumb')</div>
                @endif

                @hasSection('page-header')
                    <div class="mb-6">@yield('page-header')</div>
                @endif

                <div class="animate-fade-in">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Bottom Navigation (Mobile Only) -->
    <nav class="bottom-nav">
        <a href="{{ route('dashboard') }}"
           class="bottom-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
            <span>Dashboard</span>
        </a>
        <a href="{{ route('rentals.index') }}"
           class="bottom-nav-item {{ request()->routeIs('rentals.index') ? 'active' : '' }}">
            @php $ov = \App\Models\Rental::where('rental_status','overdue')->when(!auth()->user()->isSuperAdmin(), fn($q)=>$q->where('branch_id',auth()->user()->branch_id))->count(); @endphp
            @if($ov > 0)
                <span class="bottom-nav-badge">{{ $ov > 9 ? '9+' : $ov }}</span>
            @endif
            <i data-lucide="shirt" class="w-5 h-5"></i>
            <span>Sewa</span>
        </a>
        <a href="{{ route('rentals.create') }}"
           class="bottom-nav-item">
            <div class="w-10 h-10 rounded-2xl flex items-center justify-center -mt-5"
                 style="background: linear-gradient(135deg, #D6B98C, #C4A478); box-shadow: 0 4px 16px rgba(214,185,140,0.5)">
                <i data-lucide="plus" class="w-5 h-5" style="color:#1E1A16"></i>
            </div>
            <span style="margin-top: 2px">Buat</span>
        </a>
        <a href="{{ route('rentals.scan') }}"
           class="bottom-nav-item {{ request()->routeIs('rentals.scan') ? 'active' : '' }}">
            <i data-lucide="scan-qr-code" class="w-5 h-5"></i>
            <span>Scan</span>
        </a>
        <a href="#" @click.prevent="sidebarMobileOpen = true"
           class="bottom-nav-item">
            <i data-lucide="menu" class="w-5 h-5"></i>
            <span>Menu</span>
        </a>
    </nav>

    <!-- Toast Container -->
    <div id="toast-container" class="fixed top-4 right-4 z-[60] flex flex-col gap-2" x-data="toastManager()"></div>

    <script>
        lucide.createIcons();

        function toastManager() {
            return {
                toasts: [],
                add(msg, type = 'success') {
                    const id = Date.now();
                    this.toasts.push({ id, msg, type });
                    setTimeout(() => this.remove(id), 4000);
                },
                remove(id) { this.toasts = this.toasts.filter(t => t.id !== id); }
            }
        }

        window.showToast = function(msg, type = 'success') {
            document.dispatchEvent(new CustomEvent('show-toast', { detail: { msg, type } }));
        }

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) {
                document.querySelectorAll('[x-data]').forEach(el => {
                    if (el.__x) el.__x.$data.sidebarMobileOpen = false;
                });
            }
        });
    </script>

    @stack('scripts')
</body>
</html>