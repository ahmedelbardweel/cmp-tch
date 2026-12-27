<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\InAppNotification;
use App\Models\NotificationBroadcast;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use App\Support\SiteLink;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManualNotificationService
{
    public function __construct(private readonly MailOutbox $outbox) {}

    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:2000'],
            'type' => ['required', 'in:info,success,warning,danger'],
            'channel' => ['required', 'in:site,email,both'],
            'target_type' => ['required', 'in:all,role,user'],
            'target_role_id' => ['nullable', 'required_if:target_type,role', 'exists:roles,id'],
            'target_user_id' => ['nullable', 'required_if:target_type,user', 'exists:users,id'],
            'action_url' => ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, Closure $fail) {
                if (SiteLink::clean($value) === null) {
                    $fail(app()->getLocale() === 'ar'
                        ? 'اكتب رابط صفحة يبدأ بـ / مثل /library، أو رابطًا كاملًا يبدأ بـ https://'
                        : 'Enter a page that starts with / such as /library, or a full address that starts with https://');
                }
            }],
        ];
    }

    /**
     * @param  array{title: string, body: string, type: string, channel: string, target_type: string, target_role_id?: int|null, target_user_id?: int|null, action_url?: string|null}  $data
     */
    public function send(array $data, User $sender, Request $request): NotificationBroadcast
    {
        // A second press, or a page sent twice, must not reach everyone twice
        $key = 'broadcast:'.sha1(json_encode([$sender->id, $data]));
        if (! Cache::add($key, true, now()->addMinutes(2))) {
            throw ValidationException::withMessages(['title' => app()->getLocale() === 'ar'
                ? 'أرسلت هذا الإشعار نفسه قبل قليل. انتظر دقيقتين إن أردت إرساله مرة أخرى.'
                : 'You sent this same notification a moment ago. Wait two minutes if you want to send it again.']);
        }

        try {
            // Everyone or no one: a failure half way must not leave some people told
            return DB::transaction(fn () => $this->deliver($data, $sender, $request));
        } catch (\Throwable $e) {
            Cache::forget($key);

            throw $e;
        }
    }

    private function deliver(array $data, User $sender, Request $request): NotificationBroadcast
    {
        $recipients = $this->resolveRecipients(
            $data['target_type'],
            $data['target_role_id'] ?? null,
            $data['target_user_id'] ?? null,
        );
        $channel = $data['channel'];
        $link = SiteLink::clean($data['action_url'] ?? null);

        if ($channel !== 'email') {
            $row = [
                'sent_by' => $sender->id,
                'title' => $data['title'],
                'body' => $data['body'],
                'type' => $data['type'],
                'action_url' => $link,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            foreach ($recipients->chunk(500) as $chunk) {
                InAppNotification::insert($chunk->map(fn (User $user) => ['user_id' => $user->id, ...$row])->values()->all());
            }
        }

        if ($channel !== 'site') {
            // Turning emails off covers announcements, but not a message written to one person
            $readers = $recipients->filter(fn (User $user) => $user->email
                && ($data['target_type'] === 'user' || $user->email_notifications_enabled));

            foreach ($readers->groupBy(fn (User $user) => $user->mailLocale()) as $locale => $group) {
                $this->outbox->queue($group, new SystemEventNotification(
                    actionKey: 'notification.manual',
                    subjectLine: $data['title'],
                    titleLine: $data['title'],
                    bodyLine: $data['body'],
                    actionUrl: url($link ?? '/dashboard'),
                    actionText: match (true) {
                        $link === null => $locale === 'en' ? 'Open the platform' : 'فتح المنصة',
                        default => $locale === 'en' ? 'See the details' : 'عرض التفاصيل',
                    },
                    localeCode: $locale,
                    optional: $data['target_type'] !== 'user',
                ));
            }
        }

        $broadcast = NotificationBroadcast::create([
            'sent_by' => $sender->id,
            'title' => $data['title'],
            'body' => $data['body'],
            'type' => $data['type'],
            'channel' => $channel,
            'target_type' => $data['target_type'],
            'target_role_id' => $data['target_type'] === 'role' ? ($data['target_role_id'] ?? null) : null,
            'target_user_id' => $data['target_type'] === 'user' ? ($data['target_user_id'] ?? null) : null,
            'recipients_count' => $recipients->count(),
        ]);

        // Log activity without triggering a duplicate email
        ActivityLog::create([
            'actor_id' => $sender->id,
            'category' => 'notifications',
            'action' => 'notification.broadcast_sent',
            'target_type' => 'NotificationBroadcast',
            'target_id' => $broadcast->id,
            'description' => mb_substr("Sent {$channel} notification '{$data['title']}' to {$recipients->count()} user(s)", 0, 255),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'channel' => $channel,
                'target_type' => $data['target_type'],
                'recipients_count' => $recipients->count(),
            ],
            'created_at' => now(),
        ]);

        return $broadcast;
    }

    /**
     * @return Collection<int, User>
     */
    private function resolveRecipients(string $targetType, ?int $roleId, ?int $userId): Collection
    {
        return match ($targetType) {
            'user' => User::where('id', $userId)->get(),
            'role' => User::where('role_id', $roleId)->where('is_active', true)->get(),
            default => User::where('is_active', true)->get(),
        };
    }
}
