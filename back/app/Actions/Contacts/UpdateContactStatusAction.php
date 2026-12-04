<?php

namespace App\Actions\Contacts;

use App\Enums\ContactStatus;
use App\Models\Contact;
use App\Notifications\ContactRead;
use Illuminate\Support\Facades\Notification;
use Throwable;

class UpdateContactStatusAction
{
    /**
     * Changes the status. The first time a new message is marked as read, its sender is told.
     * Marking it spam (or replied) sends nothing.
     */
    public function execute(Contact $contact, ContactStatus $status): Contact
    {
        $firstRead = $contact->status === ContactStatus::New && $status === ContactStatus::Read;

        $contact->update(['status' => $status]);

        // claimed in one query, so a double click can't send it twice
        if ($firstRead && config('portfolio.read_reply')
            && Contact::whereKey($contact->id)->whereNull('read_notified_at')->update(['read_notified_at' => now()])) {
            try {
                Notification::route('mail', $contact->email)->notify(new ContactRead($contact));
            } catch (Throwable $e) {
                report($e);
                Contact::whereKey($contact->id)->update(['read_notified_at' => null]); // it never left
            }
        }

        return $contact->refresh();
    }
}
