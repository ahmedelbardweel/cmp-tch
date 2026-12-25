<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SystemEventNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, string>  $details
     */
    public function __construct(
        public readonly string $actionKey,
        public readonly string $subjectLine,
        public readonly string $titleLine,
        public readonly string $bodyLine,
        public readonly array $details = [],
        public readonly ?string $actionUrl = null,
        public readonly ?string $actionText = null,
        public readonly string $localeCode = 'ar',
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subjectLine)
            ->view('emails.system-notification', [
                'locale' => $this->localeCode,
                'subject' => $this->subjectLine,
                'title' => $this->titleLine,
                'body' => $this->bodyLine,
                'details' => $this->details,
                'actionUrl' => $this->actionUrl,
                'actionText' => $this->actionText,
            ]);
    }
}
