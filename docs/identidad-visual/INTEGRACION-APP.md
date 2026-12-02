# Identidad aplicada al software

Integración del 2 de diciembre de 2026. El resto de esta carpeta conserva el kit de diseño aprobado y sus archivos de entrega originales.

## Implementación

- Maestros de producción: `public/brand/campus-agro/`.
- Componente Angular: `frontend/src/app/shared/brand-logo.ts`.
- Tema compartido: `public/css/aggrio-theme.css`.
- Sincronización de archivos Angular: `scripts/sync-brand-assets.mjs`, ejecutada por los pasos previos de npm.
- Portada Laravel, login, recuperación, doble factor, cambio de contraseña, solicitud de acceso y barra de navegación utilizan las variantes aprobadas.
- Los paneles de administración y productor comparten los colores, tipografía, radios y controles. Los correos utilizan el PNG del logotipo por compatibilidad con clientes de correo.
- El emblema universitario y los favicons existentes conservan sus archivos institucionales.

La documentación funcional del diseño compartido está en `docs/design-system.md`, desde la raíz del repositorio.

## Validación

- Build de producción Angular correcto; permanecen advertencias no bloqueantes del presupuesto de tamaño de algunos estilos.
- 53 pruebas de Angular aprobadas. Con Node 26 se usó `NODE_OPTIONS=--no-experimental-webstorage` para que el entorno de pruebas proporcione su almacenamiento web simulado.
- 10 pruebas de incorporación de productores aprobadas, con 92 aserciones. SQLite se habilitó solamente en el proceso de PHPUnit; no se modificó la configuración global de PHP.
- Plantillas Blade compiladas correctamente.
- 21 SVG idénticos entre el kit, los archivos de Laravel, los archivos generados de Angular y el build.
- 14 comprobaciones de navegador y 13 capturas: escritorio, móvil de 320/390 px, temas claro/oscuro y cierre del menú al navegar. Sin errores de Angular, logos faltantes ni desbordamiento horizontal al estabilizar el tamaño de pantalla.

La revisión de los paneles utilizó el build real de Angular con respuestas API de muestra aisladas. Valida presentación y navegación; no equivale a una prueba del backend con datos de producción. No se modificaron registros de negocio durante la revisión visual.

Las capturas locales y el detalle de esa revisión se encuentran en `output/brand-verification/` (carpeta de trabajo excluida de Git).
