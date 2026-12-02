from pathlib import Path
import os
import json, re, shutil, math, csv, zipfile, struct, hashlib
from datetime import date
from xml.sax.saxutils import escape
from reportlab.pdfgen import canvas
from reportlab.lib.colors import HexColor, CMYKColor
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.lib.utils import ImageReader
from PIL import Image, ImageFont, ImageDraw

HERE=Path(__file__).resolve().parent
ROOT=Path(os.environ.get('CAMPUS_BRAND_OUTPUT',str(HERE.parent if HERE.name=='08_Fuentes' else HERE/'campus-agro-identidad-visual-v1')))
ROOT.mkdir(exist_ok=True)
for d in ['00_Empezar','01_Logos/SVG','01_Logos/PNG/2400px','01_Logos/PNG/4800px','01_Logos/PDF_RGB','01_Logos/PDF_CMYK','02_Paleta','03_Tipografia','04_Manual','05_Aplicaciones','06_Desarrollo','07_Referencias','08_Fuentes']:
    (ROOT/d).mkdir(parents=True,exist_ok=True)
NAVY='#0F172A'; RED='#EC1C21'; GREY='#525252'; WHITE='#FFFFFF'; PAPER='#F5F6F8'; BORDER='#DBE1E8'
COLORS={'azul-profundo':NAVY,'rojo-campus':RED,'gris-secundario':GREY,'blanco':WHITE,'fondo-claro':PAPER,'borde':BORDER}

# Custom outlined lettering. The paths, not a font, are the production master.
# Coordinates are shared verbatim by SVG, PDF, EPS and raster exports.
G={
'C':(100,'M 96 0 H 52 C 19 0 0 19 0 50 C 0 81 19 100 52 100 H 94 Q 98 100 99 96 L 106 79 H 54 C 34 79 24 69 24 50 C 24 31 34 21 54 21 H 91 Q 94 21 96 17 L 102 5 Q 104 0 96 0 Z'),
'A':(113,'M 5 100 Q 0 100 3 93 L 43 7 Q 46 0 53 0 H 64 Q 71 0 74 7 L 114 93 Q 117 100 111 100 H 93 Q 89 100 87 95 L 82 83 H 54 L 62 65 H 74 L 58 29 L 28 95 Q 26 100 21 100 Z'),
'M':(116,'M 6 0 H 21 Q 25 0 29 5 L 58 42 L 87 5 Q 91 0 95 0 H 110 Q 116 0 116 6 V 94 Q 116 100 110 100 H 95 Q 89 100 89 94 V 41 L 63 73 Q 58 79 53 73 L 27 41 V 94 Q 27 100 21 100 H 6 Q 0 100 0 94 V 6 Q 0 0 6 0 Z'),
'P':(98,'M 6 0 H 52 C 82 0 98 13 98 35 C 98 58 82 71 52 71 H 26 V 94 Q 26 100 20 100 H 6 Q 0 100 0 94 V 6 Q 0 0 6 0 Z M 26 21 V 50 H 51 C 65 50 72 45 72 35 C 72 26 65 21 51 21 Z'),
'U':(104,'M 6 0 H 20 Q 26 0 26 6 V 55 C 26 72 33 80 52 80 C 71 80 78 72 78 55 V 6 Q 78 0 84 0 H 98 Q 104 0 104 6 V 56 C 104 87 85 102 52 102 C 19 102 0 87 0 56 V 6 Q 0 0 6 0 Z'),
'S':(96,'M 90 7 L 84 23 Q 83 27 78 25 C 66 21 58 19 46 19 C 31 19 25 22 25 28 C 25 34 32 37 51 42 C 82 50 96 57 96 74 C 96 94 79 103 47 103 C 29 103 13 99 2 94 Q -1 93 1 88 L 7 74 Q 9 70 13 72 C 25 78 35 81 49 81 C 64 81 71 79 71 74 C 71 68 63 65 44 60 C 13 52 0 45 0 28 C 0 8 16 -2 46 -2 C 64 -2 78 0 87 3 Q 92 4 90 7 Z'),
'G':(109,'M 103 0 H 54 C 19 0 0 19 0 50 C 0 82 20 102 55 102 H 103 Q 109 102 109 96 V 43 H 65 L 56 63 H 84 V 80 H 55 C 34 80 25 70 25 50 C 25 30 35 21 56 21 H 96 Q 99 21 101 17 L 108 5 Q 110 0 103 0 Z'),
'R':(104,'M 6 0 H 52 C 82 0 98 13 98 35 C 98 50 91 60 77 66 L 103 93 Q 109 100 100 100 H 80 Q 76 100 72 95 L 49 71 H 26 V 94 Q 26 100 20 100 H 6 Q 0 100 0 94 V 6 Q 0 0 6 0 Z M 26 21 V 50 H 51 C 65 50 72 45 72 35 C 72 26 65 21 51 21 Z'),
'O':(113,'M 56 -2 C 21 -2 0 18 0 50 C 0 82 21 103 56 103 C 91 103 113 82 113 50 C 113 18 91 -2 56 -2 Z M 56 21 C 77 21 87 32 87 50 C 87 69 77 80 56 80 C 35 80 26 69 26 50 C 26 32 35 21 56 21 Z'),
'I':(26,'M 6 0 H 20 Q 26 0 26 6 V 94 Q 26 100 20 100 H 6 Q 0 100 0 94 V 6 Q 0 0 6 0 Z'),
'L':(83,'M 6 0 H 20 Q 26 0 26 6 V 78 H 77 Q 83 78 83 84 V 94 Q 83 100 77 100 H 6 Q 0 100 0 94 V 6 Q 0 0 6 0 Z'),
'B':(100,'M 6 0 H 54 C 83 0 96 9 96 26 C 96 37 91 44 81 48 C 94 52 100 60 100 73 C 100 92 85 100 55 100 H 6 Q 0 100 0 94 V 6 Q 0 0 6 0 Z M 26 20 V 40 H 52 C 65 40 71 37 71 30 C 71 23 65 20 52 20 Z M 26 59 V 80 H 54 C 68 80 74 77 74 69 C 74 62 68 59 54 59 Z')}

def width(word,spacing=5):
    return sum(G[ch][0] if ch!=' ' else 36 for ch in word)+spacing*(len(word)-1)

def word(word,x,y,scale,color,spacing=5):
    out=[]
    for ch in word:
        if ch!=' ':
            out.append((G[ch][1],x,y,scale,color))
            x+=(G[ch][0]+spacing)*scale
        else: x+=(36+spacing)*scale
    return out

VARIANTS={'principal':(NAVY,RED,NAVY),'inverso':(WHITE,RED,WHITE),'azul':(NAVY,NAVY,NAVY),'rojo':(RED,RED,RED),'negro':('#000000','#000000','#000000'),'blanco':(WHITE,WHITE,WHITE),'gris':(GREY,GREY,GREY)}
LAYOUTS=['horizontal','compacto','sin-firma']

def logo(layout='horizontal',variant='principal'):
    a,b,c=VARIANTS[variant]
    w=width('CAMPUS')+42+width('AGRO')
    if layout=='compacto':
        W=width('CAMPUS')+72; H=345; s=1.30
        out=word('CAMPUS',36,30,1,a)
        out+=word('AGRO',(W-width('AGRO')*s)/2,150,s,b)
        tag_s=.23; tag_w=width('IA LAB',65)*tag_s
        out+=word('IA LAB',(W-tag_w)/2,297,tag_s,c,65)
    else:
        W=w+72; H=220 if layout=='horizontal' else 164
        out=word('CAMPUS',36,30,1,a)
        out+=word('AGRO',36+width('CAMPUS')+42,30,1,b)
        if layout=='horizontal':
            tag_s=.34; tag_w=width('IA LAB',105)*tag_s
            out+=word('IA LAB',(W-tag_w)/2,155,tag_s,c,105)
    return W,H,out

def svg_logo(layout='horizontal',variant='principal'):
    W,H,paths=logo(layout,variant)
    p=''.join(f'<path d="{d}" transform="translate({x:.4f} {y:.4f}) scale({s:.5f})" fill="{color}" fill-rule="evenodd"/>' for d,x,y,s,color in paths)
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W:.3f} {H}" role="img" aria-labelledby="title desc"><title id="title">CAMPUS AGRO'+(' · IA LAB' if layout!='sin-firma' else '')+f'</title><desc id="desc">Logotipo institucional, versión {layout} {variant}. Letras trazadas; fondo transparente.</desc>{p}</svg>'

def path_pdf(c,d):
    ts=re.findall(r'[A-Za-z]|-?\d*\.?\d+',d); i=0; x=y=0; p=c.beginPath()
    while i<len(ts):
        op=ts[i];i+=1
        if op=='Z': p.close();continue
        n={'M':2,'L':2,'H':1,'V':1,'Q':4,'C':6}[op]
        v=list(map(float,ts[i:i+n]));i+=n
        if op=='M': x,y=v;p.moveTo(x,y)
        elif op=='L':x,y=v;p.lineTo(x,y)
        elif op=='H':x=v[0];p.lineTo(x,y)
        elif op=='V':y=v[0];p.lineTo(x,y)
        elif op=='C':p.curveTo(*v);x,y=v[-2:]
        elif op=='Q':
            qx,qy,nx,ny=v
            p.curveTo(x+2*(qx-x)/3,y+2*(qy-y)/3,nx+2*(qx-nx)/3,ny+2*(qy-ny)/3,nx,ny);x,y=nx,ny
    c.drawPath(p,fill=1,stroke=0,fillMode=0)

def cmyk(h):
    rgb=[int(h[i:i+2],16)/255 for i in (1,3,5)]; k=1-max(rgb)
    return (0,0,0,1) if k==1 else tuple((1-v-k)/(1-k) for v in rgb)+(k,)

def draw_logo(c,x,y,w,layout='horizontal',variant='principal',cm=False):
    W,H,paths=logo(layout,variant);scale=w/W
    c.saveState();c.translate(x,y+H*scale);c.scale(scale,-scale)
    for d,px,py,s,color in paths:
        c.saveState();c.translate(px,py);c.scale(s,s)
        c.setFillColor(CMYKColor(*cmyk(color)) if cm else HexColor(color));path_pdf(c,d);c.restoreState()
    c.restoreState()
    return H*scale

for layout in LAYOUTS:
    for variant in VARIANTS:
        name=f'campus-agro-{layout}-{variant}'
        (ROOT/'01_Logos/SVG'/f'{name}.svg').write_text(svg_logo(layout,variant),encoding='utf8')
        for cm,folder in [(False,'PDF_RGB'),(True,'PDF_CMYK')]:
            W,H,_=logo(layout,variant)
            c=canvas.Canvas(str(ROOT/'01_Logos'/folder/f'{name}.pdf'),pagesize=(W,H))
            c.setTitle(f'CAMPUS AGRO | {layout} | {variant}');draw_logo(c,0,0,W,layout,variant,cm);c.save()

def write(rel,text): (ROOT/rel).write_text(text,encoding='utf8')

tokens={'brand':{'name':'CAMPUS AGRO','signature':'IA LAB','version':'1.0','date':'2026-12-02'},'colors':{k:{'hex':v,'rgb':[int(v[i:i+2],16) for i in (1,3,5)],'cmykApproxPercent':[round(a*100) for a in cmyk(v)],'role':'principal' if k in ['azul-profundo','rojo-campus'] else 'secundario' if k=='gris-secundario' else 'neutral'} for k,v in COLORS.items()},'typography':{'family':'Nunito','weights':[400,600,700,800],'fallback':['Segoe UI','sans-serif'],'wordmark':'Trazados propios; no componer el logotipo con una fuente.'},'radius':{'small':'8px','control':'12px','card':'20px'},'spacing':[4,8,12,16,24,32,48,64]}
write('02_Paleta/paleta.json',json.dumps(tokens['colors'],indent=2,ensure_ascii=False))
write('06_Desarrollo/brand-tokens.json',json.dumps(tokens,indent=2,ensure_ascii=False))
write('02_Paleta/campus-agro.gpl','GIMP Palette\nName: CAMPUS AGRO\nColumns: 3\n#\n'+'\n'.join(' '.join(str(int(v[i:i+2],16)) for i in (1,3,5))+' '+k for k,v in COLORS.items())+'\n')
ase=b'ASEF'+struct.pack('>HHI',1,0,len(COLORS))
for k,v in COLORS.items():
    label=(k+'\0').encode('utf-16be');rgb=[int(v[i:i+2],16)/255 for i in (1,3,5)]
    block=struct.pack('>H',len(k)+1)+label+b'RGB '+struct.pack('>fffH',*rgb,0)
    ase+=struct.pack('>HI',1,len(block))+block
(ROOT/'02_Paleta/campus-agro.ase').write_bytes(ase)
css='''/* CAMPUS AGRO · IA LAB | Identidad 1.0 | 2026-12-02
   Archivo de entrega; no se ha instalado en la aplicación. */
@font-face{font-family:Nunito;src:url('../03_Tipografia/nunito-variable.ttf') format('truetype');font-style:normal;font-weight:200 1000;font-display:swap}
:root{
 --brand-navy:#0f172a; --brand-red:#ec1c21; --brand-gray:#525252;
 --brand-white:#fff; --brand-background:#f5f6f8; --brand-border:#dbe1e8;
 --brand-text:var(--brand-navy); --brand-text-secondary:var(--brand-gray);
 --brand-action:#c51217; --brand-action-hover:#ad151a; --brand-focus:#0f172a;
 --brand-font:'Nunito','Segoe UI',sans-serif;
 --brand-radius-sm:8px; --brand-radius-control:12px; --brand-radius-card:20px;
 --brand-space-1:4px; --brand-space-2:8px; --brand-space-3:12px;
 --brand-space-4:16px; --brand-space-6:24px; --brand-space-8:32px;
}
[data-theme="dark"]{--brand-background:#0f172a;--brand-text:#fff;--brand-text-secondary:#d1d5db;--brand-border:#344155;--brand-focus:#fff}
'''
write('06_Desarrollo/brand-tokens.css',css)
write('02_Paleta/paleta.css',':root{'+''.join('--'+k+':'+v+';' for k,v in COLORS.items())+'}\n')
def safe_copy(src,dst):
    if Path(src).resolve()!=Path(dst).resolve():shutil.copy2(src,dst)
font_source=HERE.parent/'public/fonts/aggrio' if (HERE.parent/'public/fonts/aggrio').exists() else HERE.parent/'03_Tipografia'
safe_copy(font_source/'nunito-variable.ttf',ROOT/'03_Tipografia/nunito-variable.ttf')
safe_copy(font_source/'OFL-Nunito.txt',ROOT/'03_Tipografia/OFL-Nunito.txt')
ref=Path(r'C:\Users\mateo\AppData\Local\Temp\codex-clipboard-e3c12b27-6859-4377-b544-a057a348a9ad.png')
if not ref.exists():ref=HERE.parent/'07_Referencias/referencia-aprobada.png'
safe_copy(ref,ROOT/'07_Referencias/referencia-aprobada.png')
write('03_Tipografia/LEEME.txt','Nunito variable, pesos 200-1000. Archivo original incluido con su licencia SIL OFL.\nInterfaz: cuerpo 400/600, títulos 800, controles 700.\nEl lettering del logo es un dibujo vectorial propio; NO es Nunito ni se reconstruye escribiendo el nombre.\n')

def svg_wrap(w,h,body,title):
    return f'<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="0 0 {w} {h}"><title>{escape(title)}</title>{body}</svg>'
def placed_svg(x,y,w,layout='horizontal',variant='principal'):
    W,H,_=logo(layout,variant)
    return f'<g transform="translate({x} {y}) scale({w/W})">'+re.sub(r'^<svg[^>]*>|</svg>$','',svg_logo(layout,variant))+'</g>'

# Editable, native SVG layouts. Labels explicitly identify replaceable fields.
write('05_Aplicaciones/fondo-videollamada-1920x1080.svg',svg_wrap(1920,1080,
    f'<rect width="1920" height="1080" fill="{NAVY}"/><path d="M0 930 H1920 V1080 H0Z" fill="{RED}"/>'+placed_svg(1260,68,580,variant='inverso')+f'<path d="M80 76 V180 H86 V82 H190 V76Z" fill="{WHITE}" opacity=".25"/>','Fondo para videollamada'))
write('05_Aplicaciones/portada-presentacion-1920x1080.svg',svg_wrap(1920,1080,
    f'<rect width="1920" height="1080" fill="{NAVY}"/>'+placed_svg(100,85,940,variant='inverso')+f'<rect x="100" y="440" width="110" height="10" rx="5" fill="{RED}"/><text x="100" y="595" fill="white" font-family="Nunito,Arial,sans-serif" font-size="86" font-weight="800">Título de la presentación</text><text x="103" y="690" fill="#dbe1e8" font-family="Nunito,Arial,sans-serif" font-size="34">Subtítulo · Autor · Fecha</text><path d="M0 1010 H1920 V1080 H0Z" fill="{RED}"/>','Plantilla editable de portada'))
write('05_Aplicaciones/publicacion-cuadrada-1080.svg',svg_wrap(1080,1080,
    f'<rect width="1080" height="1080" fill="{WHITE}"/>'+placed_svg(64,60,820)+f'<rect x="64" y="348" width="952" height="610" rx="28" fill="{NAVY}"/><text x="120" y="487" fill="white" font-family="Nunito,Arial,sans-serif" font-size="60" font-weight="800">Conocimiento</text><text x="120" y="563" fill="white" font-family="Nunito,Arial,sans-serif" font-size="60" font-weight="800">para el campo.</text><text x="120" y="680" fill="#dbe1e8" font-family="Nunito,Arial,sans-serif" font-size="30">Espacio para tu contenido</text><rect x="120" y="779" width="350" height="70" rx="12" fill="{RED}"/><text x="150" y="824" fill="white" font-family="Nunito,Arial,sans-serif" font-size="28" font-weight="700">Conoce el proyecto</text>','Plantilla de publicación cuadrada'))
write('05_Aplicaciones/historia-1080x1920.svg',svg_wrap(1080,1920,
    f'<rect width="1080" height="1920" fill="{NAVY}"/>'+placed_svg(84,240,912,variant='inverso')+f'<rect x="84" y="620" width="912" height="860" rx="32" fill="white"/><text x="140" y="805" fill="{NAVY}" font-family="Nunito,Arial,sans-serif" font-size="66" font-weight="800">Del dato</text><text x="140" y="890" fill="{NAVY}" font-family="Nunito,Arial,sans-serif" font-size="66" font-weight="800">a la cosecha.</text><text x="140" y="1030" fill="{GREY}" font-family="Nunito,Arial,sans-serif" font-size="36">Espacio para tu mensaje</text><rect x="140" y="1230" width="470" height="94" rx="14" fill="#c51217"/><text x="180" y="1291" fill="white" font-family="Nunito,Arial,sans-serif" font-size="36" font-weight="700">Conoce más</text>','Plantilla de historia; contenido en zona central segura'))
write('05_Aplicaciones/firma-correo.html','''<!doctype html><html lang="es"><meta charset="utf-8"><title>Firma CAMPUS AGRO</title><body><table role="presentation" style="font-family:Arial,sans-serif;color:#0f172a"><tr><td style="padding:0 24px 0 0;border-right:3px solid #ec1c21"><img src="../01_Logos/PNG/2400px/campus-agro-horizontal-principal.png" width="270" alt="CAMPUS AGRO · IA LAB"></td><td style="padding-left:24px"><strong style="font-size:18px">Nombre y apellido</strong><br><span style="color:#525252">Cargo o equipo</span><br><span style="font-size:13px">correo@tu-institucion.edu.co</span></td></tr></table><p style="font:12px Arial;color:#525252">Plantilla: reemplaza los campos e inserta el PNG como imagen embebida al instalarla en tu correo.</p></body></html>''')

# Identity manual, designed as a landscape editorial document.
if Path(r'C:\Windows\Fonts\arial.ttf').exists():
    pdfmetrics.registerFont(TTFont('Body',r'C:\Windows\Fonts\arial.ttf'))
    pdfmetrics.registerFont(TTFont('Bold',r'C:\Windows\Fonts\arialbd.ttf'))
else:
    pdfmetrics.registerFont(pdfmetrics.Font('Body','Helvetica','WinAnsiEncoding'))
    pdfmetrics.registerFont(pdfmetrics.Font('Bold','Helvetica-Bold','WinAnsiEncoding'))
MW,MH=1000,650
c=canvas.Canvas(str(ROOT/'04_Manual/Manual-identidad-CAMPUS-AGRO.pdf'),pagesize=(MW,MH))
c.setTitle('CAMPUS AGRO · IA LAB | Manual de identidad visual 1.0')
c.setAuthor('CAMPUS AGRO · IA LAB')
page_no=0
def rect(x,y,w,h,color,r=0):
    c.setFillColor(HexColor(color));c.setStrokeColor(HexColor(color))
    if r:c.roundRect(x,y,w,h,r,stroke=0,fill=1)
    else:c.rect(x,y,w,h,stroke=0,fill=1)
def text(x,y,t,size=14,color=NAVY,bold=False):
    c.setFillColor(HexColor(color));c.setFont('Bold' if bold else 'Body',size);c.drawString(x,y,t)
def paragraph(x,y,t,width=420,size=15,color=GREY,leading=23):
    words=t.split();line=''
    for w in words:
        trial=(line+' '+w).strip()
        if pdfmetrics.stringWidth(trial,'Body',size)>width:
            text(x,y,line,size,color);y-=leading;line=w
        else:line=trial
    if line:text(x,y,line,size,color);y-=leading
    return y
def page(title,sub=''):
    global page_no
    page_no+=1;rect(0,0,MW,MH,WHITE);text(50,602,'CAMPUS AGRO / IA LAB',11,GREY,True)
    rect(50,572,900,2,BORDER);text(50,518,title,32,NAVY,True)
    if sub:paragraph(50,481,sub,900,14)
def end():
    text(50,25,'Identidad visual 1.0  /  02.12.2026',10,GREY);text(924,25,f'{page_no:02}',10,GREY);c.showPage()

page_no+=1;rect(0,0,MW,MH,NAVY);draw_logo(c,60,340,880,variant='inverso');rect(60,269,85,6,RED,3)
text(60,202,'Manual de identidad visual',35,WHITE,True)
text(60,149,'Institucional. Clara. Cercana al campo.',18,'#dbe1e8')
text(60,62,'Versión 1.0  /  02 diciembre 2026',12,'#dbe1e8');c.showPage()
page('Una identidad para el conocimiento aplicado','CAMPUS AGRO · IA LAB es la firma del producto. Su nombre funciona como logotipo.')
paragraph(50,412,'La identidad une el carácter académico de una plataforma universitaria con la claridad de una herramienta de trabajo agrícola. Las letras robustas y los remates suavizados aportan reconocimiento sin perder seriedad.',420,17,NAVY,26)
for i,(a,b) in enumerate([('Institucional','Orden, confianza y rigor.'),('Aplicada','Datos útiles para el trabajo de campo.'),('Accesible','Lenguaje claro y formas amables.')]):
    text(550,412-i*95,a,22,NAVY,True);text(550,380-i*95,b,15,GREY)
text(50,110,'Nombre: CAMPUS AGRO     /     Firma secundaria: IA LAB',16,NAVY,True)
paragraph(50,77,'Las frases de las plantillas son ejemplos editables; no constituyen un eslogan oficial.',900,12)
end()
page('El logotipo principal','Azul profundo para CAMPUS. Rojo para AGRO. IA LAB en azul profundo.')
draw_logo(c,60,270,880)
paragraph(50,175,'El archivo maestro es vectorial: cada letra está dibujada como trazado. Conserva siempre las proporciones, la separación entre palabras y la posición de IA LAB. No se recompone con una tipografía.',900,16)
text(50,90,'Uso preferido: fondo blanco o superficie clara uniforme.',15,NAVY,True);end()
page('Composiciones y jerarquía','Tres composiciones oficiales. El nombre completo debe ser legible en todas.')
draw_logo(c,48,300,548);draw_logo(c,688,240,250,'compacto');draw_logo(c,48,160,548,'sin-firma')
text(50,288,'Horizontal con firma',15,NAVY,True);text(688,218,'Compacta con firma',15,NAVY,True);text(50,145,'Sin firma / espacios de baja altura',15,NAVY,True)
paragraph(50,78,'La versión sin firma conserva el nombre CAMPUS AGRO. IA LAB puede aparecer como texto accesible en el contexto de la página.',900,13)
end()
page('Versiones de color','Usa un archivo preparado para cada fondo, sin recolorear manualmente el original.')
variants=[('principal',WHITE),('inverso',NAVY),('azul',PAPER),('blanco',GREY),('negro',WHITE),('gris',PAPER)]
for i,(v,bg) in enumerate(variants):
    x=50+(i%2)*465;y=320-(i//2)*120
    rect(x,y,435,94,bg,14);draw_logo(c,x+18,y+14,399,variant=v);text(x,y-18,v.capitalize(),12,GREY)
end()
page('Paleta cromática','El azul oscuro y el rojo son principales. El gris es un apoyo, nunca la combinación principal.')
for i,(name,col) in enumerate(list(COLORS.items())[:4]):
    x=50+i*232;rect(x,295,210,132,col,14)
    if col==WHITE:
        c.setStrokeColor(HexColor(BORDER));c.roundRect(x,295,210,132,14,stroke=1,fill=0)
    text(x,267,name.replace('-',' ').capitalize(),16,NAVY,True);text(x,242,col,16,GREY)
    rgb=[int(col[z:z+2],16) for z in (1,3,5)];text(x,219,'RGB '+', '.join(map(str,rgb)),12,GREY)
    text(x,199,'CMYK* '+', '.join(str(round(n*100)) for n in cmyk(col)),12,GREY)
paragraph(50,129,'En composiciones de marca: prioriza azul y blanco; reserva rojo para el nombre AGRO y acentos. El gris sostiene descripciones y contenido secundario. Los fondos de interfaz usan #F5F6F8.',900,14)
paragraph(50,63,'* CMYK es una conversión orientativa sin perfil ICC. La imprenta debe adaptar y probar el color según papel, tinta y proceso. No se asignan equivalencias Pantone.',900,11)
end()
page('Área de reserva y tamaño mínimo','La zona libre protege la lectura cuando el logotipo convive con contenido o marcas.')
draw_logo(c,130,292,740)
c.setStrokeColor(HexColor(RED));c.setDash(4,4);c.rect(130,292,740,logo()[1]/logo()[0]*740,stroke=1,fill=0);c.setDash()
paragraph(50,230,'Módulo x = 1/4 de la altura de las letras principales. Reserva al menos 1x alrededor del arte visible. Los SVG ya incluyen una reserva interior básica; añade aire exterior si el contexto lo requiere.',900,15)
for i,(a,b) in enumerate([('Horizontal con firma','240 px digital / 50 mm impreso'),('Compacta con firma','180 px digital / 38 mm impreso'),('Sin firma','160 px digital / 34 mm impreso')]):
    text(50,137-i*29,a,14,NAVY,True);text(380,137-i*29,b,14,GREY)
text(50,42,'Son mínimos de diseño iniciales: comprueba la lectura en el soporte final.',11,GREY);end()
page('Tipografía de la experiencia','Nunito acompaña la marca en la interfaz y los documentos. El logotipo tiene trazados propios.')
font_path=ROOT/'03_Tipografia/nunito-variable.ttf'
spec=Image.new('RGB',(1720,370),'white');dd=ImageDraw.Draw(spec)
for y,size,weight,line in [(4,78,800,'Del dato a la cosecha.'),(123,46,600,'Fincas, cultivos y conocimiento aplicado.'),(223,34,400,'Aa Bb Cc · Ññ · 0123456789 · ¿Cómo está tu cultivo?')]:
    ff=ImageFont.truetype(str(font_path),size);ff.set_variation_by_axes([weight]);dd.text((0,y),line,font=ff,fill=NAVY)
spec.save(ROOT/'03_Tipografia/muestra-tipografica.png');c.drawImage(ImageReader(spec),50,258,width=900,height=194)
for i,(a,b) in enumerate([('Títulos','Nunito 800 · 32/40 px'),('Subtítulos','Nunito 700 · 24/32 px'),('Texto','Nunito 400/600 · 16/24 px'),('Controles','Nunito 700 · 14/20 px')]):
    text(50+(i%2)*465,197-(i//2)*54,a,15,NAVY,True);text(50+(i%2)*465,174-(i//2)*54,b,13,GREY)
text(50,66,'Licencia SIL Open Font License incluida. Evita pesos menores de 400 en texto funcional.',12,GREY);end()
page('Convivencia con la universidad','El identificador institucional de la universidad mantiene su propio manual y sus archivos oficiales.')
draw_logo(c,55,302,510)
rect(625,300,316,120,PAPER,12);text(649,369,'Logo oficial de la universidad',15,GREY,True);text(649,340,'Insertar archivo autorizado',13,GREY)
paragraph(50,227,'La zona gris es una indicación de posición; no es un nuevo emblema. Mantén ambas marcas separadas, con sus áreas de reserva, y equilibra la altura óptica según el logo oficial.',900,16)
paragraph(50,139,'CAMPUS AGRO no incorpora, redibuja ni sustituye el escudo universitario. Los favicons y los identificadores pequeños deben usar el archivo institucional autorizado cuando esa sea la regla de la app.',900,16)
text(50,60,'El paquete no contiene un logo universitario inventado ni equivalencias institucionales no verificadas.',12,GREY);end()
page('Uso correcto y usos que deben evitarse','La consistencia hace reconocible el nombre en todos los soportes.')
for i,(a,b) in enumerate([('Conservar','Proporción, colores, nombre y aire alrededor.'),('Evitar deformación','No estirar ni comprimir para llenar un espacio.'),('Evitar efectos','Sin sombras, biseles, contornos ni degradados en el logo.'),('Evitar cambios de letras','No alterar el corte de la A ni redondear cada archivo a mano.'),('Evitar bajo contraste','No usar rojo sobre azul para texto pequeño de interfaz.'),('Evitar fondos cargados','Sobre fotografía, usa una placa uniforme y respeta la reserva.')]):
    text(50,413-i*56,a,17,NAVY,True);text(315,413-i*56,b,14,GREY)
end()

def lum(h):
    vals=[int(h[i:i+2],16)/255 for i in (1,3,5)]
    vals=[v/12.92 if v<=.04045 else ((v+.055)/1.055)**2.4 for v in vals]
    return sum(a*b for a,b in zip(vals,[.2126,.7152,.0722]))
def contrast(a,b):
    x,y=sorted([lum(a),lum(b)]);return (y+.05)/(x+.05)
page('Interfaz: color que también se puede leer','La paleta de marca y los colores de las acciones tienen funciones distintas.')
pairs=[('Azul sobre blanco',NAVY,WHITE),('Gris sobre blanco',GREY,WHITE),('Rojo de marca sobre blanco',RED,WHITE),('Blanco sobre rojo de acción',WHITE,'#C51217')]
for i,(label,fg,bg) in enumerate(pairs):
    y=390-i*63;rect(50,y-12,280,45,bg,8);text(65,y+3,'Texto de ejemplo',17,fg,True)
    ratio=contrast(fg,bg);text(360,y+3,f'{label}: {ratio:.2f}:1',15,NAVY,True)
    text(360,y-17,'Texto normal: contraste suficiente (4.5:1)' if ratio>=4.5 else 'Reservar para marca o texto grande; no texto normal.',12,GREY)
paragraph(50,94,'Acciones con texto blanco: #C51217; hover #AD151A. El rojo #EC1C21 se mantiene en el logotipo. Focus visible: contorno azul sobre claro y blanco sobre oscuro. Los estados de error, éxito y advertencia no se confunden con el color de marca.',900,13)
end()
page('Forma, espaciado y lenguaje','Esquinas amables y estructura clara; sin convertir todo en pastillas.')
for x,w,h,r,label in [(50,235,65,8,'Pequeño · 8 px'),(355,235,65,12,'Control · 12 px'),(660,290,130,20,'Tarjeta · 20 px')]:
    rect(x,323,w,h,NAVY,r);text(x,300,label,15,NAVY,True)
paragraph(50,238,'Retícula: pasos de 4 y 8 px. Espaciados de referencia: 4, 8, 12, 16, 24, 32, 48 y 64 px. Iconos de interfaz: trazo uniforme de 2 px, remates redondos y caja de 24 px.',900,15)
paragraph(50,152,'Voz: directa, útil y cercana. Usa “Crear finca”, “Guardar cambios” o “Registrar cosecha”. Prioriza indicaciones concretas. La fotografía debe mostrar trabajo agrícola real y respetar la representación de las personas.',900,15)
end()
page('Aplicaciones de la identidad','Plantillas editables para adaptar contenido sin cambiar la marca.')
rect(50,210,435,222,NAVY,16);draw_logo(c,70,350,390,variant='inverso');text(75,290,'Conocimiento para el campo.',20,WHITE,True);rect(75,246,140,26,RED,7)
rect(515,210,435,222,PAPER,16);draw_logo(c,535,349,390);text(540,290,'Del dato a la cosecha.',22,NAVY,True);text(540,252,'Plantillas abiertas, contenido editable.',13,GREY)
paragraph(50,151,'Incluye: portada de presentación, publicación cuadrada, historia vertical, fondo de videollamada, hoja membretada A4, firma de correo y muestra de componentes de interfaz. Los SVG mantienen textos editables; usa Nunito instalada para conservar la tipografía.',900,15)
text(50,61,'Estas aplicaciones son propuestas gráficas; no se ha modificado el código ni el aspecto de la app.',12,GREY);end()
page('Archivos y entrega','Escoge el formato por su destino. Los fondos de los logos son transparentes.')
rows=[('SVG','Máster escalable para web, Figma, Illustrator o Inkscape.'),('PNG 2400 / 4800 px','Imágenes con transparencia para presentaciones y documentos.'),('PDF RGB','Logotipo vectorial para flujo digital o impresión gestionada por proveedor.'),('PDF CMYK','Conversión orientativa para imprenta; requiere prueba y perfil de salida.'),('ASE / GPL / JSON / CSS','Paleta para diseño e integración técnica.'),('TTF + OFL','Fuente variable Nunito y licencia de redistribución.')]
for i,(a,b) in enumerate(rows):
    text(50,412-i*48,a,15,NAVY,True);paragraph(285,412-i*48,b,650,13,leading=18)
paragraph(50,85,'Abre INDICE.html para explorar variantes y aplicaciones. Conserva 08_Fuentes para regenerar y modificar el sistema de forma consistente. Las vistas de referencia son conceptuales; los SVG de 01_Logos son los maestros normalizados.',900,13)
end();c.save()

# Printable stationery, no fabricated addresses or university marks.
c=canvas.Canvas(str(ROOT/'05_Aplicaciones/hoja-membretada-A4.pdf'),pagesize=(595.276,841.89))
c.setTitle('CAMPUS AGRO | Hoja membretada A4');draw_logo(c,44,720,340)
c.setStrokeColor(HexColor(BORDER));c.line(44,697,551,697)
c.setFillColor(HexColor(RED));c.roundRect(44,51,52,4,2,stroke=0,fill=1)
c.setFillColor(HexColor(GREY));c.setFont('Body',9);c.drawString(44,33,'CAMPUS AGRO · IA LAB');c.save()

# HTML component study and accessible examples, local and self-contained.
write('05_Aplicaciones/componentes-interfaz.html','''<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>CAMPUS AGRO · Componentes</title><link rel="stylesheet" href="../06_Desarrollo/brand-tokens.css"><style>*{box-sizing:border-box}body{margin:0;background:var(--brand-background);font:16px/1.5 var(--brand-font);color:var(--brand-text)}header{background:#0f172a;padding:28px max(24px,6vw)}header img{width:340px;max-width:100%}main{max-width:1080px;margin:40px auto;padding:24px}h1{font-size:40px;line-height:1.15}p{color:#525252}section{margin-top:28px;background:white;border:1px solid #dbe1e8;border-radius:20px;padding:28px}button,input{font:inherit;border-radius:12px}button{padding:12px 20px;border:0;font-weight:800;cursor:pointer;background:#c51217;color:white}button:hover{background:#ad151a}.secondary{background:#0f172a}.secondary:hover{background:#23304b}:focus-visible{outline:3px solid #0f172a;outline-offset:4px}label{display:block;font-weight:700;margin-bottom:8px}input{border:1px solid #8a929f;padding:12px;width:min(100%,420px);color:#0f172a}nav{display:flex;gap:14px;flex-wrap:wrap}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px}.stat{border-left:4px solid #ec1c21;padding-left:20px}.stat strong{display:block;font-size:36px}.tag{display:inline-block;padding:4px 12px;border-radius:8px;background:#eef2f7;color:#0f172a;font-weight:700}small{display:block;color:#525252}</style><header><img src="../01_Logos/SVG/campus-agro-horizontal-inverso.svg" alt="CAMPUS AGRO · IA LAB"></header><main><span class="tag">Muestra visual</span><h1>El campo, con información clara.</h1><p>Propuesta de componentes. Los datos de ejemplo no proceden de la aplicación.</p><section><h2>Acciones y controles</h2><nav><button type="button">Registrar cosecha</button><button class="secondary" type="button">Ver trazabilidad</button></nav><div style="margin-top:28px"><label for="finca">Nombre de la finca</label><input id="finca" placeholder="Ej. La Esperanza"><small>Usa el nombre con el que identificas tu finca.</small></div></section><section class="grid"><div class="stat"><small>Fincas de ejemplo</small><strong>08</strong></div><div class="stat"><small>Lotes de ejemplo</small><strong>24</strong></div><div class="stat"><small>Próxima labor</small><strong>Riego</strong></div></section></main></html>''')

write('00_Empezar/LEEME.md','''# CAMPUS AGRO · IA LAB — Identidad visual 1.0

Fecha: 2 de diciembre de 2026.

## Decisión de marca

Azul profundo **#0F172A** y rojo **#EC1C21** son los colores principales. Gris **#525252** es secundario. Se conserva el lettering institucional con esquinas suavizadas. El máster es una reconstrucción vectorial normalizada de la referencia aprobada, no un recorte de la imagen conceptual.

## Empieza aquí

1. Abre `../INDICE.html`: galería local con enlaces a los archivos.
2. Lee `../04_Manual/Manual-identidad-CAMPUS-AGRO.pdf`.
3. Para web, usa `../01_Logos/SVG/campus-agro-horizontal-principal.svg`.
4. Sobre azul oscuro, usa `campus-agro-horizontal-inverso.svg`.
5. Para presentaciones o documentos, usa PNG transparente; si lo quieres pequeño, reduce sus dimensiones de visualización.

## Carpetas

| Carpeta | Contenido |
|---|---|
| 01_Logos | 3 composiciones × 7 variantes; SVG, PNG 2400/4800 px y PDF RGB/CMYK |
| 02_Paleta | Colores HEX/RGB/CMYK orientativo, ASE, GPL, CSS y JSON |
| 03_Tipografia | Nunito variable original, licencia OFL y espécimen |
| 04_Manual | Manual de identidad PDF |
| 05_Aplicaciones | Plantillas SVG, PNG y PDF; firma HTML; componentes HTML |
| 06_Desarrollo | Tokens CSS/JSON y guía de integración |
| 07_Referencias | Imagen aprobada original, solo como referencia |
| 08_Fuentes | Script de construcción para reproducir la entrega |

## Variantes

- `principal`: CAMPUS azul / AGRO rojo / IA LAB azul.
- `inverso`: CAMPUS blanco / AGRO rojo / IA LAB blanco, para fondo azul oscuro.
- `azul`, `rojo`, `negro`, `blanco`, `gris`: monocromáticas.
- `horizontal`: nombre y firma IA LAB debajo.
- `compacto`: dos líneas, con IA LAB debajo.
- `sin-firma`: una sola línea sin IA LAB, para espacio reducido.

Los SVG y PNG NO incluyen fondo; la galería los sitúa en placas de demostración. Los PDF blancos también tienen el fondo transparente y pueden parecer vacíos en un visor de página blanca: colócalos sobre fondo oscuro.

## Tipografía, impresión y universidad

Las letras del logo son trazados propios; Nunito es la tipografía de apoyo, no una fuente para rehacerlo. Los SVG de las aplicaciones contienen textos editables y conviene instalar Nunito para editarlos. Los PNG de las aplicaciones ya incluyen la fuente renderizada.

Los PDF CMYK son vectoriales, con conversión matemática orientativa, sin perfil ICC ni certificación PDF/X. Validar pruebas y perfil con la imprenta antes de tiradas. Las plantillas digitales no son archivos con sangrado de imprenta.

El logo oficial de la universidad debe proceder de su archivo autorizado. No se ha creado un emblema alternativo ni favicon con iniciales. La zona de convivencia del manual es una indicación de espacio, no un logo para publicar.

No se ha instalado ni aplicado esta identidad en la app. El paquete es una entrega de diseño independiente. Las frases, nombres, cifras y campos de las aplicaciones son ejemplos editables.
''')
write('06_Desarrollo/INTEGRACION.md','''# Integración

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
''')

# Index generated after renders; filled in finish script.
print(json.dumps({'root':str(ROOT),'svg_logos':len(list((ROOT/'01_Logos/SVG').glob('*.svg'))),'manual_pages':page_no,'contrast':{label:round(contrast(fg,bg),3) for label,fg,bg in pairs}},ensure_ascii=False))
