<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verify your KONEKTA account</title></head>
<body style="margin:0;background:#f4f9ff;color:#0a1f55;font-family:Arial,Helvetica,sans-serif;line-height:1.6">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f9ff;padding:32px 12px"><tr><td align="center">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#fff;border:1px solid #c9d8f4;border-radius:20px;overflow:hidden">
        <tr><td align="center" style="padding:32px 24px 16px"><img src="{{ $message->embed($logoPath) }}" width="76" height="76" alt="KONEKTA helping hands" style="display:block;border:0"><div style="font-size:19px;font-weight:800;letter-spacing:1px;margin-top:8px">KONEKTA</div></td></tr>
        <tr><td style="padding:8px 32px 36px"><h1 style="font-size:25px;line-height:1.25;text-align:center;margin:0 0 18px">Welcome to KONEKTA, {{ $name }}!</h1>
            <p>Thanks for joining our student community. Please verify your email address to finish setting up your account.</p>
            <p style="text-align:center;margin:28px 0"><a href="{{ $url }}" style="display:inline-block;padding:15px 26px;border-radius:999px;background:#1f5fe0;color:#fff;text-decoration:none;font-weight:700">Verify my account</a></p>
            <p style="font-size:13px;color:#425271">If the button does not work, copy this link into your browser:<br><a href="{{ $url }}" style="color:#1f5fe0;overflow-wrap:anywhere">{{ $url }}</a></p>
            <p style="font-size:13px;color:#425271">This link expires in {{ $expiresMinutes }} minutes. If you did not create a KONEKTA account, you can ignore this email.</p>
        </td></tr>
    </table>
</td></tr></table>
</body></html>
