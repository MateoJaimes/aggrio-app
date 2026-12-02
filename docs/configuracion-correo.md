# Configuración de correo

La aplicación utiliza el mismo remitente SMTP para las invitaciones de acceso, la recuperación de contraseña y las notificaciones por correo. La configuración está en el `.env` de la raíz, junto a `artisan`.

## Completar el remitente

El bloque ya está preparado con `MAIL_MAILER=smtp`. Completa:

```dotenv
MAIL_HOST="servidor-smtp-de-tu-proveedor"
MAIL_USERNAME="tu-correo@tu-dominio.com"
MAIL_PASSWORD='tu-contraseña-smtp'
```

Usa los datos SMTP que te dé el proveedor: puede pedir una contraseña de aplicación o credencial SMTP específica. Conserva la contraseña entre comillas simples para que los caracteres especiales no se interpreten como variables del entorno.

El puerto inicial es `MAIL_PORT=587` con `MAIL_SCHEME=smtp` (STARTTLS). Si el proveedor indica TLS implícito en 465, utiliza `MAIL_PORT=465` y `MAIL_SCHEME=smtps`. Laravel utiliza `MAIL_SCHEME`; el antiguo `MAIL_ENCRYPTION` se retiró del ejemplo y del archivo local.

`MAIL_FROM_ADDRESS="${MAIL_USERNAME}"` toma automáticamente la dirección configurada arriba. El nombre visible es `CAMPUS AGRO · IA LAB`. Si el proveedor te permite otro remitente verificado, puedes definirlo directamente en `MAIL_FROM_ADDRESS`.

## Aplicar y comprobar

Después de guardar:

```bash
php artisan config:clear
php artisan mail:check-smtp --connect
```

La comprobación conecta y autentica contra el servidor sin enviar ningún mensaje ni mostrar la contraseña. Si todavía están vacíos el servidor o el correo, el comando lo indicará como configuración pendiente.

## Entrega local y cola de producción

Con `APP_ENV=local`, las invitaciones nuevas se procesan mediante la conexión `deferred` de Laravel, después de responder a la aprobación o al reenvío. No requieren abrir otra terminal con un trabajador. El correo solo se marca enviado cuando el transporte lo acepta; el modo de prueba sigue identificado como vista previa.

Con otros entornos se utiliza la conexión de `QUEUE_CONNECTION`, en la cola `invitations`. Mantén un trabajador activo:

```bash
php artisan queue:listen --queue=invitations,default --sleep=2 --tries=3 --timeout=60
```

`composer run dev` también inicia un trabajador con ambas colas. Si utilizas `queue:work` como proceso permanente, reinícialo después de cambiar las credenciales con `php artisan queue:restart`. En producción, el supervisor de procesos debe mantener el trabajador activo.

La variable opcional `MAIL_INVITATION_QUEUE_CONNECTION` permite elegir una conexión específica para las invitaciones. Si queda sin definir, se aplica la selección anterior. Los trabajos que ya estaban guardados en la cola de base de datos antes de este cambio necesitan procesarse con un trabajador o utilizar **Reenviar acceso** desde el panel. El reenvío de una clave temporal invalida la anterior y envía una nueva; no modifica una contraseña personal.

El panel actualiza automáticamente cada cinco segundos las solicitudes con envío pendiente y deja de consultar cuando ya no quedan correos en cola.

## Diseño y compatibilidad

Aceptación, credenciales y recuperación utilizan `resources/views/emails/layout.blade.php`: azul `#0F172A`, rojo `#EC1C21`, gris `#525252` y botón con contraste `#C51217`. La estructura usa tablas y estilos inline, con adaptación móvil y versión alternativa de texto.

El logo PNG se incorpora como una imagen CID dentro del mensaje. Su visualización no depende de que el destinatario pueda acceder a un servidor `localhost`. Las vistas privadas de prueba utilizan una copia embebida en el propio HTML.

En despliegues reales, `FRONTEND_URL` debe ser la dirección pública de la app para que los botones de acceso y recuperación funcionen en otros equipos. El HTML se revisó en un navegador a tamaños de escritorio y móvil; la apariencia exacta puede variar entre clientes de correo.

Los accesos temporales se entregan por correo. El `.env` permanece excluido de Git; el ejemplo contiene únicamente valores vacíos para las credenciales SMTP.
