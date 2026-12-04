<?php

namespace App\Notifications;

use App\Models\Contact;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewContactMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Contact $contact) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $c = $this->contact;
        $digits = preg_replace('/\D/', '', (string) $c->whatsapp);
        $front = rtrim(trim(explode(',', (string) config('portfolio.frontend_url'))[0]), '/');

        return (new MailMessage)
            ->subject("New message from {$c->name}")
            // hitting "Reply" in your mail app answers the visitor directly
            ->replyTo($c->email, $c->name)
            ->view(
                ['mail.new-contact', 'mail.new-contact-text'],
                [
                    'contact' => $c,
                    'brand' => config('portfolio.brand', config('app.name')),
                    'wa' => strlen($digits) >= 8 ? "https://wa.me/{$digits}" : null,
                    'admin' => $front ? "{$front}/admin#messages" : null,
                    'site' => $front,
                ],
            );
    }
}
