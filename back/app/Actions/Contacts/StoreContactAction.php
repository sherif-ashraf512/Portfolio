<?php

namespace App\Actions\Contacts;

use App\Enums\ContactStatus;
use App\Models\Contact;
use App\Notifications\NewContactMessage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

class StoreContactAction
{
    /**
     * Saves the message, then tells the owner by email.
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
            try {
                Notification::route('mail', $owner)->notify(new NewContactMessage($contact));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $contact;
    }
}
