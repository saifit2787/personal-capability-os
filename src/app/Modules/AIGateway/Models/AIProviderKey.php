<?php

namespace App\Modules\AIGateway\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIProviderKey extends Model
{
    protected $table = 'ai_provider_keys';

    protected $fillable = [
        'provider_id',
        'label',
        'api_key',
        'priority',
        'is_active',
        'cooldown_until',
        'last_test_status',
        'last_test_at',
        'last_error',
    ];

    protected $attributes = [
        'priority' => 1,
        'is_active' => true,
    ];

    protected $casts = [
        'api_key' => 'encrypted',
        'priority' => 'integer',
        'is_active' => 'boolean',
        'cooldown_until' => 'datetime',
        'last_test_at' => 'datetime',
    ];

    // Key asli (plaintext maupun ciphertext) tidak pernah ikut ke JSON/array.
    protected $hidden = ['api_key'];

    // Satu-satunya representasi key yang boleh dikirim ke frontend.
    protected $appends = ['masked_key'];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AIProvider::class, 'provider_id');
    }

    /** Format masking: ••••abcd (4 karakter terakhir). */
    public static function maskString(?string $key): string
    {
        $key = trim((string) $key);

        if ($key === '') {
            return '••••';
        }

        return '••••'.substr($key, -4);
    }

    protected function maskedKey(): Attribute
    {
        return Attribute::get(function (): string {
            try {
                return static::maskString($this->api_key);
            } catch (DecryptException) {
                // APP_KEY berubah/tidak cocok: jangan crash, tapi tandai tidak terbaca.
                return '••••????';
            }
        });
    }

    /** Alias kompatibel dengan kode lama. */
    public function masked(): string
    {
        return $this->masked_key;
    }

    /** Key aktif yang tidak sedang cooldown (dipakai Tahap 2 & 5). */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $q) {
                $q->whereNull('cooldown_until')
                    ->orWhere('cooldown_until', '<=', now());
            });
    }

    public function isInCooldown(): bool
    {
        return $this->cooldown_until !== null && $this->cooldown_until->isFuture();
    }
}
