{{-- Travels inside the email, so it shows without "load remote images". The URL is only for previews, where there is no message to attach to. --}}
<img src="{{ isset($message) ? $message->embed(resource_path('images/mail-logo.png')) : $site.'/icon-192.png' }}" width="52" height="52" alt="{{ $brand }}" style="display:block;border:1px solid #e0a060;border-radius:12px;">
