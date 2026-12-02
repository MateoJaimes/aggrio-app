@extends('emails.layout')
@section('title', 'Recupera tu acceso a CAMPUS AGRO')
@section('preheader', 'Solicitaste recuperar tu acceso. Este enlace te permite crear una nueva contraseña.')
@section('content')
    <p style="margin:0 0 12px;color:#525252;font-size:14px;line-height:22px;">Hola, {{ $name }}.</p>
    <h1 class="email-title" style="margin:0 0 16px;color:#0f172a;font-size:32px;font-weight:bold;line-height:39px;letter-spacing:-0.6px;">Volvamos a tu campo.</h1>
    <p style="margin:0;color:#525252;font-size:16px;line-height:26px;">Recibimos una solicitud para restablecer la contraseña de tu cuenta en CAMPUS AGRO. Usa el siguiente botón para crear una nueva.</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0;background-color:#f5f6f8;border:1px solid #dbe1e8;border-radius:12px;">
        <tr><td style="padding:18px 22px;"><p style="margin:0;color:#0f172a;font-size:14px;line-height:23px;"><strong>El enlace caduca en {{ $minutes }} minutos.</strong><br><span style="color:#525252;">Podrás utilizarlo una sola vez.</span></p></td></tr>
    </table>
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:26px 0;">
        <tr><td style="border-radius:12px;background-color:#c51217;"><a class="email-button" href="{{ $resetUrl }}" style="display:inline-block;padding:15px 24px;border:1px solid #c51217;border-radius:12px;color:#ffffff;font-size:16px;line-height:22px;font-weight:bold;text-decoration:none;">Crear nueva contraseña</a></td></tr>
    </table>
    <p style="margin:0;color:#525252;font-size:14px;line-height:24px;">Si no solicitaste este cambio, puedes ignorar el mensaje. Tu contraseña se mantiene como está.</p>
    <p style="margin:22px 0 0;color:#525252;font-size:12px;line-height:20px;">Si el botón no abre, copia este enlace en tu navegador:<br><a href="{{ $resetUrl }}" style="color:#0f172a;overflow-wrap:anywhere;word-break:break-all;">{{ $resetUrl }}</a></p>
@endsection
