<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification as Notifications;

/** One message to one person. Encrypted, because some messages carry a sign-in link. */
class SendMail implements ShouldBeEncrypted, ShouldQueue
{
    use InteractsWithQueue, SerializesModels;

    /** The account may be deleted before its message goes out */
    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public readonly User|AnonymousNotifiable $recipient,
        public readonly Notification $message,
    ) {}

    public function handle(): void
    {
        Notifications::sendNow($this->recipient, $this->message);
    }
}
