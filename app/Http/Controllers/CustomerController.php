<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $user  = Auth::user();
        $query = Customer::with('branch')
            ->when(!$user->isSuperAdmin(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($request->search, fn($q) => $q->where(function ($q2) use ($request) {
                $q2->where('name', 'like', "%{$request->search}%")
                   ->orWhere('phone', 'like', "%{$request->search}%")
                   ->orWhere('id_number', 'like', "%{$request->search}%");
            }))
            ->when($request->blacklisted !== null, fn($q) => $q->where('is_blacklisted', $request->blacklisted === '1'))
            ->latest();

        $customers = $query->paginate(15)->withQueryString();
        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:150',
            'phone'        => 'required|string|max:20',
            'email'        => 'nullable|email|max:100',
            'address'      => 'nullable|string',
            'id_number'    => 'nullable|string|max:50',
            'chest'        => 'nullable|string|max:10',
            'waist'        => 'nullable|string|max:10',
            'hip'          => 'nullable|string|max:10',
            'height'       => 'nullable|string|max:10',
            'weight'       => 'nullable|string|max:10',
            'suit_size'    => 'nullable|string|max:10',
            'shirt_size'   => 'nullable|string|max:10',
            'trouser_size' => 'nullable|string|max:10',
            'shoe_size'    => 'nullable|string|max:10',
            'body_notes'   => 'nullable|string',
            'notes'        => 'nullable|string',
            'photo'        => 'nullable|image|max:2048',
            'id_photo'     => 'nullable|image|max:2048',
        ]);

        $data['branch_id'] = Auth::user()->branch_id;

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('customers/photos', 'public');
        }
        if ($request->hasFile('id_photo')) {
            $data['id_photo'] = $request->file('id_photo')->store('customers/id-photos', 'public');
        }

        $customer = Customer::create($data);
        return redirect()->route('customers.show', $customer)->with('success', 'Customer berhasil ditambahkan!');
    }

    public function show(Customer $customer)
    {
        // Batasi sales/admin hanya bisa lihat customer cabangnya sendiri
        if (!Auth::user()->isSuperAdmin() && $customer->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Anda tidak memiliki akses ke data customer ini.');
        }

        $customer->load(['branch', 'rentals' => fn($q) => $q->with(['items'])->latest()->limit(10)]);
        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        if (!Auth::user()->isSuperAdmin() && $customer->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Anda tidak memiliki akses ke data customer ini.');
        }

        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        if (!Auth::user()->isSuperAdmin() && $customer->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Anda tidak memiliki akses ke data customer ini.');
        }

        $data = $request->validate([
            'name'        => 'required|string|max:150',
            'phone'       => 'required|string|max:20',
            'email'       => 'nullable|email|max:100',
            'address'     => 'nullable|string',
            'id_number'   => 'nullable|string|max:50',
            'chest'       => 'nullable|string|max:10',
            'waist'       => 'nullable|string|max:10',
            'suit_size'   => 'nullable|string|max:10',
            'notes'       => 'nullable|string',
            'photo'       => 'nullable|image|max:2048',
            'id_photo'    => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            if ($customer->photo) Storage::disk('public')->delete($customer->photo);
            $data['photo'] = $request->file('photo')->store('customers/photos', 'public');
        }

        $customer->update($data);
        return redirect()->route('customers.show', $customer)->with('success', 'Data customer berhasil diperbarui!');
    }

    public function toggleBlacklist(Request $request, Customer $customer)
    {
        if (!Auth::user()->isSuperAdmin() && $customer->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Anda tidak memiliki akses ke data customer ini.');
        }

        $customer->update([
            'is_blacklisted'   => !$customer->is_blacklisted,
            'blacklist_reason' => $request->reason,
        ]);

        $msg = $customer->is_blacklisted
            ? 'Customer berhasil di-blacklist.'
            : 'Customer berhasil dihapus dari blacklist.';

        return back()->with('success', $msg);
    }

    public function destroy(Customer $customer)
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403);
        }

        $customer->delete();
        return redirect()->route('customers.index')->with('success', 'Customer berhasil dihapus.');
    }
// ✅ SESUDAH
public function search(Request $request)
{
    $customers = Customer::where('branch_id', Auth::user()->branch_id)
        ->where('is_blacklisted', false)
        ->where(function ($q) use ($request) {
            $q->where('name', 'like', "%{$request->q}%")
              ->orWhere('phone', 'like', "%{$request->q}%");
        })
        ->limit(10)
        ->get()
        ->map(fn($c) => [
            'id'    => $c->id,
            'name'  => $c->name,
            'phone' => $c->phone,
            'photo' => $c->photo_url,
            'nik'   => $c->id_number, // ← tambahkan ini
        ]);

    return response()->json($customers);
}
}