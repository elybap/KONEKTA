<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title', 'KONEKTA')</title>
</head>
<body style="margin:0;background:#f4f9ff;color:#0a1f55;font-family:Arial,Helvetica,sans-serif;line-height:1.6">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f9ff;padding:32px 12px">
    <tr><td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#fff;border:1px solid #c9d8f4;border-radius:20px;overflow:hidden">
            <tr><td align="center" style="padding:32px 24px 16px">
                @if(!empty($logoPath))
                    <img src="{{ $message->embed($logoPath) }}" width="150" height="109" alt="KONEKTA" style="display:block;width:96px;height:auto;border:0;mix-blend-mode:multiply">
                @endif
                <div style="font-size:19px;font-weight:800;letter-spacing:1px;margin-top:8px">KONEKTA</div>
            </td></tr>
            <tr><td style="padding:8px 32px 36px">@yield('content')</td></tr>
            <tr><td style="padding:0 32px 24px;text-align:center;color:#64748b;font-size:12px">Connect. Collaborate. Help Each Other.</td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
