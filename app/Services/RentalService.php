<?php

namespace App\Services;

use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\RentalReturn;
use App\Models\Product;
use App\Models\Laundry;
use App\Models\Payment;
use App\Models\Guarantee;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Str;
use Carbon\Carbon;

class RentalService
{
    // ─── Konstanta paket sewa ────────────────────────────────────────────
    const DURATION_DAYS = 3; // durasi paket tetap 3 hari

    public function generateInvoiceNumber(int $branchId): string
    {
        $prefix     = 'INV';
        $date       = now('Asia/Jakarta')->format('Ymd');
        $branchCode = str_pad($branchId, 2, '0', STR_PAD_LEFT);

        $last = Rental::where('invoice_number', 'like', "{$prefix}{$date}{$branchCode}%")
            ->orderBy('id', 'desc')
            ->first();

        $sequence = $last ? (int) substr($last->invoice_number, -4) + 1 : 1;

        return $prefix . $date . $branchCode . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    public function generatePaymentNumber(): string
    {
        $prefix = 'PAY';
        $date   = now('Asia/Jakarta')->format('Ymd');
        $last   = Payment::where('payment_number', 'like', "{$prefix}{$date}%")
            ->orderBy('id', 'desc')
            ->first();
        $sequence = $last ? (int) substr($last->payment_number, -4) + 1 : 1;
        return $prefix . $date . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    public function createRental(array $data): Rental
    {
        return DB::transaction(function () use ($data) {
            $user = Auth::user();

            // ── DURASI TETAP 3 HARI (paket) ──────────────────────────────
            $durationDays = self::DURATION_DAYS;
            $discount     = (float) ($data['discount'] ?? 0);

            // ── HITUNG SUBTOTAL: harga_paket × qty (TIDAK dikali hari) ───
            $subtotal = 0;
            foreach ($data['items'] as $item) {
                $product  = Product::findOrFail($item['product_id']);
                $quantity = (int) $item['quantity'];
                // rental_price = harga paket, bukan harga per hari
                $subtotal += $product->rental_price * $quantity;
            }

            $totalAmount = max(0, $subtotal - $discount);

            $rental = Rental::create([
                'invoice_number'  => $this->generateInvoiceNumber($user->branch_id),
                'branch_id'       => $user->branch_id,
                'customer_id'     => $data['customer_id'],
                'created_by'      => $user->id,
                'rental_date'     => $data['rental_date'],
                'return_due_date' => Carbon::parse($data['rental_date'], 'Asia/Jakarta')
                                        ->addDays($durationDays),
                'duration_days'   => $durationDays,
                'subtotal'        => $subtotal,
                'discount'        => $discount,
                'total_amount'    => $totalAmount,
                'paid_amount'     => 0,
                'payment_status'  => Rental::PAYMENT_UNPAID,
                'rental_status'   => Rental::STATUS_WAITING,
                'notes'           => $data['notes'] ?? null,
            ]);

            // ── SIMPAN ITEM ───────────────────────────────────────────────
            foreach ($data['items'] as $item) {
                $product      = Product::findOrFail($item['product_id']);
                $quantity     = (int) $item['quantity'];
                // subtotal per item = harga_paket × qty (tidak dikali hari)
                $itemSubtotal = $product->rental_price * $quantity;

                RentalItem::create([
                    'rental_id'     => $rental->id,
                    'product_id'    => $product->id,
                    'product_name'  => $product->name,
                    'product_size'  => $product->size,
                    'product_color' => $product->color,
                    'quantity'      => $quantity,
                    'price_per_day' => $product->rental_price, // semantik: harga paket
                    'duration_days' => $durationDays,
                    'subtotal'      => $itemSubtotal,
                ]);

                $product->decrement('stock_available', $quantity);
                $product->refresh();
                if ($product->stock_available <= 0) {
                    $product->update(['status' => 'rented']);
                }
            }

            // ── JAMINAN ───────────────────────────────────────────────────
            if (!empty($data['guarantee'])) {
                Guarantee::create([
                    'rental_id'      => $rental->id,
                    'type'           => $data['guarantee']['type'],
                    'id_number'      => $data['guarantee']['id_number'] ?? null,
                    'id_name'        => $data['guarantee']['id_name'] ?? null,
                    'deposit_amount' => (float) ($data['guarantee']['deposit_amount'] ?? 0),
                    'description'    => $data['guarantee']['description'] ?? null,
                    'status'         => 'held',
                ]);
            }

            $this->generateQrCode($rental);
            $this->logActivity('create_rental', $rental, "Membuat penyewaan {$rental->invoice_number}");

            return $rental->fresh(['items', 'customer', 'guarantees']);
        });
    }

    public function processPayment(Rental $rental, array $data): Payment
    {
        return DB::transaction(function () use ($rental, $data) {
            $payment = Payment::create([
                'rental_id'        => $rental->id,
                'received_by'      => Auth::id(),
                'payment_number'   => $this->generatePaymentNumber(),
                'amount'           => (float) $data['amount'],
                'method'           => $data['method'],
                'reference_number' => $data['reference_number'] ?? null,
                'type'             => $data['type'] ?? 'rental',
                'notes'            => $data['notes'] ?? null,
                'paid_at'          => now('Asia/Jakarta'),
            ]);

            $newPaidAmount = $rental->paid_amount + (float) $data['amount'];
            $rental->update([
                'paid_amount'    => $newPaidAmount,
                'payment_status' => $newPaidAmount >= $rental->total_amount ? 'paid' : 'partial',
                'rental_status'  => $newPaidAmount >= $rental->total_amount
                                        ? Rental::STATUS_ACTIVE
                                        : $rental->rental_status,
            ]);

            $this->logActivity(
                'process_payment',
                $rental,
                "Pembayaran {$payment->payment_number} sebesar Rp " . number_format($data['amount'], 0, ',', '.')
            );

            return $payment;
        });
    }

    /**
     * Proses pengembalian barang dengan:
     * - Denda otomatis berdasarkan hari keterlambatan × fine_per_day dari settings
     * - Menyimpan kondisi barang & catatan ke tabel rental_returns
     */
    public function processReturn(Rental $rental, array $data = []): Rental
    {
        return DB::transaction(function () use ($rental, $data) {
            $now     = now('Asia/Jakarta');
            $today   = $now->copy()->startOfDay();
            $dueDate = Carbon::parse($rental->return_due_date, 'Asia/Jakarta')->startOfDay();

            // ── HITUNG DENDA ──────────────────────────────────────────────
            // Denda = hari_terlambat × fine_per_day (dari settings)
            $lateFee     = 0;
            $overdueDays = 0;

            if ($today->gt($dueDate)) {
                $overdueDays = (int) $dueDate->diffInDays($today);
                $finePerDay  = (int) \DB::table('settings')
                    ->where('key', 'fine_per_day')
                    ->value('value') ?? 10000;
                $lateFee = $overdueDays * $finePerDay;
            }

            // ── KONDISI & CATATAN PENGEMBALIAN ────────────────────────────
            $condition   = $data['condition']    ?? 'baik';
            $returnNotes = $data['return_notes'] ?? null;

            // ── UPDATE ITEM SATU PER SATU ─────────────────────────────────
            foreach ($rental->items as $item) {
                $item->update([
                    'is_returned'      => true,
                    'returned_at'      => $now,
                    'return_condition' => $condition,
                    'return_notes'     => $returnNotes,
                ]);

                // Buat record laundry (stok bertambah setelah laundry selesai)
                \App\Models\Laundry::create([
                    'transaksi_id'    => $rental->id,
                    'produk_id'       => $item->product_id,
                    'status'          => \App\Models\Laundry::STATUS_MENUNGGU_LAUNDRY,
                    'dikembalikan_at' => $now,
                ]);
            }

            // ── SIMPAN KE TABEL RENTAL_RETURNS ────────────────────────────
            RentalReturn::create([
                'rental_id'    => $rental->id,
                'returned_at'  => $today->toDateString(),
                'late_days'    => $overdueDays,
                'late_fee'     => $lateFee,
                'condition'    => $condition,
                'return_notes' => $returnNotes,
            ]);

            // ── UPDATE KOLOM DI TABEL RENTALS ─────────────────────────────
            $totalWithFees = $rental->total_amount + $lateFee;

            $rental->update([
                'rental_status'      => Rental::STATUS_RETURNED,
                'actual_return_date' => $today->toDateString(),
                'returned_at'        => $now,
                'return_condition'   => $condition,
                'return_notes'       => $returnNotes,
                'late_fee'           => $lateFee,
                'overdue_days'       => $overdueDays,
                'total_amount'       => $totalWithFees,
            ]);

            // ── KEMBALIKAN JAMINAN ────────────────────────────────────────
            $rental->guarantees()->update([
                'status'      => 'returned',
                'returned_at' => $now,
            ]);

            $this->logActivity(
                'return_rental',
                $rental,
                "Pengembalian {$rental->invoice_number}" .
                ($overdueDays > 0
                    ? " (telat {$overdueDays} hari, denda Rp " . number_format($lateFee, 0, ',', '.') . ")"
                    : "") .
                " | Kondisi: {$condition}"
            );

            return $rental->fresh();
        });
    }

    public function updateOverdueRentals(): int
    {
        return Rental::where('rental_status', Rental::STATUS_ACTIVE)
            ->whereDate('return_due_date', '<', now('Asia/Jakarta')->toDateString())
            ->update(['rental_status' => Rental::STATUS_OVERDUE]);
    }

    public function generateQrCode(Rental $rental): void
    {
        $qrData   = route('rentals.scan', $rental->invoice_number);
        $path     = 'qrcodes/rentals/' . $rental->invoice_number . '.svg';
        $fullPath = storage_path('app/public/' . $path);

        if (!file_exists(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0755, true);
        }

        $svg = QrCode::format('svg')->size(300)->margin(2)->generate($qrData);
        file_put_contents($fullPath, $svg);

        $rental->update(['qr_code' => $path]);
    }

    protected function logActivity(string $action, Rental $rental, string $description): void
    {
        ActivityLog::create([
            'user_id'     => Auth::id(),
            'branch_id'   => Auth::user()?->branch_id,
            'action'      => $action,
            'model_type'  => Rental::class,
            'model_id'    => $rental->id,
            'description' => $description,
            'ip_address'  => request()->ip(),
            'user_agent'  => request()->userAgent(),
        ]);
    }
}