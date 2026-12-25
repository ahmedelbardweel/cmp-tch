<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = [
        'user_id',
        'device_id',
        'name',
        'token',
        'last_used_at',
        'expires_at',
        'revoked_at',
    ];

    protected $hidden = [
        'token',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(UserDevice::class, 'device_id');
    }

    public function isValid(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * @return array{plainTextToken: string, model: self}
     */
    public static function issue(User $user, ?UserDevice $device = null, string $name = 'api', ?int $days = 30): array
    {
        $plain = Str::random(60);

        $model = self::create([
            'user_id' => $user->id,
            'device_id' => $device?->id,
            'name' => $name,
            'token' => hash('sha256', $plain),
            'expires_at' => $days ? now()->addDays($days) : null,
        ]);

        return [
            'plainTextToken' => $model->id.'|'.$plain,
            'model' => $model,
        ];
    }

    public static function findByPlainText(string $plainText): ?self
    {
        $parts = explode('|', $plainText, 2);
        $raw = count($parts) === 2 ? $parts[1] : $plainText;

        $query = self::query()->where('token', hash('sha256', $raw));

        if (count($parts) === 2 && ctype_digit($parts[0])) {
            $query->where('id', (int) $parts[0]);
        }

        return $query->first();
    }
}
