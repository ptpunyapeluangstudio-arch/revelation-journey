// Menulis admin/data/situs.json dari bahasa.js dan app.js, supaya dashboard tahu teks bawaan dan terjemahannya.
// Dijalankan alat/unggah.sh: node alat/data.js <folder situs>
const fs=require('fs'),d=process.argv[2]||'.',b=fs.readFileSync(d+'/bahasa.js','utf8'),a=fs.readFileSync(d+'/app.js','utf8');
const kamus=eval('('+b.slice(b.indexOf('const KAMUS=')+12,b.indexOf('\n}};')+3)+')').en;
const ambil=n=>{const m=a.match(new RegExp(`const ${n}=semua\\((\\[[\\s\\S]*?\\])\\);`));if(!m)throw Error('tidak ditemukan: '+n);return eval(m[1])};
const o={en:kamus,galeri:ambil('GALERI'),
 daftar:{
  kota:{judul:'Kartu tujuh kota',isi:ambil('KOTA').map(k=>({foto:k[6],teks:[k[0],k[1],k[2],k[3],k[7]]}))},
  alur:{judul:'Empat kisah',isi:ambil('KISAH').map(k=>({foto:k[0],teks:[k[1],k[2],k[3]]}))},
  reg:{judul:'Kartu tiga tujuan',isi:ambil('KAWASAN').map(k=>({foto:k.f,teks:[k.n,k.t,k.a]}))},
  pol:{judul:'Foto kecil di peta',isi:ambil('POLAROID').map(k=>({foto:k[0],teks:[k[1],k[2]]}))},
  testi:{judul:'Undangan berbagi cerita',isi:ambil('UNDANGAN').map(k=>({teks:k}))}}};
fs.mkdirSync(d+'/admin/data',{recursive:true});fs.writeFileSync(d+'/admin/data/situs.json',JSON.stringify(o));
