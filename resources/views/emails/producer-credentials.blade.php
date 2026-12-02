@extends('emails.layout')
@section('title', 'Bienvenido a CAMPUS AGRO')
@section('preheader', 'Tu cuenta está lista. Estos son tus datos para entrar a CAMPUS AGRO.')
@section('content')
    @php
        $email = $user->email;
        $temporaryPassword = $password;
        $expiresAt = $user->temporary_password_expires_at?->toIso8601String();
        $url = rtrim(config('app.frontend_url'), '/').'/auth/login';
    @endphp
    <p style="margin:0 0 12px;color:#525252;font-size:14px;line-height:22px;">Hola, {{ $user->name }}.</p>
    <h1 class="email-title" style="margin:0 0 16px;color:#0f172a;font-size:32px;font-weight:bold;line-height:39px;">Bienvenido al campo conectado.</h1>
    <p style="margin:0;color:#525252;font-size:16px;line-height:26px;">Tu acceso a CAMPUS AGRO está aprobado. @if (!empty($farmName)) Podrás empezar con <strong style="color:#0f172a;">{{ $farmName }}</strong>. @endif</p>
    @include('emails.credentials-block')
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:26px 0;">
        <tr><td style="border-radius:12px;background-color:#c51217;"><a class="email-button" href="{{ $url }}" style="display:inline-block;padding:15px 24px;border:1px solid #c51217;border-radius:12px;color:#ffffff;font-size:16px;line-height:22px;font-weight:bold;text-decoration:none;">Entrar a mi campo</a></td></tr>
    </table>
    <p style="margin:0;color:#525252;font-size:14px;line-height:24px;">Cambia tu contraseña temporal al iniciar sesión y conserva tus datos de acceso en un lugar seguro.</p>
@endsection
