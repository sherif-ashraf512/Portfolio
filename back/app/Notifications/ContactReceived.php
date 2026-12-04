<?php

namespace App\Notifications;

/** Sent right after the form: the message arrived. */
class ContactReceived extends VisitorMail
{
    protected function text(bool $ar): array
    {
        return $ar
            ? [
                'title' => 'رسالتك وصلتني',
                'lines' => ['شكراً إنك تواصلت معايا. رسالتك وصلتني، وهقراها وأرد عليك في أقرب وقت.', 'لو حابب تشوف شغلي لحد ما أرد، هتلاقيه على الموقع.'],
                'note' => 'ده رد تلقائي لأن حد كتب الإيميل ده في فورم التواصل على الموقع. لو مش انت، تجاهله.',
            ]
            : [
                'title' => 'I got your message',
                'lines' => ['Thanks for getting in touch. Your message has arrived, and I’ll read it and reply as soon as I can.', 'Meanwhile, you can have a look at my work on the site.'],
                'note' => 'This is an automatic reply because this address was entered in the contact form on the site. If it wasn’t you, ignore it.',
            ];
    }
}
