<?php

namespace App\Notifications;

use App\Models\Contact;
use App\Support\SiteSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * An email to someone who wrote through the contact form, in the language they were browsing in.
 *
 * Anyone can type any address into the form, so these emails never repeat what was
 * written in it: otherwise the form could be used to send someone else's text.
 */
abstract class VisitorMail extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Contact $contact) {}

    /** @return array{title: string, lines: array<int, string>, note: string} */
    abstract protected function text(bool $ar): array;

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ar = $this->contact->locale !== 'en';
        $settings = app(SiteSettings::class)->all();
        $site = rtrim(trim(explode(',', (string) config('portfolio.frontend_url'))[0]), '/');
        $home = $ar ? $site : "{$site}/en";
        $brand = (string) config($ar ? 'portfolio.brand_ar' : 'portfolio.brand');
        $digits = preg_replace('/\D/', '', (string) $settings['whatsapp']);
        $name = $this->safeName();
        $text = $this->text($ar);

        $mail = (new MailMessage)
            ->subject("{$text['title']} — {$brand}")
            ->from((string) config('mail.from.address'), $brand)
            ->view(['mail.visitor', 'mail.visitor-text'], [
                ...$text,
                'ar' => $ar,
                'brand' => $brand,
                'role' => $ar ? 'مهندس برمجيات' : 'Software Engineer',
                'greeting' => $ar
                    ? ($name ? "أهلاً {$name}،" : 'أهلاً،')
                    : ($name ? "Hi {$name}," : 'Hi,'),
                'work' => "{$home}#work",
                'workLabel' => $ar ? 'شوف أعمالي' : 'See my work',
                'wa' => strlen($digits) >= 8 ? "https://wa.me/{$digits}" : null,
                'waLabel' => $ar ? 'واتساب' : 'WhatsApp',
                'home' => $home,
                'site' => $site,
            ]);

        // answering this email reaches the owner
        $replyTo = $settings['email'] ?: config('portfolio.owner_email');

        return $replyTo ? $mail->replyTo($replyTo, $brand) : $mail;
    }

    /** The typed name, unless it looks like it carries a link or an address. */
    private function safeName(): ?string
    {
        $name = $this->contact->name;

        return mb_strlen($name) <= 60 && ! preg_match('~https?:|www\.|[@/<>]|\.\p{L}{2,}~iu', $name) ? $name : null;
    }
}
