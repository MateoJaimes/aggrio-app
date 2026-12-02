from build_campus_identity import *
from html import escape as html_escape
import xml.etree.ElementTree as ET

body=f'<rect width="1600" height="1050" fill="{WHITE}"/>'
body+=f'<text x="64" y="74" font-family="Nunito,Arial,sans-serif" font-size="27" font-weight="800" fill="{NAVY}">CAMPUS AGRO · IDENTIDAD VISUAL</text><rect x="64" y="104" width="1472" height="4" rx="2" fill="{RED}"/>'
body+=placed_svg(64,155,1472)
body+=f'<rect x="64" y="472" width="714" height="194" rx="22" fill="{PAPER}"/>'+placed_svg(93,504,656)
body+=f'<rect x="802" y="472" width="734" height="194" rx="22" fill="{NAVY}"/>'+placed_svg(841,504,656,variant='inverso')
for i,(label,col) in enumerate([('Azul principal',NAVY),('Rojo principal',RED),('Gris secundario',GREY),('Blanco',WHITE)]):
    x=64+i*372
    body+=f'<rect x="{x}" y="736" width="334" height="112" rx="16" fill="{col}" stroke="{BORDER}"/><text x="{x}" y="888" font-family="Nunito,Arial,sans-serif" font-size="25" fill="{NAVY}" font-weight="800">{label}</text><text x="{x}" y="926" font-family="Nunito,Arial,sans-serif" font-size="24" fill="{GREY}">{col}</text>'
body+=f'<text x="64" y="1002" font-family="Nunito,Arial,sans-serif" font-size="20" fill="{GREY}">Lettering institucional con esquinas suaves · Versión 1.0 · Diciembre 2026</text>'
write('04_Manual/resumen-identidad.svg',svg_wrap(1600,1050,body,'Resumen de identidad CAMPUS AGRO'))

write('05_Aplicaciones/hoja-membretada-A4.svg',svg_wrap(794,1123,
    f'<rect width="794" height="1123" fill="white"/>'+placed_svg(59,63,453)+f'<path d="M59 193 H735" stroke="{BORDER}"/><rect x="59" y="1049" width="69" height="5" rx="2.5" fill="{RED}"/><text x="59" y="1080" font-family="Nunito,Arial,sans-serif" font-size="12" fill="{GREY}">CAMPUS AGRO · IA LAB</text>','Hoja membretada editable A4'))

header='''<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>CAMPUS AGRO · Identidad visual</title><link rel="stylesheet" href="06_Desarrollo/brand-tokens.css"><style>*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;font:16px/1.55 var(--brand-font);background:#f5f6f8;color:#0f172a}header{background:#0f172a;color:white;padding:52px max(24px,6vw)}header img{width:640px;max-width:100%}header p{color:#dbe1e8;max-width:760px}main{max-width:1350px;margin:auto;padding:35px 24px 70px}h1{font-size:38px;line-height:1.15}h2{margin:44px 0 20px;font-size:28px}h3{font-size:17px}a{color:#ad151a;text-underline-offset:3px}a:focus-visible{outline:3px solid #0f172a;outline-offset:4px}.links{display:flex;gap:12px;flex-wrap:wrap}.links a{display:inline-block;border:1px solid #dbe1e8;background:white;padding:8px 13px;border-radius:8px}header .links a{color:#0f172a}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(330px,1fr));gap:22px}.card{background:white;border:1px solid #dbe1e8;border-radius:20px;overflow:hidden}.card>div:last-child{padding:0 22px 23px}.stage{min-height:150px;display:flex;align-items:center;padding:25px;background:#fff}.stage.dark{background:#0f172a}.stage img{width:100%;height:110px;object-fit:contain}.meta{color:#525252;font-size:14px}.palette{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:20px}.swatch{height:100px;border-radius:14px;border:1px solid #dbe1e8}.application img{width:100%;height:280px;object-fit:contain;background:#edf0f4;display:block}.intro{background:white;padding:26px;border-radius:20px;border:1px solid #dbe1e8}.folders{line-height:2}footer{margin-top:50px;color:#525252;font-size:14px}</style></head><body><header><img src="01_Logos/SVG/campus-agro-horizontal-inverso.svg" alt="CAMPUS AGRO · IA LAB"><h1>Identidad visual</h1><p>Azul profundo y rojo como principales. Gris como apoyo. Máster vectorial con lettering propio y esquinas suavizadas.</p><nav class="links"><a href="04_Manual/Manual-identidad-CAMPUS-AGRO.pdf">Manual PDF · 14 páginas</a><a href="#logos">Logos</a><a href="#paleta">Paleta</a><a href="#aplicaciones">Aplicaciones</a><a href="00_Empezar/LEEME.md">Guía de entrega</a></nav></header><main><div class="intro"><strong>Cómo usar el paquete</strong><p>Para web elige SVG. Para documentos elige PNG transparente. Para imprenta utiliza PDF y confirma el perfil de color con tu proveedor. Las versiones blancas e inversas necesitan fondo oscuro para verse.</p><p class="meta">Se incluyen tres composiciones y siete variantes de color. La marca de la universidad se incorpora por separado desde su archivo oficial. Esta entrega no modifica la app.</p></div><h2 id="logos">Logos listos para usar</h2>'''
parts=[header]
for layout in LAYOUTS:
    parts.append(f'<h3>{html_escape({"horizontal":"Horizontal · con IA LAB","compacto":"Compacta · dos líneas","sin-firma":"Horizontal · sin firma"}[layout])}</h3><div class="grid">')
    for variant in VARIANTS:
        name=f'campus-agro-{layout}-{variant}'
        cls=' dark' if variant in ['inverso','blanco'] else ''
        parts.append(f'<article class="card"><div class="stage{cls}"><img src="01_Logos/SVG/{name}.svg" alt="CAMPUS AGRO, {layout}, {variant}"></div><div><h3>{variant.capitalize()}</h3><div class="links"><a href="01_Logos/SVG/{name}.svg">SVG</a><a href="01_Logos/PNG/2400px/{name}.png">PNG 2400</a><a href="01_Logos/PNG/4800px/{name}.png">PNG 4800</a><a href="01_Logos/PDF_RGB/{name}.pdf">PDF RGB</a><a href="01_Logos/PDF_CMYK/{name}.pdf">PDF CMYK*</a></div></div></article>')
    parts.append('</div>')
parts.append('<p class="meta">* CMYK orientativo, sin perfil ICC. Los tamaños de PNG corresponden al ancho. Todos los logos conservan fondo transparente.</p><h2 id="paleta">Paleta</h2><div class="palette">')
for name,col in COLORS.items():
    parts.append(f'<div><div class="swatch" style="background:{col}"></div><h3>{name.replace("-"," ").capitalize()}</h3><p>{col}</p></div>')
parts.append('</div><nav class="links"><a href="02_Paleta/campus-agro.ase">Adobe ASE</a><a href="02_Paleta/campus-agro.gpl">GIMP GPL</a><a href="02_Paleta/paleta.json">JSON</a><a href="06_Desarrollo/brand-tokens.css">Tokens CSS</a><a href="03_Tipografia/nunito-variable.ttf">Nunito variable</a><a href="03_Tipografia/OFL-Nunito.txt">Licencia OFL</a></nav><h2 id="aplicaciones">Aplicaciones editables</h2><div class="grid">')
for file in sorted((ROOT/'05_Aplicaciones').glob('*.svg')):
    title=file.stem.replace('-',' ').capitalize()
    parts.append(f'<article class="card application"><img src="05_Aplicaciones/{file.stem}.png" alt="{html_escape(title)}"><div><h3>{html_escape(title)}</h3><nav class="links"><a href="05_Aplicaciones/{file.name}">SVG editable</a><a href="05_Aplicaciones/{file.stem}.png">PNG</a></nav></div></article>')
parts.append('''</div><p class="meta">Textos de ejemplo editables. Instala Nunito antes de editar las plantillas SVG. La historia reserva las zonas superior e inferior para las superposiciones de la plataforma.</p><nav class="links"><a href="05_Aplicaciones/hoja-membretada-A4.pdf">Membrete A4 PDF</a><a href="05_Aplicaciones/firma-correo.html">Firma de correo</a><a href="05_Aplicaciones/componentes-interfaz.html">Componentes de interfaz</a><a href="04_Manual/resumen-identidad.png">Resumen visual</a><a href="06_Desarrollo/INTEGRACION.md">Integración técnica</a></nav><footer>Versión 1.0 · 2 diciembre 2026 · CAMPUS AGRO · IA LAB<br>El logotipo es un máster trazado, normalizado a partir de la referencia aprobada. No es una fuente ni un emblema universitario.</footer></main></body></html>''')
write('INDICE.html',''.join(parts))
safe_copy(HERE/'build_campus_identity.py',ROOT/'08_Fuentes/build_campus_identity.py')
safe_copy(HERE/'render_campus_identity.cjs',ROOT/'08_Fuentes/render_campus_identity.cjs')
safe_copy(HERE/'finish_campus_identity.py',ROOT/'08_Fuentes/finish_campus_identity.py')
write('08_Fuentes/LEEME.md','''# Fuentes de construcción

Los SVG de 01_Logos son los maestros portables y pueden editarse sin ejecutar scripts.

Los scripts incluidos documentan la construcción original. Requieren Python con ReportLab/Pillow y Node con Sharp. Las rutas a la fuente, la referencia aprobada y las librerías corresponden al equipo de creación: adáptalas antes de ejecutar en otra máquina. La raíz de salida del script debe ajustarse para apuntar a una carpeta nueva; no ejecutarlo dentro de una entrega que quieras conservar.

Orden original: build_campus_identity.py, render_campus_identity.cjs, finish_campus_identity.py. El script de finalización importa el constructor y vuelve a generar los archivos base. Para regenerar también el resumen y la hoja SVG, rasteriza esos dos SVG después de ejecutar finish. No es necesario regenerar nada para utilizar los archivos finales.

El lettering está definido como curvas y se comparte entre SVG y PDF para mantener consistencia. Referencia original: 07_Referencias/referencia-aprobada.png. No se ha utilizado generación de imágenes adicional para los maestros de producción.
''')
print('Galería y archivos complementarios listos.')
