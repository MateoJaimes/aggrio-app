# Fuentes de construcción

Los SVG de 01_Logos son los maestros portables. Se editan en Illustrator, Inkscape o Figma sin ejecutar scripts.

## Regenerar

Requisitos: Python con ReportLab y Pillow; Node con Sharp. Los scripts de la entrega usan su carpeta padre como raíz. Por defecto se escriben de nuevo los archivos generados: conserva una copia si has hecho cambios manuales. La variable de entorno CAMPUS_BRAND_OUTPUT permite escoger otra carpeta de salida. Conserva las carpetas 03_Tipografia y 07_Referencias como fuentes de entrada.

Orden: ejecuta finish_campus_identity.py (importa el constructor), después render_campus_identity.cjs. Se necesita pdftoppm para crear nuevas vistas de revisión del manual; no es necesario para producir los archivos maestros.

El renderizador intenta cargar Sharp instalado normalmente y contiene un fallback a la ruta del entorno original. Las fuentes Arial del sistema se usan para la composición del manual en Windows, con fallback Helvetica; el espécimen utiliza la fuente Nunito incluida. El logo siempre utiliza los mismos trazados, independientemente de las fuentes disponibles.

El lettering está definido como curvas y se comparte entre SVG y PDF. La reconstrucción vectorial normaliza la referencia aprobada y conserva la dirección institucional con esquinas suaves. No se ha aplicado un filtro ni vectorizado automáticamente una imagen completa. Referencia: 07_Referencias/referencia-aprobada.png.
