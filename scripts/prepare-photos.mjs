import sharp from 'sharp';
import {mkdir,writeFile} from 'node:fs/promises';
const photos = [
  {
    "name": "impianto-industriale",
    "id": 29512491
  },
  {
    "name": "moduli-fotovoltaici",
    "id": 9799739
  },
  {
    "name": "analisi-consumi",
    "id": 8441821
  },
  {
    "name": "dimensionamento",
    "id": 35691079
  },
  {
    "name": "ambiente",
    "id": 35501729
  },
  {
    "name": "investimenti",
    "id": 8730981
  },
  {
    "name": "installazione",
    "id": 14613940
  },
  {
    "name": "energia-rinnovabile",
    "id": 36396400
  },
  {
    "name": "analisi-economica",
    "id": 8069402
  }
];
await mkdir('public/foto',{recursive:true});
for (const [i,p] of photos.entries()) {
 const width=i===0?1200:720, height=i===0?900:450;
 const url='https://images.pexels.com/photos/'+p.id+'/pexels-photo-'+p.id+'.jpeg?auto=compress&cs=tinysrgb&w='+width;
 const res=await fetch(url,{signal:AbortSignal.timeout(30000)});
 if(!res.ok) throw Error('Photo '+p.id+': HTTP '+res.status);
 const input=Buffer.from(await res.arrayBuffer());
 const buf=await sharp(input).rotate().resize(width,height,{fit:'cover'}).webp({quality:77}).toBuffer();
 if(buf.length>350000) throw Error('Image exceeds budget: '+p.name);
 await writeFile('public/foto/'+p.name+'.webp',buf);
 console.log(p.name,buf.length);
}
