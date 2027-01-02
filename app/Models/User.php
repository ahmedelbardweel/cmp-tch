<?php

namespace App\Models;

use App\Notifications\SystemEventNotification;
use App\Services\MailOutbox;
use App\Services\PrivateFileStorage;
use App\Support\SchemaReady;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /** Shown on a first visit until it is finished or skipped */
    public const TOURS = ['guide'];

    /** The first steps of a teacher: finished, and opened but not finished yet */
    public const START = 'start';

    public const START_OPEN = 'start-open';

    public const AVATAR_RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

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
        'avatar_path',
        'google_id',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    public const GENDERS = ['male', 'female'];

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
            'tours_seen' => 'array',
            'service_layout' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (User $user) => app(PrivateFileStorage::class)->delete($user->avatar_path));
    }

    /** False until an admin updates the database after this version is published */
    public static function avatarsReady(): bool
    {
        return SchemaReady::column('users', 'avatar_path');
    }

    /** False until an admin updates the database after this version is published */
    public static function gendersReady(): bool
    {
        return SchemaReady::column('users', 'gender');
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? app(PrivateFileStorage::class)->publicUrl($this->avatar_path) : null;
    }

    /** False until an admin updates the database after this version is published */
    public function hasTours(): bool
    {
        return array_key_exists('tours_seen', $this->getAttributes());
    }

    /**
     * The teacher's own order of the services, the hidden ones and the starred ones, by id.
     * Null until an admin updates the database after this version is published.
     *
     * @return array{order: list<int>, hidden: list<int>, starred: list<int>}|null
     */
    public function serviceLayout(): ?array
    {
        return array_key_exists('service_layout', $this->getAttributes())
            ? [...['order' => [], 'hidden' => [], 'starred' => []], ...Arr::except($this->service_layout ?? [], 'folders')]
            : null;
    }

    /**
     * The person's own folders of services, kept beside the order above and seen by nobody else. Null as above.
     *
     * @return list<array{id: string, name: string, types: list<int>}>|null
     */
    public function serviceFolders(): ?array
    {
        return array_key_exists('service_layout', $this->getAttributes()) ? $this->service_layout['folders'] ?? [] : null;
    }

    /** @return list<string> */
    public function unseenTours(): array
    {
        return $this->hasTours() ? array_values(array_diff(self::TOURS, $this->tours_seen ?? [])) : [];
    }

    public function hasSeen(string $key): bool
    {
        return in_array($key, $this->tours_seen ?? [], true);
    }

    /** Remembers a tour, or first steps, as finished */
    public function markSeen(string $key): void
    {
        if ($this->hasTours()) {
            $this->forceFill(['tours_seen' => array_values(array_unique([...($this->tours_seen ?? []), $key]))])->save();
        }
    }

    /** The setup steps open once for the site, for the first admin who signs in */
    public function needsSetup(): bool
    {
        return $this->isAdmin()
            && $this->hasTours()
            && ! static::where('role_id', $this->role_id)->get(['id', 'tours_seen'])
                ->contains(fn (User $admin) => $admin->hasSeen('setup'));
    }

    /** The language to write to this person in. The site is in Arabic only. */
    public function mailLocale(): string
    {
        return 'ar';
    }

    public function sendPasswordResetNotification($token): void
    {
        $isAr = $this->mailLocale() === 'ar';
        $minutes = config('auth.passwords.users.expire');

        $message = new SystemEventNotification(
            actionKey: 'auth.password_reset',
            subjectLine: $isAr ? 'تعيين كلمة مرور جديدة' : 'Set a new password',
            titleLine: $isAr ? 'تعيين كلمة مرور جديدة' : 'Set a new password',
            bodyLine: $isAr ? 'وصلنا طلب لتغيير كلمة مرور حسابك. اضغط الزر لاختيار كلمة جديدة.' : 'We were asked to change the password of your account. Use the button to choose a new one.',
            actionUrl: route('password.reset', ['token' => $token, 'email' => $this->email]),
            actionText: $isAr ? 'اختيار كلمة مرور جديدة' : 'Choose a new password',
            localeCode: $isAr ? 'ar' : 'en',
            note: $isAr
                ? "يعمل الرابط لمدة {$minutes} دقيقة. إن لم تطلب ذلك فتجاهل الرسالة، ولن يتغير شيء."
                : "The link works for {$minutes} minutes. If you did not ask for this, ignore this message and nothing will change.",
        );

        // The person is waiting for it, so it goes out now; if the mail server is busy it is tried again shortly
        $outbox = app(MailOutbox::class);
        if (! $outbox->sendNow($this, $message)) {
            $outbox->queue([$this], $message);
        }
    }

    public function sendEmailVerificationNotification(): void
    {
        $isAr = $this->mailLocale() === 'ar';
        $minutes = (int) config('auth.verification.expire', 60);

        app(MailOutbox::class)->queue([$this], new SystemEventNotification(
            actionKey: 'auth.verify_email',
            subjectLine: $isAr ? 'تأكيد بريدك الإلكتروني' : 'Confirm your email',
            titleLine: $isAr ? 'تأكيد بريدك الإلكتروني' : 'Confirm your email',
            bodyLine: $isAr ? 'اضغط الزر لتأكيد أن هذا البريد لك وإكمال تفعيل حسابك.' : 'Use the button to confirm that this address is yours and finish setting up your account.',
            actionUrl: URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes), [
                'id' => $this->getKey(),
                'hash' => sha1($this->getEmailForVerification()),
            ]),
            actionText: $isAr ? 'تأكيد البريد' : 'Confirm email',
            localeCode: $isAr ? 'ar' : 'en',
            note: $isAr ? "يعمل الرابط لمدة {$minutes} دقيقة. إن لم تنشئ حسابًا فتجاهل الرسالة." : "The link works for {$minutes} minutes. If you did not create an account, ignore this message.",
        ));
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

    /** Subjects the teacher picked for the "my subjects" page */
    public function teacherSubjects(): HasMany
    {
        return $this->hasMany(TeacherSubject::class);
    }

    /**
     * A teacher can hold several at once, such as a subject and a course.
     *
     * @return Collection<int, Subscription>
     */
    public function activeSubscriptions(): Collection
    {
        return $this->subscriptions()
            ->with(['plan', 'coupon'])
            ->where('status', Subscription::STATUS_ACTIVE)
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();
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
