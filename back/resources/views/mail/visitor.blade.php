<!DOCTYPE html>
<html lang="{{ $ar ? 'ar' : 'en' }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>{{ $title }}</title>
</head>
<body dir="{{ $ar ? 'rtl' : 'ltr' }}" style="margin:0;padding:0;background:#f1e9d8;font-family:-apple-system,'Segoe UI',Tahoma,Arial,sans-serif;color:#0e1a33;text-align:{{ $ar ? 'right' : 'left' }};">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $lines[0] }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1e9d8;padding:32px 12px;">
<tr><td align="center">
  <table role="presentation" dir="{{ $ar ? 'rtl' : 'ltr' }}" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;text-align:{{ $ar ? 'right' : 'left' }};">
    <tr><td style="background:#0e1a33;border-radius:8px 8px 0 0;padding:22px 28px;">
      <table role="presentation" cellpadding="0" cellspacing="0"><tr>
        <td valign="middle">@include('mail.logo')</td>
        <td width="14"></td>
        <td valign="middle">
          <div style="font-size:18px;font-weight:700;color:#f7f2e6;">{{ $brand }}</div>
          <div style="font-size:13px;color:#e0a060;margin-top:2px;">{{ $role }}</div>
        </td>
      </tr></table>
    </td></tr>
    <tr><td style="background:#f7f2e6;padding:30px 28px;border-left:1px solid #d9ccb0;border-right:1px solid #d9ccb0;">
      <div style="font-size:23px;font-weight:700;line-height:1.4;">{{ $title }}</div>
      <p style="font-size:16px;line-height:1.8;margin:18px 0 0;">{{ $greeting }}</p>
      @foreach ($lines as $line)
        <p style="font-size:16px;line-height:1.8;margin:10px 0 0;color:#33405c;">{{ $line }}</p>
      @endforeach
      <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:26px;"><tr>
        <td style="background:#b05a1a;border-radius:6px;"><a href="{{ $work }}" style="display:inline-block;padding:12px 22px;color:#fff;font-weight:700;font-size:15px;text-decoration:none;">{{ $workLabel }}</a></td>
        @if ($wa)
          <td width="10"></td>
          <td style="border:1px solid #0e1a33;border-radius:6px;"><a href="{{ $wa }}" style="display:inline-block;padding:11px 20px;color:#0e1a33;font-weight:700;font-size:15px;text-decoration:none;">{{ $waLabel }}</a></td>
        @endif
      </tr></table>
    </td></tr>
    <tr><td style="background:#ebe1c9;border:1px solid #d9ccb0;border-top:0;border-radius:0 0 8px 8px;padding:14px 28px;font-size:12px;line-height:1.7;color:#6b7387;">
      {{ $note }}<br><a href="{{ $home }}" style="color:#6b7387;">{{ preg_replace('#^https?://#', '', $home) }}</a>
    </td></tr>
  </table>
</td></tr>
</table>
</body>
</html>
