<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background:#f6f7f2;color:#202923;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f6f7f2;">
        <tr><td align="center" style="padding:28px 12px;">
            <!--[if mso]><table role="presentation" width="600"><tr><td><![endif]-->
            <table role="presentation" cellspacing="0" cellpadding="0" width="100%" style="max-width:600px;border:1px solid #e2e7df;border-radius:16px;background:#fff;">
                <tr><td style="padding:24px 28px;border-bottom:1px solid #e2e7df;">
                    <a href="{{ $site }}" style="color:#193c30;text-decoration:none;font-size:18px;font-weight:bold;">
                        <img src="{{ $site }}/icons/calo-192.png" width="36" height="36" alt="" style="vertical-align:middle;border-radius:8px;margin-right:8px;">
                        Calo Mỗi Ngày
                    </a>
                </td></tr>
                <tr><td style="padding:28px;">
                    <p style="margin:0 0 8px;color:#356b4f;font-size:13px;font-weight:bold;">{{ $eyebrow }}</p>
                    <h1 style="margin:0 0 18px;color:#193c30;font-size:30px;line-height:1.2;">{{ $title }}</h1>
                    @if ($name !== '')
                        <p style="margin:0 0 8px;font-size:16px;line-height:1.6;">Chào {{ $name }},</p>
                    @endif
                    <p style="margin:0 0 20px;font-size:16px;line-height:1.6;">{{ $intro }}</p>
                    @if ($plan !== '')
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom:24px;background:#e5eee4;border-radius:10px;">
                            <tr><td style="padding:15px 16px;color:#193c30;font-size:15px;line-height:1.6;">
                                Gói dịch vụ <strong>{{ $plan }}</strong><br>
                                @if ($expires !== '') Hết hạn <strong>{{ $expires }}</strong> (giờ Việt Nam) @endif
                            </td></tr>
                        </table>
                    @endif
                    <table role="presentation" cellspacing="0" cellpadding="0">
                        <tr><td bgcolor="#193c30" style="border-radius:8px;">
                            <a href="{{ $url }}" style="display:inline-block;padding:14px 20px;color:#fff;text-decoration:none;font-size:15px;font-weight:bold;">{{ $button }} &rarr;</a>
                        </td></tr>
                    </table>
                </td></tr>
                <tr><td style="padding:18px 28px;border-top:1px solid #e2e7df;color:#59665d;font-size:13px;line-height:1.6;">
                    Email từ <a href="{{ $site }}" style="color:#356b4f;">Calo Mỗi Ngày</a>
                </td></tr>
            </table>
            <!--[if mso]></td></tr></table><![endif]-->
        </td></tr>
    </table>
</body>
</html>
