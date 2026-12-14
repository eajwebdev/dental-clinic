<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
</head>
<body style="margin:0;background:#F2F0E8;color:#3B3B3B;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.5">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center" style="padding:24px 12px">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#FAF9F5;border:1px solid #C5CFB6;border-radius:14px">
                <tr>
                    <td align="center" style="padding:28px 24px 8px">
                        <img src="{{ $message->embed(public_path('images/brand/logo-email.png')) }}" alt="Alipan Dental Clinic" width="200" height="75" style="display:block;border:0">
                    </td>
                </tr>
                <tr><td style="padding:16px 28px 28px">@yield('content')</td></tr>
            </table>
            <p style="max-width:560px;margin:20px auto 0;color:#62625B;font-size:13px">
                {{ $clinic['clinic_name'] }}<br>
                {{ $clinic['address'] }}<br>
                {{ $clinic['phone_globe'] }} (Globe), {{ $clinic['phone_smart'] }} (Smart)
            </p>
        </td>
    </tr>
</table>
</body>
</html>
