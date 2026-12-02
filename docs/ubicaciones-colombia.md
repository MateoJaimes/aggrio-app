# Ubicaciones de fincas en Colombia

La solicitud de acceso y los parámetros de la finca utilizan departamentos y municipios del catálogo DIVIPOLA del DANE. El país se registra como Colombia; el formulario público muestra “Ubicación en Colombia” y no solicita seleccionar un país.

En la solicitud, la ubicación continúa siendo opcional. El municipio se habilita al elegir el departamento y se limpia al cambiarlo. La API rechaza países diferentes de Colombia, departamentos ajenos al catálogo y municipios que no pertenecen al departamento indicado. Guardar una ubicación vacía conserva Colombia como país.

## Fuente compartida

`resources/data/colombia.json` es la única fuente para Laravel y Angular. Se incluye en el build del formulario y se lee localmente en el backend: llenar el formulario no requiere llamadas al DANE o a Datos Abiertos.

La copia descargada el 2 de diciembre de 2026 incluye 32 departamentos y Bogotá D.C., con 1.122 registros de segundo nivel: 1.103 municipios, 18 áreas no municipalizadas y una isla según la clasificación de la fuente. Se conservan códigos DIVIPOLA y tipos originales. Los nombres se muestran con mayúsculas y minúsculas para facilitar su lectura. Las áreas no municipalizadas y la isla se incluyen en la lista de municipios/localidades para cubrir también esas ubicaciones.

Fuente: [DANE, DIVIPOLA - Códigos municipios](https://www.datos.gov.co/Mapas-Nacionales/DIVIPOLA-C-digos-municipios/gdxc-w37w). La publicación consultada indica corte del 30 de diciembre de 2024 y actualización de datos del 24 de enero de 2025; la fecha de actualización de metadatos no implica una revisión del contenido territorial.

## Actualizar el catálogo

```bash
python scripts/update-colombia-catalog.py
cd frontend
npm run build
```

El actualizador verifica el total de registros contra la API, códigos únicos y pertenencia por prefijo DIVIPOLA. El JSON queda versionado junto con su procedencia; la descarga solo se necesita al actualizarlo. Tras actualizar, reiniciar los procesos PHP persistentes para que vuelvan a cargar el archivo.

Los catálogos de departamentos y municipios son listas cerradas en la ficha de finca. Las veredas conservan su catálogo propio por municipio; no se deduce una lista nacional de veredas a partir de DIVIPOLA municipal. Los registros históricos se conservan sin reescribirlos automáticamente.
