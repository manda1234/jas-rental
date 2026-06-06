<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\LaundryController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;

Route::get('/invoice/{invoice}', [RentalController::class, 'invoicePublic'])
    ->name('rentals.invoice.public');

// ─── AUTH ─────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.post');
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// ─── ROOT ─────────────────────────────────────────────────────────
Route::get('/', fn() => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

// ─── AUTHENTICATED ROUTES ─────────────────────────────────────────
Route::middleware(['auth', \App\Http\Middleware\EnsureBranchScope::class])->group(function () {

    // ── DASHBOARD ─────────────────────────────────────────────────
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── PROFILE ───────────────────────────────────────────────────
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/theme', [ProfileController::class, 'updateTheme'])->name('profile.theme');

    // ── NOTIFIKASI ────────────────────────────────────────────────
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // ═══════════════════════════════════════════════════════════════
    // TRANSAKSI — super_admin, admin_toko, sales
    // ═══════════════════════════════════════════════════════════════
    Route::prefix('rentals')
        ->name('rentals.')
        ->group(function () {
            Route::get('/scan', [RentalController::class, 'scanPage'])->name('scan');
            Route::get('/scan/{invoice}', [RentalController::class, 'scanQr'])->name('scan.show');
            Route::get('/', [RentalController::class, 'index'])->name('index');
            Route::get('/create', [RentalController::class, 'create'])->name('create');
            Route::post('/', [RentalController::class, 'store'])->name('store');
            Route::get('/{rental}', [RentalController::class, 'show'])->name('show');
            Route::get('/{rental}/qr-download', [RentalController::class, 'downloadQr'])->name('qr.download');

            Route::post('/{rental}/payment', [RentalController::class, 'processPayment'])->name('payment');
            Route::post('/{rental}/return', [RentalController::class, 'processReturn'])->name('return');

            Route::get('/{rental}/invoice', [RentalController::class, 'invoice'])->name('invoice');
            Route::get('/{rental}/thermal', [RentalController::class, 'thermalPrint'])->name('thermal');
            Route::get('/{rental}/pdf', [RentalController::class, 'exportPdf'])->name('pdf');
            Route::get('/{rental}/whatsapp', [RentalController::class, 'whatsapp'])->name('whatsapp');
            Route::get('/{rental}/reminder', [RentalController::class, 'sendReminder'])->name('reminder');

            // Admin & Super Admin only
            Route::middleware(\App\Http\Middleware\CheckRole::class . ':super_admin,admin_toko')->group(function () {
                Route::patch('/{rental}/cancel', [RentalController::class, 'cancel'])->name('cancel');
                Route::get('/{rental}/edit', [RentalController::class, 'edit'])->name('edit');
                Route::patch('/{rental}', [RentalController::class, 'update'])->name('update');
            });

            // Super Admin only
            Route::middleware(\App\Http\Middleware\CheckRole::class . ':super_admin')
                ->delete('/{rental}', [RentalController::class, 'destroy'])
                ->name('destroy');
        });

    // ═══════════════════════════════════════════════════════════════
    // LAUNDRY — super_admin, admin_toko
    // ═══════════════════════════════════════════════════════════════
    Route::middleware(\App\Http\Middleware\CheckRole::class . ':super_admin,admin_toko')
        ->prefix('laundry')
        ->name('laundry.')
        ->group(function () {

            // ── Daftar per status ──────────────────────────────────
            Route::get('/',         [LaundryController::class, 'index'])->name('index');
            Route::get('/menunggu', [LaundryController::class, 'menungguLaundry'])->name('menunggu');
            Route::get('/dalam',    [LaundryController::class, 'dalamLaundry'])->name('dalam');
            Route::get('/siap',     [LaundryController::class, 'siapDisewakan'])->name('siap');
            Route::get('/riwayat',  [LaundryController::class, 'riwayat'])->name('riwayat');

            // ── Detail ─────────────────────────────────────────────
            Route::get('/{laundry}', [LaundryController::class, 'show'])->name('show');

            // ── Aksi ubah status ───────────────────────────────────
            Route::post('/{laundry}/mulai',   [LaundryController::class, 'mulaiLaundry'])->name('mulai');
            Route::post('/{laundry}/selesai', [LaundryController::class, 'selesaiLaundry'])->name('selesai');

            // ── Batch (AJAX/JSON) ──────────────────────────────────
            Route::post('/batch/mulai',   [LaundryController::class, 'batchMulaiLaundry'])->name('batch.mulai');
            Route::post('/batch/selesai', [LaundryController::class, 'batchSelesaiLaundry'])->name('batch.selesai');
        });

    // ── Stats API laundry (untuk realtime badge di sidebar) ───────
    Route::middleware(\App\Http\Middleware\CheckRole::class . ':super_admin,admin_toko')
        ->get('/api/laundry/stats', function () {
            return response()->json([
                'menunggu_laundry' => \App\Models\Laundry::menungguLaundry()->count(),
                'dalam_laundry'    => \App\Models\Laundry::dalamLaundry()->count(),
                'siap_disewakan'   => \App\Models\Laundry::siapDisewakan()->count(),
            ]);
        })->name('api.laundry.stats');

    // ═══════════════════════════════════════════════════════════════
    // CUSTOMER
    // ═══════════════════════════════════════════════════════════════
    Route::prefix('customers')
        ->name('customers.')
        ->group(function () {
            Route::get('/', [CustomerController::class, 'index'])->name('index');
            Route::get('/search', [CustomerController::class, 'search'])->name('search');
            Route::get('/create', [CustomerController::class, 'create'])->name('create');
            Route::post('/', [CustomerController::class, 'store'])->name('store');
            Route::get('/{customer}', [CustomerController::class, 'show'])->name('show');

            Route::middleware(\App\Http\Middleware\CheckRole::class . ':super_admin,admin_toko')->group(function () {
                Route::get('/export', [CustomerController::class, 'export'])->name('export');
                Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->name('edit');
                Route::patch('/{customer}', [CustomerController::class, 'update'])->name('update');
                Route::patch('/{customer}/blacklist', [CustomerController::class, 'toggleBlacklist'])->name('blacklist');
            });

            Route::middleware(\App\Http\Middleware\CheckRole::class . ':super_admin')
                ->delete('/{customer}', [CustomerController::class, 'destroy'])
                ->name('destroy');
        });

    // ═══════════════════════════════════════════════════════════════
    // PRODUK — admin_toko & super_admin
    // ═══════════════════════════════════════════════════════════════
    Route::middleware(\App\Http\Middleware\CheckRole::class . ':super_admin,admin_toko')
        ->prefix('products')
        ->name('products.')
        ->group(function () {
            Route::get('/', [ProductController::class, 'index'])->name('index');
            Route::get('/create', [ProductController::class, 'create'])->name('create');
            Route::post('/', [ProductController::class, 'store'])->name('store');
            Route::get('/{product}', [ProductController::class, 'show'])->name('show');
            Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('edit');
            Route::patch('/{product}', [ProductController::class, 'update'])->name('update');
            Route::put('/{product}', [ProductController::class, 'update']);
            Route::post('/{product}/qr', [ProductController::class, 'regenerateQr'])->name('qr');

            Route::middleware(\App\Http\Middleware\CheckRole::class . ':super_admin')
                ->delete('/{product}', [ProductController::class, 'destroy'])
                ->name('destroy');
        });

    // ═══════════════════════════════════════════════════════════════
    // KATEGORI — super_admin
    // ═══════════════════════════════════════════════════════════════
    Route::middleware(\App\Http\Middleware\CheckRole::class . ':super_admin')
        ->prefix('categories')
        ->name('categories.')
        ->group(function () {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::get('/create', [CategoryController::class, 'create'])->name('create');
            Route::post('/', [CategoryController::class, 'store'])->name('store');
            Route::get('/{category}/edit', [CategoryController::class, 'edit'])->name('edit');
            Route::patch('/{category}', [CategoryController::class, 'update'])->name('update');
            Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
        });

    // ═══════════════════════════════════════════════════════════════
    // CABANG — super_admin
    // ═══════════════════════════════════════════════════════════════
    Route::middleware(\App\Http\Middleware\CheckRole::class . ':super_admin')
        ->prefix('branches')
        ->name('branches.')
        ->group(function () {
            Route::get('/', [BranchController::class, 'index'])->name('index');
            Route::get('/create', [BranchController::class, 'create'])->name('create');
            Route::post('/', [BranchController::class, 'store'])->name('store');
            Route::get('/{branch}', [BranchController::class, 'show'])->name('show');
            Route::get('/{branch}/edit', [BranchController::class, 'edit'])->name('edit');
            Route::patch('/{branch}', [BranchController::class, 'update'])->name('update');
            Route::delete('/{branch}', [BranchController::class, 'destroy'])->name('destroy');
        });

    // ═══════════════════════════════════════════════════════════════
    // PENGGUNA — super_admin
    // ═══════════════════════════════════════════════════════════════
    Route::middleware(\App\Http\Middleware\CheckRole::class . ':super_admin')
        ->prefix('users')
        ->name('users.')
        ->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('/create', [UserController::class, 'create'])->name('create');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
            Route::patch('/{user}', [UserController::class, 'update'])->name('update');
            Route::patch('/{user}/toggle', [UserController::class, 'toggle'])->name('toggle');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
        });

    // ═══════════════════════════════════════════════════════════════
    // LAPORAN — super_admin & admin_toko
    // ═══════════════════════════════════════════════════════════════
    Route::prefix('reports')->middleware([
    'auth',
    'branch.scope',   // EnsureBranchScope  → validasi user & branch_id
    'branch.access',  // EnsureBranchAccess → blokir akses branch lain
])->group(function () {
    Route::get('/revenue',      [ReportController::class, 'revenue'])->name('reports.revenue');
    Route::get('/transactions', [ReportController::class, 'transactions'])->name('reports.transactions');
    Route::get('/stock',        [ReportController::class, 'stock'])->name('reports.stock');
    Route::get('/returns',      [ReportController::class, 'returns'])->name('reports.returns');
    Route::get('/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
    Route::get('/export/pdf',   [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
});

    // ═══════════════════════════════════════════════════════════════
    // PENGATURAN — super_admin
    // ═══════════════════════════════════════════════════════════════
    Route::middleware(\App\Http\Middleware\CheckRole::class . ':super_admin')
        ->prefix('settings')
        ->name('settings.')
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\SettingsController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\SettingsController::class, 'update'])->name('update');
        });

    // ── NOTIFIKASI (data endpoints) ───────────────────────────────
    Route::prefix('notifications')->group(function () {
        Route::get('/data', [NotificationController::class, 'data']);
        Route::get('/count', [NotificationController::class, 'count']);
        Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::get('/{id}', [NotificationController::class, 'show'])->name('notifications.show');
    });

    // Taruh di LUAR middleware auth group

});