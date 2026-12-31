// Formulir dashboard dibangun dari data JSON di halaman. Teks selalu dipasang sebagai teks, tidak pernah sebagai html.
{
const $=(s,e=document)=>e.querySelector(s),$$=(s,e=document)=>[...e.querySelectorAll(s)];
const el=(n,a={},...k)=>{const e=document.createElement(n);for(const [x,v] of Object.entries(a)){if(v==null||v===false)continue;if(x.startsWith('on'))e.addEventListener(x.slice(2),v);else if(x in e&&!['list','form'].includes(x))e[x]=v;else e.setAttribute(x,v)}e.append(...k.flat().filter(x=>x!=null&&x!==false));return e};
let jam;const kabar=(t,buruk)=>{const k=$('#kabar');k.textContent=t;k.className=buruk?'buruk':'';k.hidden=false;clearTimeout(jam);jam=setTimeout(()=>k.hidden=true,buruk?7000:3500)};
const kirim=async d=>{const f=d instanceof FormData;let r,j;
 try{r=await fetch('./',{method:'POST',headers:{'X-Dashboard':'1',...(f?{}:{'Content-Type':'application/json'})},body:f?d:JSON.stringify(d)})}catch{throw Error('Tidak tersambung ke server. Periksa internet Anda.')}
 try{j=await r.json()}catch{throw Error('Server menolak permintaan ini (kode '+r.status+').')}
 if(j.salah)throw Error(j.salah);if(!r.ok)throw Error('Gagal, kode '+r.status);return j};
const usai=j=>{kotor=false;if(j.ke)location.href=j.ke;else{if(j.pesan)kabar(j.pesan);if(j.muat)setTimeout(()=>location.reload(),700)}};
let kotor=false;addEventListener('beforeunload',e=>{if(kotor)e.preventDefault()});

$$('form[data-aksi]').forEach(f=>f.addEventListener('submit',async e=>{e.preventDefault();const b=$('.btn',f),s=$('.salah',f);b.disabled=true;s.hidden=true;
 try{usai(await kirim({aksi:f.dataset.aksi,...Object.fromEntries(new FormData(f))}));if(f.dataset.aksi=='akun')f.reset()}catch(x){s.textContent=x.message;s.hidden=false}b.disabled=false}));
$('#keluar')?.addEventListener('click',()=>kirim({aksi:'keluar'}).then(usai,()=>location.reload()));
$('#buka')?.addEventListener('click',e=>e.currentTarget.setAttribute('aria-expanded',document.body.classList.toggle('terbuka')));
$$('[data-hapus-akun]').forEach(b=>b.onclick=()=>confirm(`Hapus akun ${b.dataset.nama}?`)&&kirim({aksi:'akun',buat:'hapus',id:b.dataset.hapusAkun}).then(usai,x=>kabar(x.message,1)));

const kerja=$('#kerja'),D=$('#data')?JSON.parse($('#data').textContent):{};
if(kerja){
const kepala=(j,p,...t)=>el('div',{className:'kepala'},el('div',{},el('h1',{},j),p&&el('p',{},p)),...t);
const foto=async f=>{if(f.size>25e6)throw Error('Foto lebih dari 25 MB. Kecilkan dulu.');let b=f;
 // Dikecilkan di sini dulu supaya cepat dan tidak ditolak batas unggahan hosting
 try{const g=await createImageBitmap(f,{imageOrientation:'from-image'}),k=Math.min(1,1800/Math.max(g.width,g.height)),c=el('canvas',{width:Math.round(g.width*k),height:Math.round(g.height*k)}),x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,c.width,c.height);x.drawImage(g,0,0,c.width,c.height);b=await new Promise(r=>c.toBlob(r,'image/jpeg',.88))||f}catch{}
 const d=new FormData;d.append('aksi','foto');d.append('foto',b,b==f?f.name:f.name.replace(/\.\w+$/,'')+'.jpg');return (await kirim(d)).foto};
// Satu isian foto: gambar, tombol ganti, dan nilai di data-nilai
const isianFoto=(label,nilai,asal,kunci)=>{const g=el('img',{src:'../'+nilai,alt:'',loading:'lazy'}),b=el('span',{className:'btn polos'},'Ganti foto');
 const w=el('div',{className:'foto'},el('span',{className:'lbl'},label),g);w.dataset.k=kunci;w.dataset.nilai=nilai;
 const set=n=>{w.dataset.nilai=n;g.src='../'+n;if(asal)balik.hidden=n==asal;kotor=true};
 const i=el('input',{type:'file',accept:'image/jpeg,image/png,image/webp','aria-label':'Ganti '+label,onchange:async()=>{if(!i.files[0])return;b.textContent='Mengunggah…';try{set(await foto(i.files[0]));kabar('Foto siap. Klik Simpan supaya tampil.')}catch(x){kabar(x.message,1)}b.textContent='Ganti foto';i.value=''}});
 const balik=el('button',{type:'button',className:'tautan',hidden:!asal||nilai==asal,onclick:()=>set(asal)},'Pakai foto asli');
 w.append(el('div',{className:'baris'},el('label',{className:'unggah'},i,b),balik));return w};
const isian=(k,label,nilai,o={})=>{let e;
 if(o.jenis=='pilih')e=el('select',{},Object.entries(o.isi).map(([v,n])=>el('option',{value:v,selected:v==nilai},n)));
 else if(o.jenis=='cek'){e=el('input',{type:'checkbox',checked:!!nilai});e.dataset.k=k;return el('label',{className:'cek1'},e,el('span',{},label,o.kecil&&el('small',{},o.kecil)))}
 else if(o.baris)e=el('textarea',{rows:o.baris,value:nilai??''});else e=el('input',{type:o.jenis||'text',value:nilai??''});
 if(o.maks)e.maxLength=o.maks;if(o.contoh)e.placeholder=o.contoh;if(o.wajib)e.required=true;e.dataset.k=k;
 return el('label',{className:o.lebar?'lebar':''},label,e,o.kecil&&el('small',{},o.kecil))};
const ambil=w=>Object.fromEntries($$('[data-k]',w).map(e=>[e.dataset.k,e.classList.contains('foto')?e.dataset.nilai:e.type=='checkbox'?e.checked:e.value]));
// Kolom kanan: simpan dan riwayat
const sisi=(kumpul,o={})=>{const s=el('p',{className:'salah',role:'alert',hidden:true}),b=el('button',{className:'btn',type:'submit'},'Simpan');
 const r=el('div',{className:'samping'},el('div',{className:'kartu simpan'},b,s,o.lihat&&el('a',{href:o.lihat,target:'_blank',rel:'noopener'},'Lihat di website')),
  D.riwayat?.length>0&&el('details',{className:'kartu'},el('summary',{},'Riwayat'),el('ul',{className:'cek'},D.riwayat.map(v=>el('li',{},el('span',{},v.waktu,el('small',{},'sebelum diubah '+v.oleh)),el('button',{type:'button',className:'tautan',onclick:()=>confirm(`Kembalikan isi seperti sebelum ${v.waktu}?`)&&kirim({aksi:'pulihkan',bagian:D.p,hal:D.hal,versi:v.id}).then(usai,x=>kabar(x.message,1))},'Kembalikan'))))),
  o.bawaan&&el('button',{type:'button',className:'hapus',onclick:()=>confirm(o.bawaan)&&kirim({aksi:'bawaan',bagian:D.p,hal:D.hal}).then(usai,x=>kabar(x.message,1))},'Kembali ke isi bawaan'),o.tip&&el('div',{className:'kartu kecil'},o.tip.map(t=>el('p',{},t))));
 return [r,async e=>{e.preventDefault();b.disabled=true;s.hidden=true;try{usai(await kirim({aksi:'simpan',bagian:D.p,hal:D.hal,isi:kumpul()}))}catch(x){s.textContent=x.message;s.hidden=false;kabar(x.message,1)}b.disabled=false}]};
const formulir=(kpl,badan,kumpul,o)=>{const [r,kirimkan]=sisi(kumpul,o),f=el('form',{noValidate:true,onsubmit:kirimkan},kpl,el('div',{className:'kolom'},badan,r));f.addEventListener('input',()=>kotor=true);kerja.append(f)};

// Daftar kartu yang bisa ditambah, digeser, dan dihapus
const daftar=(o)=>{
 const w=el('div',{className:'daftar'}),kosong=el('p',{className:'kosong kartu'},o.kosong);
 const cek=()=>kosong.hidden=w.children.length>0;
 const kartu=(x,buka)=>{const j=el('b',{}),c=el('span',{className:'cap'}),g=o.gambar&&el('img',{alt:'',loading:'lazy'}),isi=el('div',{className:'isi'},o.isian(x));
  const k=el('details',{className:'kartu butir',open:buka},el('summary',{},g,j,c),isi,el('div',{className:'alat'},
   el('button',{type:'button',className:'tautan',onclick:()=>{k.previousElementSibling?.before(k);kotor=true}},'Naikkan'),el('button',{type:'button',className:'tautan',onclick:()=>{k.nextElementSibling?.after(k);kotor=true}},'Turunkan'),
   el('button',{type:'button',className:'hapus',onclick:()=>{if(confirm('Hapus ini?')){k.remove();cek();kotor=true}}},'Hapus')));
  const segar=()=>{const v=ambil(isi);j.textContent=o.judul(v)||'Baru';const [t,ya]=o.cap(v);c.textContent=t;c.className='cap'+(ya?' ya':'');if(g)g.src='../'+v.foto};
  isi.addEventListener('input',segar);new MutationObserver(segar).observe(isi,{subtree:true,attributes:true,attributeFilter:['data-nilai']});segar();return k};
 const tambah=o.tambah?o.tambah(x=>{const k=kartu(x,true);o.depan?w.prepend(k):w.append(k);cek();kotor=true;k.scrollIntoView({block:'center'});$('input,textarea,select',k)?.focus({preventScroll:true})}):null;
 w.append(...D.isi.map(x=>kartu(x)));cek();
 formulir(kepala(o.nama,o.uraian,tambah),el('div',{},kosong,w),()=>[...w.children].map(k=>ambil($('.isi',k))),o)};
const tombol=(t,x)=>buat=>el('button',{type:'button',className:'btn polos',onclick:()=>buat({...x})},t);
const dua=(k,label,x,o={})=>el('div',{className:'dua'},isian(k,label,x[k],o),isian(k+'_en',label+' (Inggris)',x[k+'_en'],{...o,wajib:false,contoh:'',kecil:''}));
const cap=v=>v.tampil?['Tampil',1]:['Disembunyikan'];
const hari=new Date().toLocaleDateString('sv');

({
jadwal(){daftar({nama:'Jadwal & harga',uraian:'Tampil di beranda dan di halaman tujuannya, diurutkan menurut tanggal.',kosong:'Belum ada jadwal, jadi bagian jadwal tidak muncul di website.',judul:v=>[v.judul,v.mulai&&v.mulai.split('-').reverse().join('/')].filter(Boolean).join(', '),
 cap:v=>v.tampil&&v.mulai&&v.mulai<hari?['Sudah lewat']:cap(v),lihat:'../#jadwal',
 tip:['Jadwal yang tanggal berangkatnya sudah lewat otomatis hilang dari website.','Rute, termasuk, dan tidak termasuk: tulis satu butir per baris. Versi Inggrisnya dipasangkan baris demi baris.','Kolom Inggris yang kosong menampilkan teks Indonesia.'],
 tambah:tombol('Tambah jadwal',{tujuan:'turkiye',status:'buka',tampil:false}),
 isian:x=>[el('div',{className:'dua'},isian('tujuan','Tujuan',x.tujuan,{jenis:'pilih',isi:D.tujuan}),isian('status','Status',x.status,{jenis:'pilih',isi:D.status})),
  dua('judul','Nama trip',x,{maks:100,contoh:'Turkiye, 7 Gereja Mula-Mula'}),el('div',{className:'dua'},isian('mulai','Tanggal berangkat',x.mulai,{jenis:'date'}),isian('selesai','Tanggal pulang',x.selesai,{jenis:'date'})),
  dua('harga','Harga',x,{maks:60,contoh:'Rp … per orang',kecil:'Kosongkan kalau belum mau ditampilkan.'}),dua('ket','Keterangan',x,{baris:3}),dua('rute','Rute perjalanan',x,{baris:5,contoh:'Hari 1: …'}),dua('termasuk','Termasuk',x,{baris:4}),dua('tidak','Tidak termasuk',x,{baris:4}),
  isian('tampil','Tampilkan di website',x.tampil,{jenis:'cek'})]})},
galeri(){daftar({nama:'Galeri',uraian:'Sepuluh foto pertama yang tampil juga muncul di beranda.',kosong:'Galeri masih kosong.',judul:v=>v.n,cap,gambar:true,lihat:'../galeri.html',depan:true,bawaan:D.diubah&&'Kembalikan galeri ke foto bawaan website?',tip:['Pakai foto milik sendiri atau yang izinnya jelas.','Kredit fotografer di bagian bawah website berlaku untuk foto bawaan.'],
 tambah:buat=>{const b=el('span',{className:'btn polos'},'Tambah foto'),i=el('input',{type:'file',multiple:true,accept:'image/jpeg,image/png,image/webp','aria-label':'Tambah foto galeri',onchange:async()=>{b.textContent='Mengunggah…';for(const f of [...i.files])try{buat({foto:await foto(f),n:'',k:'turkiye',g:'Turkiye',tampil:true})}catch(x){kabar(x.message,1)}b.textContent='Tambah foto';i.value=''}});return el('label',{className:'unggah'},i,b)},
 isian:x=>[isianFoto('Foto',x.foto,null,'foto'),dua('n','Nama tempat',x,{maks:80}),el('div',{className:'dua'},isian('g','Negara atau kawasan',x.g,{maks:30,contoh:'Turkiye'}),isian('k','Saringan',x.k,{jenis:'pilih',isi:{...D.tujuan,lain:'Lainnya'}})),isian('tampil','Tampilkan di website',x.tampil,{jenis:'cek'})]})},
testimoni(){daftar({nama:'Testimoni',uraian:'Tampil di beranda. Selama kosong, bagian itu berisi undangan berbagi cerita.',kosong:'Belum ada testimoni.',judul:v=>v.nama,cap,lihat:'../#testimoni',tip:['Pasang hanya cerita asli, dan minta izin orangnya dulu.'],tambah:tombol('Tambah testimoni',{tampil:true}),
 isian:x=>[dua('cerita','Cerita',x,{baris:5,maks:900}),el('div',{className:'dua'},isian('nama','Nama',x.nama,{maks:80}),isian('kota','Kota atau gereja',x.kota,{maks:80})),isian('trip','Trip yang diikuti',x.trip,{maks:80,contoh:'Turkiye'}),isian('tampil','Tampilkan di website',x.tampil,{jenis:'cek'})]})},
faq(){daftar({nama:'FAQ',uraian:'Pertanyaan di halaman FAQ dan di beranda.',kosong:'Belum ada pertanyaan.',judul:v=>v.t,cap,lihat:'../faq.html',bawaan:D.diubah&&'Kembalikan FAQ ke isi bawaan website?',tambah:tombol('Tambah pertanyaan',{grup:'0',tampil:true}),
 isian:x=>[dua('t','Pertanyaan',x,{maks:200}),dua('j','Jawaban',x,{baris:4,maks:1500}),isian('grup','Kelompok',x.grup,{jenis:'pilih',isi:{...D.grup}}),isian('beranda','Tampilkan juga di beranda',x.beranda,{jenis:'cek'}),isian('tampil','Tampilkan di website',x.tampil,{jenis:'cek'})]})},
atur(){const x=D.isi,b=el('div',{},el('section',{className:'kartu'},el('h2',{},'Kontak'),isian('wa','Nomor WhatsApp',x.wa.replace(/^62/,'0'),{jenis:'tel',kecil:'Dipakai semua tombol WhatsApp dan formulir.'}),isian('email','Email',x.email,{jenis:'email',kecil:'Boleh kosong. Muncul di bagian bawah setiap halaman.'}),isian('alamat','Alamat kantor',x.alamat,{baris:2})),
  el('section',{className:'kartu'},el('h2',{},'Media sosial'),Object.entries(D.sosial).map(([k,n])=>isian(k,n,x[k],{jenis:'url',contoh:'https://'}))),
  el('section',{className:'kartu'},el('h2',{},'Google'),isian('indeks','Izinkan Google menampilkan website ini',x.indeks,{jenis:'cek',kecil:'Nyalakan setelah semua isi diperiksa. Google perlu beberapa hari sampai minggu untuk menampilkannya.'})),
  el('section',{className:'kartu'},el('h2',{},'Cadangan'),el('p',{},'Simpan salinan semua isi dashboard, tanpa foto dan akun.'),el('a',{className:'btn polos',href:'?p=cadangan'},'Unduh cadangan')));
 formulir(kepala('Pengaturan'),b,()=>ambil(b),{lihat:'../'})},
halaman(){const g=D.grup.map((g,n)=>{const ubah=g.isi.some(s=>s.foto?D.foto[s.foto]:D.teks[s.teks]);
  return el('details',{className:'kartu grup',open:n==0},el('summary',{},el('h2',{},g.judul),ubah&&el('span',{className:'cap ya'},'Diubah')),g.isi.map(s=>{
   if(s.foto)return isianFoto(s.label,D.foto[s.foto]||s.foto,s.foto,s.foto);
   const t=D.teks[s.teks]||{},p=s.teks.length>60,o={baris:p?3:0},w=el('div',{className:'dua'},isian('id',s.label,t.id??s.teks,o),isian('en','Inggris',t.en??(t.id?'':D.en[s.teks]??''),{...o,contoh:'Kosong: tampil teks Indonesia'}));w.dataset.teks=s.teks;return w}))});
 const seo=D.seo&&el('details',{className:'kartu grup'},el('summary',{},el('h2',{},'Tampilan di Google')),isian('@judul','Judul',D.teks['@judul']?.id??D.seo['@judul'],{maks:70}),isian('@uraian','Uraian',D.teks['@uraian']?.id??D.seo['@uraian'],{baris:3,maks:200})),b=el('div',{},g,seo);
 formulir(kepala(D.judul,'Buka satu bagian, ubah teks atau fotonya, lalu simpan.',el('a',{href:'?p=halaman'},'Semua halaman')),b,()=>({teks:Object.fromEntries($$('[data-teks]',b).map(w=>[w.dataset.teks,ambil(w)])),foto:Object.fromEntries($$('.foto',b).map(w=>[w.dataset.k,w.dataset.nilai])),...(seo?ambil(seo):{})}),
  {lihat:D.hal=='bersama'||D.hal=='index'?'../':`../${D.hal}.html`,bawaan:Object.keys({...D.teks,...D.foto}).length>0&&'Kembalikan semua teks dan foto halaman ini ke bawaan?',tip:['Kosongkan sebuah kolom untuk kembali ke teks aslinya.','Kalau teks Indonesia diubah, sesuaikan juga teks Inggrisnya.']})},
foto(){kerja.append(kepala('Foto unggahan','Semua foto yang pernah diunggah lewat dashboard.'),D.foto.length?el('ul',{className:'petak'},D.foto.map(f=>el('li',{},el('img',{src:'../'+f.f,alt:'',loading:'lazy'}),f.dipakai?el('span',{className:'cap ya'},'Dipakai'):el('button',{type:'button',className:'hapus',onclick:()=>confirm('Hapus foto ini selamanya?')&&kirim({aksi:'hapus-foto',foto:f.f}).then(usai,x=>kabar(x.message,1))},'Hapus')))):el('p',{className:'kartu kosong'},'Belum ada foto yang diunggah.'))}
})[D.p]?.();
}
}
