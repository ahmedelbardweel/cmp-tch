<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'phone',
        'password',
        'is_active',
        'email_notifications_enabled',
        'max_devices',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'email_notifications_enabled' => 'boolean',
            'max_devices' => 'integer',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /** @var list<string>|null Permissions already loaded for this instance */
    private ?array $permissionSlugs = null;

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function directPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permission')
            ->withPivot('type')
            ->withTimestamps();
    }

    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'actor_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function inAppNotifications(): HasMany
    {
        return $this->hasMany(InAppNotification::class);
    }

    public function bookmarkedContents(): BelongsToMany
    {
        return $this->belongsToMany(ContentItem::class, 'content_bookmarks')
            ->withTimestamps();
    }

    /** Subjects the teacher picked for the "my subjects" page */
    public function teacherSubjects(): HasMany
    {
        return $this->hasMany(TeacherSubject::class);
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->with(['plan', 'coupon'])
            ->where('status', Subscription::STATUS_ACTIVE)
            ->where('ends_at', '>', now())
            ->latest('ends_at')
            ->first();
    }

    public function isAdmin(): bool
    {
        return $this->role?->slug === Role::ADMIN;
    }

    public function hasRole(string $slug): bool
    {
        return $this->role?->slug === $slug;
    }

    /**
     * @return list<string>
     */
    public function effectivePermissions(): array
    {
        return $this->permissionSlugs ??= $this->loadEffectivePermissions();
    }

    /** Call after changing this user's role or permissions within the same request. */
    public function forgetPermissions(): static
    {
        $this->permissionSlugs = null;

        return $this;
    }

    public function refresh(): static
    {
        $this->forgetPermissions();

        return parent::refresh();
    }

    /**
     * @return list<string>
     */
    private function loadEffectivePermissions(): array
    {
        if ($this->isAdmin()) {
            return Permission::query()->pluck('slug')->all();
        }

        $rolePermissions = $this->role
            ? $this->role->permissions()->pluck('slug')->all()
            : [];

        $overrides = $this->directPermissions()->get(['permissions.slug', 'user_permission.type']);

        $granted = $overrides
            ->filter(fn ($p) => $p->pivot->type === 'grant')
            ->pluck('slug')
            ->all();

        $revoked = $overrides
            ->filter(fn ($p) => $p->pivot->type === 'revoke')
            ->pluck('slug')
            ->all();

        return array_values(array_diff(array_unique(array_merge($rolePermissions, $granted)), $revoked));
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return in_array($slug, $this->effectivePermissions(), true);
    }

    public function approvedDevicesCount(): int
    {
        return $this->devices()->where('status', UserDevice::STATUS_APPROVED)->count();
    }
}
