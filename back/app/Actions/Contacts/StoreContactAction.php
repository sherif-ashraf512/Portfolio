<?php

namespace App\Actions\Contacts;

use App\Enums\ContactStatus;
use App\Models\Contact;
use App\Notifications\ContactReceived;
use App\Notifications\NewContactMessage;
use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

class StoreContactAction
{
    /**
     * Saves the message, then emails the owner, and a confirmation to the visitor.
     * A mail failure is reported but never fails the visitor's request:
     * the message is already safely stored.
     *
     * @param  array{name: string, email: string, whatsapp?: ?string, message: string}  $data
     */
    public function execute(array $data, ?string $ip, ?string $userAgent, ?string $locale): Contact
    {
        $contact = Contact::create([
            ...$data,
            'status' => ContactStatus::New,
            'locale' => $locale,
            'ip_address' => $ip,
            'user_agent' => $userAgent ? Str::limit($userAgent, 250, '') : null,
        ]);

        if ($owner = config('portfolio.owner_email')) {
            $this->send($owner, new NewContactMessage($contact));
        }

        // one confirmation per address per hour, so the form can't be used to flood an inbox
        if (config('portfolio.auto_reply') && Cache::add('contact-ack:'.sha1(Str::lower($contact->email)), true, now()->addHour())) {
            $this->send($contact->email, new ContactReceived($contact));
        }

        return $contact;
    }

    private function send(string $to, BaseNotification $notification): void
    {
        try {
            Notification::route('mail', $to)->notify($notification);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
