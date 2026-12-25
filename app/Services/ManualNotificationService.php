<?php

namespace App\Services;

use App\Models\InAppNotification;
use App\Models\NotificationBroadcast;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ManualNotificationService
{
    /**
     * @param  array{title: string, body: string, type: string, channel: string, target_type: string, target_role_id?: int|null, target_user_id?: int|null, action_url?: string|null}  $data
     */
    public function send(array $data, User $sender, Request $request): NotificationBroadcast
    {
        $recipients = $this->resolveRecipients(
            $data['target_type'],
            $data['target_role_id'] ?? null,
            $data['target_user_id'] ?? null,
        );

        $channel = $data['channel'];
        $sendSite = in_array($channel, ['site', 'both'], true);
        $sendEmail = in_array($channel, ['email', 'both'], true);
        $locale = app()->getLocale() === 'en' ? 'en' : 'ar';
        $isAr = $locale === 'ar';

        foreach ($recipients as $recipient) {
            if ($sendSite) {
                InAppNotification::create([
                    'user_id' => $recipient->id,
                    'sent_by' => $sender->id,
                    'title' => $data['title'],
                    'body' => $data['body'],
                    'type' => $data['type'],
                    'action_url' => ($data['action_url'] ?? null) ?: null,
                ]);
            }

            if ($sendEmail && ! empty($recipient->email)) {
                try {
                    $recipient->notify(new SystemEventNotification(
                        actionKey: 'notification.manual',
                        subjectLine: ($isAr ? '[معلم الحاسب] ' : '[Computer Teacher] ').$data['title'],
                        titleLine: $data['title'],
                        bodyLine: $data['body'],
                        details: [
                            $isAr ? 'المرسل' : 'From' => $sender->name,
                            $isAr ? 'الوقت' : 'Sent At' => now()->format('Y-m-d H:i'),
                        ],
                        actionUrl: ($data['action_url'] ?? null) ?: url('/dashboard'),
                        actionText: $isAr ? 'فتح المنصة' : 'Open Platform',
                        localeCode: $locale,
                    ));
                } catch (\Throwable $e) {
                    Log::warning('Manual email notification failed for recipient', [
                        'user_id' => $recipient->id,
                        'error' => $e->getMessage(),
                    ]);
                }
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
        \App\Models\ActivityLog::create([
            'actor_id' => $sender->id,
            'category' => 'notifications',
            'action' => 'notification.broadcast_sent',
            'target_type' => 'NotificationBroadcast',
            'target_id' => $broadcast->id,
            'description' => "Sent {$channel} notification '{$data['title']}' to {$recipients->count()} user(s)",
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
