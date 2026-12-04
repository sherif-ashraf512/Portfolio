<?php

namespace App\Notifications;

/** Sent when the owner marks the message as read in the dashboard. */
class ContactRead extends VisitorMail
{
    protected function text(bool $ar): array
    {
        return $ar
            ? [
                'title' => 'قريت رسالتك',
                'lines' => ['حبيت أعرّفك إني قريت رسالتك، وهتواصل معاك في أقرب وقت.', 'لو عندك أي تفاصيل زيادة، رد على الإيميل ده على طول.'],
                'note' => 'وصلك الإيميل ده لأن العنوان ده اتكتب في فورم التواصل على الموقع.',
            ]
            : [
                'title' => 'I’ve read your message',
                'lines' => ['Just to let you know that I’ve read your message, and I’ll be in touch with you soon.', 'If you have more details to add, simply reply to this email.'],
                'note' => 'You received this because this address was entered in the contact form on the site.',
            ];
    }
}
