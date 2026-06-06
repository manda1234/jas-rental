<?php

namespace App\Http\Controllers;

use App\Models\Rental;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Category;
use App\Services\RentalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\NotificationService;

class RentalController extends Controller
{
    protected RentalService $rentalService;
    protected NotificationService $notifService;

    public function __construct(RentalService $rentalService, NotificationService $notifService)
    {
        $this->rentalService = $rentalService;
        $this->notifService  = $notifService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        $query = Rental::with(['customer', 'items', 'createdBy'])
            ->when(!$user->isSuperAdmin(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($request->status, fn($q) => $q->where('rental_status', $request->status))
            ->when($request->payment_status, fn($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->search, fn($q) => $q->where(function ($q2) use ($request) {
                $q2->where('invoice_number', 'like', "%{$request->search}%")
                    ->orWhereHas('customer', fn($c) => $c->where('name', 'like', "%{$request->search}%"));
            }))
            ->when($request->date_from, fn($q) => $q->whereDate('rental_date', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('rental_date', '<=', $request->date_to))
            ->latest();

        $rentals      = $query->paginate(15)->withQueryString();
        $statusCounts = $this->getStatusCounts($user);

        return view('rentals.index', compact('rentals', 'statusCounts'));
    }

    public function create()
    {
        $user = Auth::user();

        $customers = Customer::where('branch_id', $user->branch_id)
            ->where('is_blacklisted', false)
            ->orderBy('name')
            ->get()
            ->map(fn($c) => [
                'id'    => $c->id,
                'name'  => $c->name,
                'phone' => $c->phone,
                'photo' => $c->photo_url,
                'nik'   => $c->id_number,
            ]);

        $categories = Category::where('is_active', true)->withCount('products')->get();

        $products = Product::with('category')
            ->where('branch_id', $user->branch_id)
            ->where('status', 'available')
            ->where('stock_available', '>', 0)
            ->orderBy('name')
            ->get();

        // Durasi paket tetap (untuk ditampilkan di form)
        $durationDays = RentalService::DURATION_DAYS;

        return view('rentals.create', compact('customers', 'categories', 'products', 'durationDays'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id'           => 'required|exists:customers,id',
            'rental_date'           => 'required|date',
            'items'                 => 'required|array|min:1',
            'items.*.product_id'    => 'required|exists:products,id',
            'items.*.quantity'      => 'required|integer|min:1',
            'guarantee.type'        => 'required|string',
            'guarantee.id_name'     => 'nullable|string',
            'guarantee.id_number'   => 'nullable|string',
            'guarantee.description' => 'nullable|string',
            'discount'              => 'nullable|numeric|min:0',
            'notes'                 => 'nullable|string',
        ]);

        // duration_days diatur otomatis oleh RentalService (3 hari)
        $rental = $this->rentalService->createRental($request->all());

        $targetIds = \App\Models\User::where('role', 'super_admin')
            ->orWhere(fn($q) => $q->where('branch_id', $rental->branch_id)
                ->where('role', 'admin_toko'))
            ->pluck('id')
            ->toArray();

        $this->notifService->rentalCreated($rental, $targetIds);

        return redirect()
            ->route('rentals.show', $rental)
            ->with('success', "Penyewaan {$rental->invoice_number} berhasil dibuat!");
    }

    public function show(Rental $rental)
    {
        $this->authorize('view', $rental);
        $rental->load(['customer', 'items.product', 'guarantees', 'payments.receivedBy', 'createdBy', 'branch']);

        return view('rentals.show', compact('rental'));
    }

    public function processPayment(Request $request, Rental $rental)
    {
        $this->authorize('update', $rental);

        $request->validate([
            'amount'           => 'required|numeric|min:1',
            'method'           => 'required|in:cash,transfer,qris,other',
            'reference_number' => 'nullable|string|max:100',
        ]);

        $payment = $this->rentalService->processPayment($rental, $request->all());

        return back()->with('success', "Pembayaran {$payment->payment_number} berhasil dicatat!");
    }

    /**
     * Proses pengembalian barang.
     * Menerima kondisi barang & catatan dari form scan-result.
     */
    public function processReturn(Request $request, Rental $rental)
    {
        $this->authorize('update', $rental);

        if (!in_array($rental->rental_status, ['active', 'overdue'])) {
            return back()->with('error', 'Penyewaan ini tidak dapat diproses pengembalian.');
        }

        // ── Validasi form pengembalian ─────────────────────────────────
        $request->validate([
            'condition'    => 'required|in:baik,kurang_baik,rusak_ringan,rusak_berat',
            'return_notes' => 'nullable|string|max:1000',
        ]);

        $rental = $this->rentalService->processReturn($rental, [
            'condition'    => $request->condition,
            'return_notes' => $request->return_notes,
        ]);

        return redirect()
            ->route('rentals.scan.show', $rental->invoice_number)
            ->with('success', "Pengembalian {$rental->invoice_number} berhasil diproses!");
    }

    public function scanQr(string $invoice)
    {
        $rental = Rental::where('invoice_number', $invoice)
            ->with(['customer', 'items.product', 'guarantees', 'returnRecord'])
            ->firstOrFail();

        // Hitung denda real-time jika masih aktif/overdue
        $feeData = ['late_days' => 0, 'late_fee' => 0];
        if (in_array($rental->rental_status, ['active', 'overdue'])) {
            $today   = \Carbon\Carbon::today('Asia/Jakarta');
            $dueDate = \Carbon\Carbon::parse($rental->return_due_date, 'Asia/Jakarta')->startOfDay();

            if ($today->gt($dueDate)) {
                $overdueDays = (int) $dueDate->diffInDays($today);
                $finePerDay  = (int) \Illuminate\Support\Facades\DB::table('settings')
                    ->where('key', 'fine_per_day')
                    ->value('value') ?? 10000;
                $feeData = [
                    'late_days' => $overdueDays,
                    'late_fee'  => $overdueDays * $finePerDay,
                ];
            }
        }

        return view('rentals.scan-result', compact('rental', 'feeData'));
    }

    public function scanPage()
    {
        return view('rentals.scan');
    }

    public function invoice(Rental $rental)
    {
        date_default_timezone_set('Asia/Jakarta');
        $rental->load(['customer', 'items.product', 'guarantees', 'branch', 'createdBy']);
        return view('rentals.invoice', compact('rental'));
    }

    public function thermalPrint(Rental $rental)
    {
        date_default_timezone_set('Asia/Jakarta');
        $rental->load(['customer', 'items.product', 'branch']);
        return view('rentals.thermal', compact('rental'));
    }

    public function exportPdf(Rental $rental)
    {
        date_default_timezone_set('Asia/Jakarta');
        $rental->load(['customer', 'items.product', 'guarantees', 'branch', 'createdBy']);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('rentals.pdf', compact('rental'));
        return $pdf->download("invoice-{$rental->invoice_number}.pdf");
    }

    public function invoicePublic(string $invoice)
    {
        date_default_timezone_set('Asia/Jakarta');

        $rental = Rental::where('invoice_number', $invoice)
            ->with(['customer', 'items.product', 'guarantees', 'branch', 'createdBy'])
            ->firstOrFail();

        return view('rentals.invoice-public', compact('rental'));
    }

    public function whatsapp(Rental $rental)
    {
        $rental->load(['customer', 'items.product']);

        $invoiceLink = request()->getSchemeAndHttpHost() . '/invoice/' . $rental->invoice_number;
        $message     = $this->buildWhatsAppMessage($rental, $invoiceLink);

        $phone = preg_replace('/[^0-9]/', '', $rental->customer->phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        return redirect()->away("https://wa.me/{$phone}?text=" . urlencode($message));
    }

    private function buildWhatsAppMessage(Rental $rental, string $invoiceLink = ''): string
    {
        $items = $rental->items->map(fn($i) =>
            "- {$i->product_name} ({$i->product_size}) x{$i->quantity} @ Rp " .
            number_format($i->price_per_day, 0, ',', '.') . " (paket)"
        )->join("\n");

        $clipboard = "\u{1F4CB}";
        $package   = "\u{1F4E6}";
        $money     = "\u{1F4B0}";
        $pray      = "\u{1F64F}";
        $link      = "\u{1F517}";

        return "{$clipboard} *NOTA PENYEWAAN JAS*\n" .
               "========================\n" .
               "No. Invoice: {$rental->invoice_number}\n" .
               "Tanggal Sewa: {$rental->rental_date->format('d/m/Y')}\n" .
               "Tanggal Kembali: {$rental->return_due_date->format('d/m/Y')}\n" .
               "Durasi: {$rental->duration_days} hari (paket)\n\n" .
               "{$package} *Barang:*\n{$items}\n\n" .
               "{$money} *Rincian Biaya:*\n" .
               "Subtotal: Rp " . number_format($rental->subtotal, 0, ',', '.') . "\n" .
               ($rental->discount > 0 ? "Diskon: -Rp " . number_format($rental->discount, 0, ',', '.') . "\n" : "") .
               "*Total: Rp " . number_format($rental->total_amount, 0, ',', '.') . "*\n\n" .
               ($invoiceLink ? "{$link} *Lihat Invoice:*\n{$invoiceLink}\n\n" : "") .
               "Harap kembalikan barang tepat waktu.\nTerima kasih! {$pray}";
    }

    public function sendReminder(Rental $rental)
    {
        $rental->load(['customer', 'items.product']);
        $message = $this->buildReminderMessage($rental);

        $phone = preg_replace('/[^0-9]/', '', $rental->customer->phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        return redirect()->away("https://wa.me/{$phone}?text=" . urlencode($message));
    }

    private function buildReminderMessage(Rental $rental): string
    {
        $now      = now()->startOfDay();
        $due      = $rental->return_due_date->startOfDay();
        $diffDays = (int) round($due->floatDiffInDays($now, false));

        $bell    = "\u{1F514}";
        $warning = "\u{26A0}";
        $fire    = "\u{1F6A8}";
        $pray    = "\u{1F64F}";
        $package = "\u{1F4E6}";

        $items = $rental->items->map(fn($i) =>
            "- {$i->product_name}" . ($i->product_size ? " ({$i->product_size})" : "") . " x{$i->quantity}"
        )->join("\n");

        $customerName = $rental->customer->name;
        $dueFormatted = $due->format('d/m/Y');
        $invoice      = $rental->invoice_number;

        if ($diffDays <= -2) {
            $daysLeft = abs($diffDays);
            $header   = "{$bell} *PENGINGAT PENGEMBALIAN SEWA*";
            $status   = "Sewa Anda akan berakhir dalam *{$daysLeft} hari lagi* ({$dueFormatted}).";
            $closing  = "Mohon siapkan barang untuk dikembalikan tepat waktu. Terima kasih! {$pray}";
        } elseif ($diffDays === -1) {
            $header  = "{$warning} *PENGINGAT PENGEMBALIAN SEWA*";
            $status  = "Sewa Anda akan berakhir *besok* ({$dueFormatted}). Harap segera dipersiapkan.";
            $closing = "Pastikan barang sudah siap untuk dikembalikan. Terima kasih! {$pray}";
        } elseif ($diffDays === 0) {
            $header  = "{$warning} *PENGEMBALIAN HARI INI*";
            $status  = "*Hari ini* ({$dueFormatted}) adalah batas waktu pengembalian sewa Anda.";
            $closing = "Segera kembalikan barang sebelum toko tutup. Terima kasih! {$pray}";
        } else {
            $header  = "{$fire} *KETERLAMBATAN PENGEMBALIAN*";
            $status  = "Batas waktu pengembalian telah *melewati {$diffDays} hari* (jatuh tempo: {$dueFormatted}).";
            $closing = "Keterlambatan dikenakan denda. Mohon segera tindak lanjuti. {$pray}";
        }

        return "{$header}\n" .
               "========================\n" .
               "Yth. Bapak/Ibu *{$customerName}*\n\n" .
               "{$status}\n\n" .
               "{$package} *Detail Sewa:*\n" .
               "No. Invoice : {$invoice}\n" .
               "Tanggal Sewa: {$rental->rental_date->format('d/m/Y')}\n" .
               "Jatuh Tempo : {$dueFormatted}\n" .
               "Barang      :\n{$items}\n\n" .
               "{$closing}";
    }

    public function downloadQr(Rental $rental)
    {
        if (!$rental->qr_code) {
            return back()->with('error', 'QR Code tidak ditemukan');
        }

        $filePath = storage_path('app/public/' . $rental->qr_code);

        if (!file_exists($filePath)) {
            return back()->with('error', 'File QR Code tidak ditemukan');
        }

        return response()->download($filePath, 'QR-' . $rental->invoice_number . '.svg');
    }

    private function getStatusCounts($user): array
    {
        $query = Rental::query()
            ->when(!$user->isSuperAdmin(), fn($q) => $q->where('branch_id', $user->branch_id));

        return [
            'all'       => (clone $query)->count(),
            'waiting'   => (clone $query)->where('rental_status', 'waiting')->count(),
            'active'    => (clone $query)->where('rental_status', 'active')->count(),
            'overdue'   => (clone $query)->where('rental_status', 'overdue')->count(),
            'returned'  => (clone $query)->where('rental_status', 'returned')->count(),
            'cancelled' => (clone $query)->where('rental_status', 'cancelled')->count(),
        ];
    }
}