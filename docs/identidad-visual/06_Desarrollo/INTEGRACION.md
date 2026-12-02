# Integración

Los archivos de esta carpeta son una entrega; no se ha cambiado el tema actual de la aplicación.

## Logo web

```html
<img src="/assets/brand/campus-agro-horizontal-principal.svg"
     alt="CAMPUS AGRO · IA LAB" width="300" height="48">
```

Conserva `height:auto` al dar ancho en CSS. Usa la variante inversa sobre azul oscuro. Usa el SVG completo, sin convertir sus trazados a texto ni aplicar filtros CSS para recolorearlo.

## Fuente y tokens

La ruta @font-face de brand-tokens.css es relativa al paquete de entrega. Al copiarlo al proyecto, ajusta esa ruta al lugar real de la fuente. Nunito admite pesos 200-1000; usa 400-800 para interfaz.

## Accesibilidad

Rojo de marca: #EC1C21. Para botones de texto blanco pequeño, rojo funcional #C51217, hover #AD151A. El gris secundario #525252 sobre blanco funciona para texto normal. Para tema oscuro, usa gris claro para texto secundario. No uses #525252 sobre #0F172A para texto funcional. Mantén foco visible y no comuniques estados solo por color.

## Íconos y universidad

La app utilizará el emblema universitario oficial para identificadores pequeños según la decisión del proyecto. Este paquete no inventa otro. Para el resto de iconos de interfaz: caja de 24 px, trazo 2 px, remates redondos; elegir una sola familia al implementar.
