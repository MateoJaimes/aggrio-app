<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0;background-color:#f5f6f8;border:1px solid #dbe1e8;border-radius:12px;">
    <tr><td style="padding:20px 22px;">
        <p style="margin:0 0 6px;color:#525252;font-size:12px;line-height:18px;">Tu correo de acceso</p>
        <p style="margin:0;color:#0f172a;font-size:16px;font-weight:bold;line-height:24px;overflow-wrap:anywhere;word-break:break-word;">{{ $email }}</p>
        @if ($temporaryPassword)
            <p style="margin:20px 0 7px;color:#525252;font-size:12px;line-height:18px;">Contraseña temporal</p>
            <p style="margin:0;color:#0f172a;font-family:Consolas,'Courier New',monospace;font-size:19px;font-weight:bold;line-height:28px;overflow-wrap:anywhere;word-break:break-all;">{{ $temporaryPassword }}</p>
            <p style="margin:12px 0 0;color:#525252;font-size:12px;line-height:19px;">La cambiarás por una contraseña personal al entrar.
                @if (!empty($expiresAt))
                    Vence el {{ \Illuminate\Support\Carbon::parse($expiresAt)->timezone('America/Bogota')->format('d/m/Y') }} a las {{ \Illuminate\Support\Carbon::parse($expiresAt)->timezone('America/Bogota')->format('H:i') }} (hora de Colombia).
                @endif
            </p>
        @else
            <p style="margin:16px 0 0;color:#525252;font-size:14px;line-height:22px;">Utiliza tu contraseña personal para entrar.</p>
        @endif
    </td></tr>
</table>
