<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * A13: the base for every Pegay notification. Each one is queued and sent by mail
 * (MAIL_MAILER=log in development, so they land in storage/logs/laravel.log).
 *
 * `key()` matches a row of `notification_types` (NotificationTypeSeeder::TYPES), which is how
 * NotifySubscribers checks the user's A11 preference before anything is sent.
 */
abstract class PegayNotification extends Notification implements ShouldQueue
{
    use Queueable;

    abstract public static function key(): string;

    abstract protected function subject(): string;

    /**
     * @return list<string>
     */
    abstract protected function lines(object $notifiable): array;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->subject())
            ->greeting("Hi {$notifiable->full_name},");

        foreach ($this->lines($notifiable) as $line) {
            $message->line($line);
        }

        return $message->salutation('Thank you for helping redirect surplus food. Pegay');
    }

    /**
     * How a claimer is named to a vendor: the charity's name, or the person's name (VendorClaimResource).
     */
    protected function claimerName(?User $claimer): string
    {
        return $claimer?->charityProfile?->charity_name ?? $claimer?->full_name ?? 'Someone';
    }

    /**
     * A time as people in the Philippines read it, e.g. "Dec 15, 5:30 PM".
     */
    protected function clock(?Carbon $time): string
    {
        return $time === null
            ? 'soon'
            : $time->copy()->timezone((string) config('pegay.standing_pickups.timezone', 'Asia/Manila'))->format('M j, g:i A');
    }
}
