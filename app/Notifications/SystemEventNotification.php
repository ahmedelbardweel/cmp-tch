<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Every email the site sends. All of them share one design: resources/views/emails/message*.blade.php */
class SystemEventNotification extends Notification
{
    /**
     * @param  array<string, string>  $details  label => value
     * @param  ?string  $code  shown large, for one-time codes
     * @param  ?string  $note  small print under the button
     * @param  bool  $optional  whether the person can turn this kind of message off in their profile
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
        public readonly ?string $code = null,
        public readonly ?string $note = null,
        public readonly bool $optional = false,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isAr = $this->localeCode === 'ar';

        return (new MailMessage)
            ->from(config('mail.from.address'), $isAr ? 'معلم الحاسب' : 'Computer Teacher')
            ->subject($this->subjectLine)
            ->view(['emails.message', 'emails.message-text'], [
                'isAr' => $isAr,
                'brand' => $isAr ? 'معلم الحاسب' : 'Computer Teacher',
                'subject' => $this->subjectLine,
                'title' => $this->titleLine,
                'body' => $this->bodyLine,
                'details' => $this->details,
                'actionUrl' => $this->actionUrl,
                'actionText' => $this->actionText,
                'code' => $this->code,
                'note' => $this->note,
                'optional' => $this->optional,
            ]);
    }
}
