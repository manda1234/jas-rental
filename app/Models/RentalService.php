<?php

namespace App\Services;

use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\Product;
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
    public function generateInvoiceNumber(int $branchId): string
    {
        $prefix = 'INV';
        $date = now()->format('Ymd');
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
        $date = now()->format('Ymd');
        $last = Payment::where('payment_number', 'like', "{$prefix}{$date}%")
            ->orderBy('id', 'desc')
            ->first();
        $sequence = $last ? (int) substr($last->payment_number, -4) + 1 : 1;
        return $prefix . $date . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    public function createRental(array $data): Rental
    {
        return DB::transaction(function () use ($data) {
            $user = Auth::user();

            // Calculate subtotal
            $subtotal = 0;
            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $subtotal += $product->rental_price * $item['quantity'] * $data['duration_days'];
            }

            $discount = $data['discount'] ?? 0;
            $totalAmount = $subtotal - $discount;

            // Create rental
            $rental = Rental::create([
                'invoice_number' => $this->generateInvoiceNumber($user->branch_id),
                'branch_id'      => $user->branch_id,
                'customer_id'    => $data['customer_id'],
                'created_by'     => $user->id,
                'rental_date'    => $data['rental_date'],
                'return_due_date' => Carbon::parse($data['rental_date'])->addDays($data['duration_days']),
                'duration_days'  => $data['duration_days'],
                'subtotal'       => $subtotal,
                'discount'       => $discount,
                'total_amount'   => $totalAmount,
                'paid_amount'    => 0,
                'payment_status' => Rental::PAYMENT_UNPAID,
                'rental_status'  => Rental::STATUS_WAITING,
                'notes'          => $data['notes'] ?? null,
            ]);

            // Create rental items & reduce stock
            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $itemSubtotal = $product->rental_price * $item['quantity'] * $data['duration_days'];

                RentalItem::create([
                    'rental_id'    => $rental->id,
                    'product_id'   => $product->id,
                    'product_name' => $product->name,
                    'product_size' => $product->size,
                    'product_color' => $product->color,
                    'quantity'     => $item['quantity'],
                    'price_per_day' => $product->rental_price,
                    'duration_days' => $data['duration_days'],
                    'subtotal'     => $itemSubtotal,
                ]);

                // Reduce stock
                $product->decrement('stock_available', $item['quantity']);
                if ($product->stock_available <= 0) {
                    $product->update(['status' => 'rented']);
                }
            }

            // Create guarantee
            if (!empty($data['guarantee'])) {
                Guarantee::create([
                    'rental_id'      => $rental->id,
                    'type'           => $data['guarantee']['type'],
                    'id_number'      => $data['guarantee']['id_number'] ?? null,
                    'id_name'        => $data['guarantee']['id_name'] ?? null,
                    'deposit_amount' => $data['guarantee']['deposit_amount'] ?? 0,
                    'description'    => $data['guarantee']['description'] ?? null,
                    'status'         => 'held',
                ]);
            }

            // Generate QR code
            $this->generateQrCode($rental);

            // Log activity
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
                'amount'           => $data['amount'],
                'method'           => $data['method'],
                'reference_number' => $data['reference_number'] ?? null,
                'type'             => $data['type'] ?? 'rental',
                'notes'            => $data['notes'] ?? null,
                'paid_at'          => now(),
            ]);

            $newPaidAmount = $rental->paid_amount + $data['amount'];
            $rental->update([
                'paid_amount'    => $newPaidAmount,
                'payment_status' => $newPaidAmount >= $rental->total_amount ? 'paid' : 'partial',
                'rental_status'  => $newPaidAmount >= $rental->total_amount
                    ? Rental::STATUS_ACTIVE
                    : $rental->rental_status,
            ]);

            $this->logActivity('process_payment', $rental, "Pembayaran {$payment->payment_number} sebesar Rp " . number_format($data['amount'], 0, ',', '.'));

            return $payment;
        });
    }

    public function processReturn(Rental $rental, array $data = []): Rental
    {
        return DB::transaction(function () use ($rental, $data) {
            $now = now();
            $lateFee = 0;

            // Calculate late fee if overdue
            if ($rental->return_due_date->lt($now)) {
                $overdueDays = $rental->return_due_date->diffInDays($now);
                $dailyRate = $rental->subtotal / $rental->duration_days;
                $lateFee = $dailyRate * $overdueDays * 0.5; // 50% per overdue day
            }

            // Update rental items
            foreach ($rental->items as $item) {
                $returnData = collect($data['items'] ?? [])
                    ->firstWhere('rental_item_id', $item->id);

                $condition = $returnData['condition'] ?? 'good';
                $damageFee = $returnData['damage_fee'] ?? 0;

                $item->update([
                    'is_returned'      => true,
                    'returned_at'      => $now,
                    'return_condition' => $condition,
                    'damage_fee'       => $damageFee,
                    'return_notes'     => $returnData['notes'] ?? null,
                ]);

                // Restore stock
                $item->product->increment('stock_available', $item->quantity);
                if ($item->product->status === 'rented' && $item->product->stock_available > 0) {
                    $item->product->update(['status' => 'available']);
                }
            }

            // Update guarantee status
            $rental->guarantees()->update(['status' => 'returned', 'returned_at' => $now]);

            // Update rental
            $totalWithFees = $rental->total_amount + $lateFee;
            $rental->update([
                'rental_status'      => Rental::STATUS_RETURNED,
                'actual_return_date' => $now->toDateString(),
                'returned_at'        => $now,
                'late_fee'           => $lateFee,
                'total_amount'       => $totalWithFees,
            ]);

            $this->logActivity('return_rental', $rental, "Pengembalian {$rental->invoice_number}");

            return $rental->fresh();
        });
    }

    public function generateQrCode(Rental $rental): void
    {
        $qrData = route('rentals.scan', $rental->invoice_number);
        $path = 'qrcodes/rentals/' . $rental->invoice_number . '.svg';
        $fullPath = storage_path('app/public/' . $path);

        if (!file_exists(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0755, true);
        }

        $svg = QrCode::format('svg')->size(200)->generate($qrData);
        file_put_contents($fullPath, $svg);

        $rental->update(['qr_code' => $path]);
    }

    public function updateOverdueRentals(): int
    {
        return Rental::where('rental_status', Rental::STATUS_ACTIVE)
            ->where('return_due_date', '<', now()->toDateString())
            ->update(['rental_status' => Rental::STATUS_OVERDUE]);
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
