<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class Merchant extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'business_name', 'business_email', 'phone', 'password',
        'api_key', 'secret_key', 'webhook_url', 'rate_limit',
        'available_balance', 'pending_balance', 'withdrawn_balance',
        'status', 'kyc_status', 'email_verified_at', 'email_verification_token',
        'business_type', 'business_category', 'business_address',
        'website', 'business_description',
        'city', 'state', 'country', 'slug',
        'notification_preferences', 'ip_whitelist',
        'totp_secret', 'totp_enabled',
    ];

    protected $hidden = ['password', 'remember_token', 'secret_key', 'totp_secret'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'available_balance' => 'decimal:2',
            'pending_balance' => 'decimal:2',
            'withdrawn_balance' => 'decimal:2',
            'business_type' => 'string',
            'notification_preferences' => 'array',
            'rate_limit' => 'integer',
            'ip_whitelist' => 'array',
            'totp_enabled' => 'boolean',
        ];
    }

    /**
     * Use slug for route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Boot method to auto-generate slugs.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($merchant) {
            if (!$merchant->slug) {
                $baseSlug = Str::slug($merchant->business_name);
                $slug = $baseSlug ?: 'merchant';
                $count = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $count++;
                }
                $merchant->slug = $slug;
            }
        });

        static::updating(function ($merchant) {
            if ($merchant->isDirty('business_name') && !$merchant->isDirty('slug')) {
                $baseSlug = Str::slug($merchant->business_name);
                $slug = $baseSlug ?: 'merchant';
                $count = 1;
                while (static::where('slug', $slug)->where('id', '!=', $merchant->id)->exists()) {
                    $slug = $baseSlug . '-' . $count++;
                }
                $merchant->slug = $slug;
            }
        });
    }

    public function kyc() { return $this->hasOne(MerchantKyc::class); }
    public function customers() { return $this->hasMany(Customer::class); }
    public function virtualAccounts() { return $this->hasMany(VirtualAccount::class); }
    public function transactions() { return $this->hasMany(Transaction::class); }
    public function walletLedgers() { return $this->hasMany(WalletLedger::class); }
    public function withdrawals() { return $this->hasMany(Withdrawal::class); }
    public function apiKeys() { return $this->hasMany(ApiKey::class); }
    public function webhookLogs() { return $this->hasMany(WebhookLog::class); }
    public function apiLogs() { return $this->hasMany(ApiLog::class); }
    public function notifications() { return $this->hasMany(MerchantNotification::class); }

    public function isActive(): bool { return $this->status === 'active'; }
    public function isKycApproved(): bool { return $this->kyc_status === 'approved'; }
}
