<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id', 'name', 'phone', 'email', 'address',
        'id_number', 'photo', 'id_photo',
        'chest', 'waist', 'hip', 'height', 'weight',
        'suit_size', 'shirt_size', 'trouser_size', 'shoe_size',
        'body_notes', 'notes', 'is_blacklisted', 'blacklist_reason',
    ];

    protected $casts = [
        'is_blacklisted' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo) {
            return asset('storage/' . $this->photo);
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=E8DED1&color=2B2B2B&size=128';
    }

    public function getTotalRentalsAttribute(): int
    {
        return $this->rentals()->count();
    }

    public function getActiveRentalsAttribute()
    {
        return $this->rentals()->whereIn('rental_status', ['active', 'overdue'])->get();
    }
}
