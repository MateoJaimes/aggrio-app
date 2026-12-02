CAMPUS AGRO · IA LAB

Hola, {{ $user->name }}.

Tu acceso está aprobado.
@if (!empty($farmName))
Finca: {{ $farmName }}
@endif
Correo de acceso: {{ $user->email }}
Contraseña temporal: {{ $password }}

Entra a {{ rtrim(config('app.frontend_url'), '/').'/auth/login' }} y cambia tu contraseña temporal.
Conserva tus datos de acceso en un lugar seguro.

Equipo CAMPUS AGRO · IA LAB
