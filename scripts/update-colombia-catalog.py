"""Download the public DANE DIVIPOLA snapshot; no runtime external requests."""
from pathlib import Path
from datetime import datetime, timedelta, timezone
import json, urllib.request, urllib.parse, unicodedata

ROOT=Path(__file__).resolve().parent.parent
SOURCE='https://www.datos.gov.co/resource/gdxc-w37w.json'
def get(params):
    url=SOURCE+'?'+urllib.parse.urlencode(params)
    request=urllib.request.Request(url,headers={'User-Agent':'CAMPUS-AGRO/1.0 public DIVIPOLA catalog'})
    with urllib.request.urlopen(request,timeout=45) as response:return json.load(response)
def display(value):
    value=' '.join(value.strip().split()).title()
    for token in ['De','Del','Y']:value=value.replace(' '+token+' ',' '+token.lower()+' ')
    return value.replace('D.c.','D.C.').replace('Bogotá, D.C.','Bogotá D.C.')
def sort_key(value):
    return ''.join(c for c in unicodedata.normalize('NFD',value) if not unicodedata.combining(c)).casefold()

rows=get({'$limit':5000,'$order':'cod_mpio'})
count=int(get({'$select':'count(*)'})[0]['count'])
assert len(rows)==count, 'Incomplete source download'
departments={};codes=set()
for row in rows:
    dc=row['cod_dpto'].zfill(2);mc=row['cod_mpio'].zfill(5)
    assert mc.startswith(dc) and mc not in codes
    codes.add(mc)
    department=departments.setdefault(dc,{'code':dc,'name':display(row['dpto']),'municipalities':[]})
    department['municipalities'].append({'code':mc,'name':display(row['nom_mpio']),'kind':row['tipo_municipio']})
assert len(departments)==33 and len(codes)>1100
for department in departments.values():department['municipalities'].sort(key=lambda m:sort_key(m['name']))
catalog={'country':'Colombia','source':{'publisher':'Departamento Administrativo Nacional de Estadística - DANE','dataset':'DIVIPOLA - Códigos municipios','url':'https://www.datos.gov.co/Mapas-Nacionales/DIVIPOLA-C-digos-municipios/gdxc-w37w','api':SOURCE,'retrievedAt':str(datetime.now(timezone(timedelta(hours=-5))).date()),'recordCount':count},'departments':sorted(departments.values(),key=lambda d:sort_key(d['name']))}
target=ROOT/'resources/data/colombia.json';target.parent.mkdir(parents=True,exist_ok=True)
target.write_text(json.dumps(catalog,ensure_ascii=False,indent=2)+'\n',encoding='utf8')
print(json.dumps({'departmentsAndBogota':len(departments),'localities':count,'kinds':sorted({r['tipo_municipio'] for r in rows}),'saved':str(target)},ensure_ascii=False))
