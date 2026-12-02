const fs=require('fs'),path=require('path');
let sharp;
try{sharp=require('sharp')}catch{sharp=require('C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1130-1169-0_26.1130.1169.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/sharp')}
const root=process.env.CAMPUS_BRAND_OUTPUT||(path.basename(__dirname)==='08_Fuentes'?path.dirname(__dirname):path.join(__dirname,'campus-agro-identidad-visual-v1'));
async function main(){
 const logos=fs.readdirSync(path.join(root,'01_Logos/SVG')).filter(f=>f.endsWith('.svg'));
 for(const file of logos){
  for(const size of [2400,4800]){
   await sharp(path.join(root,'01_Logos/SVG',file)).resize({width:size}).png().toFile(path.join(root,'01_Logos/PNG',size+'px',file.replace('.svg','.png')));
  }
 }
 for(const file of fs.readdirSync(path.join(root,'05_Aplicaciones')).filter(f=>f.endsWith('.svg'))){
  await sharp(path.join(root,'05_Aplicaciones',file)).png().toFile(path.join(root,'05_Aplicaciones',file.replace('.svg','.png')));
 }
 const variants=['principal','inverso','azul','rojo','negro','blanco','gris'];
 const blocks=[];
 for(let i=0;i<variants.length;i++){
  let bg=['inverso','blanco'].includes(variants[i])?'#0F172A':'#FFFFFF';
  let png=await sharp(path.join(root,'01_Logos/SVG',`campus-agro-horizontal-${variants[i]}.svg`)).resize({width:880}).png().toBuffer();
  blocks.push({input:Buffer.from(`<svg width="940" height="200"><rect width="940" height="200" rx="18" fill="${bg}"/></svg>`),left:30,top:30+i*225});
  blocks.push({input:png,left:60,top:45+i*225});
 }
 await sharp({create:{width:1000,height:1625,channels:4,background:'#e7ebf0'}}).composite(blocks).png().toFile(path.join(root,'04_Manual/vista-variantes.png'));
 await sharp(path.join(root,'04_Manual/resumen-identidad.svg')).png().toFile(path.join(root,'04_Manual/resumen-identidad.png'));
 console.log(JSON.stringify({pngLogos:logos.length*2,applications:fs.readdirSync(path.join(root,'05_Aplicaciones')).filter(f=>f.endsWith('.svg')).length,preview:'04_Manual/vista-variantes.png'}));
}
main().catch(e=>{console.error(e);process.exit(1)});
