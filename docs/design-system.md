# Diseño compartido de CAMPUS AGRO · IA LAB

La referencia es la identidad institucional aprobada de CAMPUS AGRO · IA LAB, incorporada en `docs/identidad-visual/`. El azul profundo `#0f172a` y el rojo `#ec1c21` son principales; el gris `#525252` es secundario. Se utilizan superficies claras, barra lateral azul y tipografía Nunito. Los estados de éxito, advertencia y error conservan sus colores semánticos. La paleta se comparte con el panel administrativo, el espacio del productor, el acceso, la portada y los correos.

El logotipo usa los trazados SVG aprobados, con las esquinas suavizadas. `BrandLogo` selecciona la versión principal sobre superficies claras y la inversa sobre oscuro; la barra lateral utiliza la composición compacta. El rojo de acciones con texto blanco es `#c51217` (hover `#ad151a`) para conservar contraste; el rojo del logotipo permanece `#ec1c21`. Los radios son 8 px para elementos pequeños, 12 px para controles y 20 px para tarjetas. Los fondos de marca y botones son planos.

| Elemento | Referencia | Comportamiento |
|---|---|---|
| Tema común | `public/css/aggrio-theme.css` | Colores, superficies, bordes, radios, sombras, estados y fuente compartidos entre Laravel y Angular. |
| Tipografía | `public/fonts/aggrio/` | Nunito local con licencia OFL; no necesita Google Fonts para compilar. |
| Maestros de marca | `public/brand/campus-agro/` | Fuente única de SVG y PNG para Laravel y Angular; los correos usan PNG por compatibilidad. |
| Componente de marca | `frontend/src/app/shared/brand-logo.ts` | Composiciones horizontal y compacta, variantes principal e inversa y adaptación al tema. |
| Kit completo | `docs/identidad-visual/INDICE.html` | Galería, manual, paleta, tipografía, aplicaciones y fuentes de construcción. |
| Barra lateral | `frontend/src/app/shared/app-sidebar.*` | Marca, iconos, selección, tema y sesión comunes; destinos propios de cada rol. La API conserva la autorización. |
| Navegación adaptable | AppSidebar | Cabecera compacta y menú desplegable en pantallas pequeñas. |
| Formularios | Acceso, recuperación, cambio de contraseña y solicitud | Superficies, controles, acciones y mensajes coherentes. Login con el fondo de plantas de la portada. |
| Módulos de campo | Fincas, lotes, actividades, IoT y multimedia | Paleta común y estados de carga, error y éxito, también en tema oscuro. |
| Guía | `/guia` | Explica permisos, datos y siguientes pasos sin modificar el alcance de cada rol. |

La página pública mantiene su composición de portada y fotografías; comparte la marca, la tipografía y la paleta con la aplicación. Las pantallas conservan los contenidos y acciones propios de su función. Los formularios de ubicación usan el [catálogo colombiano compartido](ubicaciones-colombia.md): departamento y municipio dependiente, con Colombia como país fijo.

`npm start`, `npm run build`, `npm run watch` y `npm test` en `frontend/` sincronizan primero los maestros desde `public/brand/campus-agro/` a `frontend/public/brand/campus-agro/`. Esta copia es generada y no se versiona. Antes de ejecutar Angular CLI directamente, corre `node scripts/sync-brand-assets.mjs` desde la raíz. Los cambios en maestros requieren volver a sincronizar. El emblema oficial universitario del pie público y los favicons institucionales se conservan.
