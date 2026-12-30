<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class PaymentGateway extends Model
{
    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'mode',
        'is_active',
        'config',
        'sort_order',
    ];

    /** Holds the secret key; pages get publicConfig() instead */
    protected $hidden = ['config'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** The secret key is encrypted in the database. One saved before that is still read as it is. */
    protected function config(): Attribute
    {
        return Attribute::make(
            get: function (?string $value) {
                $config = json_decode((string) $value, true) ?: [];
                if (! empty($config['secret_key'])) {
                    try {
                        $config['secret_key'] = Crypt::decryptString($config['secret_key']);
                    } catch (DecryptException) {
                        // Saved before the keys were encrypted
                    }
                }

                return $config;
            },
            set: function (?array $config) {
                if (! empty($config['secret_key'])) {
                    $config['secret_key'] = Crypt::encryptString($config['secret_key']);
                }

                return json_encode($config ?? []);
            },
        )->withoutObjectCaching();
    }

    /** @return array{api_id: string, has_secret: bool} what the settings page may know */
    public function publicConfig(): array
    {
        return ['api_id' => (string) ($this->config['api_id'] ?? ''), 'has_secret' => ! empty($this->config['secret_key'])];
    }

    /** The details typed in the settings page. An empty secret key means "keep the saved one". */
    public function withTyped(?array $typed): array
    {
        return [
            'api_id' => trim((string) ($typed['api_id'] ?? $this->config['api_id'] ?? '')),
            'secret_key' => trim((string) ($typed['secret_key'] ?? '')) ?: ($this->config['secret_key'] ?? ''),
        ];
    }
}
