<!DOCTYPE html>
<html lang="en" dir="{{ ($rtl ?? false) ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>New message from {{ $contact->name }}</title>
</head>
<body style="margin:0;padding:0;background:#f1e9d8;font-family:-apple-system,'Segoe UI',Roboto,Arial,sans-serif;color:#0e1a33;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ \Illuminate\Support\Str::limit($contact->message, 90) }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1e9d8;padding:32px 12px;">
<tr><td align="center">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
    <tr><td style="background:#0e1a33;border-radius:8px 8px 0 0;padding:22px 28px;">
      <table role="presentation" cellpadding="0" cellspacing="0"><tr>
        <td valign="middle">@include('mail.logo')</td>
        <td width="14"></td>
        <td valign="middle">
          <span style="font-size:13px;letter-spacing:.14em;text-transform:uppercase;color:#e0a060;font-weight:700;">{{ $brand }}</span>
          <div style="font-size:20px;font-weight:700;color:#f7f2e6;margin-top:4px;">New message from your portfolio</div>
        </td>
      </tr></table>
    </td></tr>
    <tr><td style="background:#f7f2e6;padding:28px;border-left:1px solid #d9ccb0;border-right:1px solid #d9ccb0;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
          <td width="48" valign="top">
            <div style="width:44px;height:44px;border-radius:50%;background:#b05a1a;color:#fff;font-size:19px;font-weight:700;line-height:44px;text-align:center;">{{ \Illuminate\Support\Str::upper(mb_substr($contact->name, 0, 1)) }}</div>
          </td>
          <td valign="middle" style="padding-left:12px;">
            <div style="font-size:17px;font-weight:700;">{{ $contact->name }}</div>
            <a href="mailto:{{ $contact->email }}" style="font-size:14px;color:#b05a1a;text-decoration:none;">{{ $contact->email }}</a>
            @if ($contact->whatsapp)
              <div style="font-size:14px;color:#4a566f;margin-top:2px;">WhatsApp: {{ $contact->whatsapp }}</div>
            @endif
          </td>
        </tr>
      </table>
      <div dir="auto" style="margin-top:22px;padding:18px 20px;background:#fff;border:1px solid #e3d8bf;border-radius:8px;border-left:4px solid #b05a1a;font-size:16px;line-height:1.7;white-space:pre-wrap;word-break:break-word;">{{ $contact->message }}</div>

      <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:24px;"><tr>
        <td style="background:#b05a1a;border-radius:6px;"><a href="mailto:{{ $contact->email }}?subject={{ rawurlencode('Re: your message') }}" style="display:inline-block;padding:12px 22px;color:#fff;font-weight:700;font-size:15px;text-decoration:none;">Reply by email</a></td>
        @if ($wa)
          <td width="10"></td>
          <td style="border:1px solid #0e1a33;border-radius:6px;"><a href="{{ $wa }}" style="display:inline-block;padding:11px 20px;color:#0e1a33;font-weight:700;font-size:15px;text-decoration:none;">WhatsApp</a></td>
        @endif
      </tr></table>
    </td></tr>
    <tr><td style="background:#ebe1c9;border:1px solid #d9ccb0;border-top:0;border-radius:0 0 8px 8px;padding:14px 28px;font-size:12px;color:#6b7387;">
      Received {{ $contact->created_at->format('D, d M Y · H:i') }}@if ($admin) · <a href="{{ $admin }}" style="color:#6b7387;">Open dashboard</a>@endif
    </td></tr>
  </table>
</td></tr>
</table>
</body>
</html>
