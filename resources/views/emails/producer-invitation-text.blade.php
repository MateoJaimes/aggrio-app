CAMPUS AGRO · IA LAB

Hola, {{ $name }}.

Tu acceso está aprobado. Ya puedes organizar tus lotes, registrar las labores y consultar tus resultados.
@if (!empty($farmName))
Finca: {{ $farmName }}
@endif

Correo de acceso: {{ $email }}
@if ($temporaryPassword)
Contraseña temporal: {{ $temporaryPassword }}
Al entrar, crea tu contraseña personal.
@if (!empty($expiresAt))
Vence: {{ \Illuminate\Support\Carbon::parse($expiresAt)->timezone('America/Bogota')->format('d/m/Y H:i') }} (hora de Colombia).
@endif
@else
Utiliza tu contraseña personal para entrar.
@endif

Entrar a mi campo: {{ $url }}

Si la contraseña temporal caducó, usa "Olvidé mi contraseña" en el inicio de sesión. No compartas tus datos de acceso.

Equipo CAMPUS AGRO · IA LAB
