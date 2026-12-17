<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Validator;

abstract class NotificacionCorreo extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    final public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $channel === 'mail'
            && $notifiable instanceof User
            && $notifiable->is_active
            && Validator::make(
                ['email' => $notifiable->email],
                ['email' => ['required', 'email']],
            )->passes();
    }

    abstract public function toMail(object $notifiable): MailMessage;
}
