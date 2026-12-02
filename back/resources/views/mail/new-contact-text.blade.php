New message from {{ $contact->name }}

Email:    {{ $contact->email }}
@if ($contact->whatsapp)
WhatsApp: {{ $contact->whatsapp }}
@endif

{{ $contact->message }}

--
Received {{ $contact->created_at->format('D, d M Y H:i') }}
