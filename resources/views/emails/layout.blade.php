<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'CAMPUS AGRO · IA LAB')</title>
    <style>
        @media only screen and (max-width: 620px) {
            .email-outer { padding: 16px 10px !important; }
            .email-body { padding: 28px 22px !important; }
            .email-header { padding: 28px 22px !important; }
            .email-title { font-size: 28px !important; line-height: 34px !important; }
            .email-button { display: block !important; text-align: center !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#f5f6f8;color:#0f172a;font-family:Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%;">
<div style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">@yield('preheader')</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f5f6f8;">
    <tr><td class="email-outer" align="center" style="padding:40px 20px;">
        <!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;">
            <tr><td class="email-header" style="padding:32px 36px;background-color:#0f172a;border-radius:20px 20px 0 0;">
                @php
                    $logoPath = public_path('brand/campus-agro/campus-agro-correo-inverso.png');
                    $logoSource = ($preview ?? false)
                        ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
                        : $message->embed($logoPath);
                @endphp
                <img src="{{ $logoSource }}" alt="CAMPUS AGRO · IA LAB" width="280" height="51" style="display:block;width:280px;max-width:100%;height:auto;border:0;color:#ffffff;font-size:24px;font-weight:bold;">
                <p style="margin:22px 0 0;color:#cbd5e1;font-size:13px;line-height:20px;">Información clara para el trabajo en tu finca.</p>
            </td></tr>
            <tr><td style="height:4px;background-color:#ec1c21;font-size:1px;line-height:4px;">&nbsp;</td></tr>
            <tr><td class="email-body" style="padding:36px;background-color:#ffffff;border-left:1px solid #dbe1e8;border-right:1px solid #dbe1e8;border-bottom:1px solid #dbe1e8;border-radius:0 0 20px 20px;">
                @yield('content')
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:30px;border-top:1px solid #dbe1e8;">
                    <tr><td style="padding-top:22px;color:#525252;font-size:13px;line-height:21px;">Nos vemos en el campo,<br><strong style="color:#0f172a;">Equipo CAMPUS AGRO · IA LAB</strong></td></tr>
                </table>
            </td></tr>
            <tr><td align="center" style="padding:24px 18px;color:#525252;font-size:12px;line-height:20px;">
                Este mensaje contiene información de tu cuenta. Consérvalo en un lugar seguro.<br>
                CAMPUS AGRO · IA LAB
            </td></tr>
        </table>
        <!--[if mso]></td></tr></table><![endif]-->
    </td></tr>
</table>
</body>
</html>
