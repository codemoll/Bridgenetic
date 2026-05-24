<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id', 'customer_name', 'customer_email',
        'customer_phone', 'date_of_birth', 'address',
        'city', 'country', 'external_customer_id', 'slug',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    /**
     * Get the route key name for Laravel route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Boot method to auto-generate slug from customer_name on create/update.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Customer $customer) {
            if (empty($customer->slug) && !empty($customer->customer_name)) {
                $customer->slug = static::generateUniqueSlug($customer->customer_name, $customer->merchant_id);
            }
        });

        static::updating(function (Customer $customer) {
            if ($customer->isDirty('customer_name') && !empty($customer->customer_name)) {
                $customer->slug = static::generateUniqueSlug($customer->customer_name, $customer->merchant_id, $customer->id);
            }
        });
    }

    /**
     * Generate a unique slug scoped to the merchant.
     * Appends a numeric suffix if a duplicate exists.
     */
    public static function generateUniqueSlug(string $name, int $merchantId, ?int $excludeId = null): string
    {
        $baseSlug = Str::slug($name);

        if (empty($baseSlug)) {
            $baseSlug = 'customer';
        }

        $slug = $baseSlug;
        $counter = 1;

        while (static::slugExistsForMerchant($slug, $merchantId, $excludeId)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if a slug already exists for the given merchant.
     */
    protected static function slugExistsForMerchant(string $slug, int $merchantId, ?int $excludeId = null): bool
    {
        $query = static::where('slug', $slug)->where('merchant_id', $merchantId);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    public function merchant() { return $this->belongsTo(Merchant::class); }
    public function virtualAccounts() { return $this->hasMany(VirtualAccount::class); }
    public function transactions() { return $this->hasMany(Transaction::class); }

    public function getFirstNameAttribute(): string
    {
        return explode(' ', $this->customer_name)[0] ?? '';
    }

    public function getLastNameAttribute(): string
    {
        $parts = explode(' ', $this->customer_name);
        return $parts[1] ?? $parts[0] ?? '';
    }
}
