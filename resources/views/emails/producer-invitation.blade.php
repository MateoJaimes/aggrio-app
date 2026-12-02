@extends('emails.layout')
@section('title', 'Tu acceso a CAMPUS AGRO está aprobado')
@section('preheader', 'Tu solicitud fue aprobada. Encuentra aquí tus instrucciones para empezar.')
@section('content')
    <p style="margin:0 0 12px;color:#525252;font-size:14px;line-height:22px;">Hola, {{ $name }}.</p>
    <h1 class="email-title" style="margin:0 0 16px;color:#0f172a;font-size:32px;font-weight:bold;line-height:39px;letter-spacing:-0.6px;">Tu acceso está aprobado.</h1>
    <p style="margin:0;color:#525252;font-size:16px;line-height:26px;">Ya puedes entrar a CAMPUS AGRO para organizar tus lotes, registrar el trabajo del cultivo y consultar tus resultados.</p>
    @if (!empty($farmName))
        <p style="margin:18px 0 0;color:#525252;font-size:15px;line-height:24px;">Tu finca: <strong style="color:#0f172a;">{{ $farmName }}</strong></p>
    @endif
    @include('emails.credentials-block')
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:26px 0;">
        <tr><td style="border-radius:12px;background-color:#c51217;"><a class="email-button" href="{{ $url }}" style="display:inline-block;padding:15px 24px;border:1px solid #c51217;border-radius:12px;color:#ffffff;font-size:16px;line-height:22px;font-weight:bold;text-decoration:none;">Entrar a mi campo</a></td></tr>
    </table>
    <p style="margin:0 0 10px;color:#0f172a;font-size:15px;line-height:24px;font-weight:bold;">Tus primeros pasos</p>
    <p style="margin:0;color:#525252;font-size:14px;line-height:25px;">Inicia sesión, @if ($temporaryPassword) crea tu contraseña personal y @endif completa los datos de tu finca. Después podrás organizar tus cultivos y registrar las labores.</p>
    <p style="margin:22px 0 0;color:#525252;font-size:13px;line-height:21px;">Si la contraseña temporal caducó, usa <strong>Olvidé mi contraseña</strong> en el inicio de sesión. No compartas tus datos de acceso.</p>
    <p style="margin:20px 0 0;color:#525252;font-size:12px;line-height:19px;">Si el botón no abre, copia este enlace en tu navegador:<br><a href="{{ $url }}" style="color:#0f172a;overflow-wrap:anywhere;word-break:break-all;">{{ $url }}</a></p>
@endsection
