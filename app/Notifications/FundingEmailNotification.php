<?php

namespace App\Notifications;

use App\Notifications\Concerns\UsesEmailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aspirant funding emails. Each one is an admin-editable template (see
 * SettingService::NOTIFICATION_EMAILS), filled with the given placeholders.
 */
class FundingEmailNotification extends Notification implements ShouldQueue
{
    use Queueable, UsesEmailTemplate;

    public int $tries = 3;

    public function __construct(
        public readonly string $templateKey,
        public readonly array $placeholders
    ) {}

    public function via(object $notifiable): array
    {
        return $this->template($this->templateKey) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $template = $this->template($this->templateKey);
        $map = array_map(fn ($value) => e((string) $value), $this->placeholders);

        return (new MailMessage)
            ->subject(html_entity_decode($this->fill($template['subject'], $map), ENT_QUOTES))
            ->view('emails.notification', [
                'body' => $this->fill($template['body'], $map),
            ]);
    }
}
