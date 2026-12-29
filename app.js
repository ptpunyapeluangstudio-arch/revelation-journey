// Data yang paling sering diubah ada di bagian atas berkas ini.
{
const WA='6288213509165';
const KAWASAN=[
 {n:'Holyland',f:'yerusalem',a:'Matahari terbenam di atas Kota Tua Yerusalem',t:'Jejak kehidupan Yesus dan para nabi'},
 {n:'Timur Tengah',f:'petra',a:'Al-Khazneh di Petra, Yordania',t:'Padang gurun dan negeri-negeri Perjanjian Lama'},
 {n:'Asia',f:'kapadokia',a:'Balon udara di atas lembah Kapadokia, Turkiye',t:'Dari jemaat mula-mula di Asia Kecil sampai Asia Timur'},
 {n:'Eropa',f:'roma',a:'Basilika Santo Petrus di Roma saat senja',t:'Kota-kota tua dan sejarah gereja'}];
// nama, nama kota sekarang, ayat, isi surat, lintang, bujur, foto, teks alt
const KOTA=[
 ['Efesus','Selçuk','Wahyu 2:1–7','Diajak kembali kepada kasih yang semula.',37.94,27.34,'kota-efesus','Perpustakaan Celsus di Efesus'],
 ['Smirna','Izmir','Wahyu 2:8–11','Setia sampai mati, dan menerima mahkota kehidupan.',38.42,27.14,'smirna','Deretan tiang agora Smirna di Izmir'],
 ['Pergamus','Bergama','Wahyu 2:12–17','Bagi yang menang, manna tersembunyi dan batu putih.',39.13,27.18,'pergamus','Tiang Kuil Trajanus di Pergamus'],
 ['Tiatira','Akhisar','Wahyu 2:18–29','Berpegang pada apa yang ada sampai Tuhan datang.',38.92,27.84,'tiatira','Lengkungan batu Tiatira pada malam hari'],
 ['Sardis','Sart, dekat Salihli','Wahyu 3:1–6','Dipanggil untuk bangun dan menguatkan yang tersisa.',38.49,28.04,'sardis','Kompleks gimnasium Sardis'],
 ['Filadelfia','Alaşehir','Wahyu 3:7–13','Pintu yang terbuka, yang tidak dapat ditutup siapa pun.',38.35,28.52,'filadelfia','Reruntuhan Gereja Santo Yohanes di Filadelfia'],
 ['Laodikia','dekat Denizli','Wahyu 3:14–22','Teguran bagi yang suam-suam kuku: Aku berdiri di muka pintu dan mengetok.',37.84,29.11,'laodikia','Tiang yang rebah di Laodikia']];
const POLAROID=[['kota-efesus','Efesus','Perpustakaan Celsus'],['sardis','Sardis','Gimnasium Sardis'],['laodikia','Laodikia','Reruntuhan Laodikia'],['pergamus','Pergamus','Kuil Trajanus']];
const KREDIT=[
 `<a href="https://commons.wikimedia.org/wiki/File:TR.IZ.Selcuk_Ephesus_Celsus-Library_32_3x2-R_5K.jpg">Efesus</a>: Roy Egloff, CC BY-SA 4.0, langit diganti, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Agora_of_İzmir,_July_2012.jpg">Smirna</a>: 31774, CC0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Bergama_traianus_tapinak3.jpg">Pergamus</a>: Burak0458, CC BY-SA 4.0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Columns_of_Thiatira.jpg">Tiatira</a>: Pragdon, CC0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:20230429_Gymnasium_at_Sardis_4.jpg">Sardis</a>: Basak, CC BY-SA 4.0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Alaşehir_Church_of_St._John_2.jpg">Filadelfia</a>: simonjenkins, CC BY-SA 2.0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Ancient_city_of_Laodicea,_2019_08.jpg">Laodikia</a>: Gargarapalvin, CC BY-SA 4.0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Al_Khazneh_1.jpg">Petra</a>: Rudolfo Kithera, CC0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Sunset_over_Jerusalem_from_the_Mount_of_Olives_01.jpg">Yerusalem</a>: Davide Mauro, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Hot_Air_Balloons_over_Cappadocia_6.jpg">Kapadokia</a>: Slyronit, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Rome_St.Peter%27s_Basilica_at_dusk.jpg">Roma</a>: Flickr 101165136@N07, CC BY 2.0, dipotong`];
const $=s=>document.querySelector(s),wa=t=>`https://wa.me/${WA}?text=${encodeURIComponent(t)}`;

// Tepi kertas sobek: titik acak yang tetap sama setiap dimuat
const sobek=(b,atas)=>{let r=b*7919+13;const n=()=>(r=r*16807%2147483647)/2147483647,t=[];for(let x=0;x<=100;x+=2.5)t.push(`${x}% ${(n()*7).toFixed(1)}px`);if(atas)return `polygon(${t},100% 100%,0 100%)`;
 for(let y=4;y<=96;y+=4)t.push(`calc(100% - ${(n()*5).toFixed(1)}px) ${y}%`);for(let x=100;x>=0;x-=2.5)t.push(`${x}% calc(100% - ${(n()*7).toFixed(1)}px)`);for(let y=96;y>=4;y-=4)t.push(`${(n()*5).toFixed(1)}px ${y}%`);return `polygon(${t})`};

$('#reg').innerHTML=KAWASAN.map(k=>`<a href="${wa(`Halo RJ, saya ingin tahu jadwal trip ${k.n}.`)}" target="_blank" rel="noopener"><img src="img/${k.f}.jpg" alt="${k.a}" loading="lazy"><h3>${k.n}</h3><p>${k.t}</p><u>Tanya jadwal</u></a>`).join('');
document.querySelectorAll('[data-wa]').forEach(a=>{a.href=wa(a.dataset.wa);a.target='_blank';a.rel='noopener'});

// Peta: proyeksi yang sama dengan garis pantai (Natural Earth) di index.html
const xy=k=>[(k[5]-25.9)*.783*290,(39.55-k[4])*290],P=KOTA.map(xy);
const lengkung=P.slice(1).map(([x,y],i)=>{const [a,b]=P[i],s=i%2?-.16:.16;return `Q${(a+x)/2+(y-b)*s},${(b+y)/2-(x-a)*s} ${x},${y}`}).join('');
const LBL=[[-30,12,'end'],[-24,6,'end'],[0,-34,'middle'],[22,-10,'start'],[-8,46,'middle'],[24,4,'start'],[-26,30,'end']];
$('#rute').innerHTML=`<path d="M${P[0]}${lengkung}"/>`+KOTA.map((k,i)=>`<circle class="hl" cx="${P[i][0]}" cy="${P[i][1]}" r="24"/><circle cx="${P[i][0]}" cy="${P[i][1]}" r="8"/><text x="${P[i][0]+LBL[i][0]}" y="${P[i][1]+LBL[i][1]}" text-anchor="${LBL[i][2]}">${k[0]}</text>`).join('');
$('#pol').innerHTML=POLAROID.map(([f,n,a])=>`<figure><img src="img/${f}.jpg" alt="${a}" loading="lazy"><figcaption>${n}</figcaption></figure>`).join('');
$('#kota').innerHTML=KOTA.map((k,i)=>`<article><div style="clip-path:${sobek(i+1)}"><img src="img/${k[6]}.jpg" alt="${k[7]}" loading="lazy"><div style="clip-path:${sobek(i+20,1)}"><h3>${k[0]}</h3><p>${k[3]}</p><small>${k[2]}. Kini ${k[1]}.</small></div></div></article>`).join('');
const gs=$('#kota'),maju=d=>gs.scrollBy({left:d*(gs.firstElementChild.offsetWidth+24),behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'auto':'smooth'}),cek=()=>{$('#kiri').disabled=gs.scrollLeft<8;$('#kanan').disabled=gs.scrollLeft>gs.scrollWidth-gs.clientWidth-8};
$('#kiri').onclick=()=>maju(-1);$('#kanan').onclick=()=>maju(1);gs.addEventListener('scroll',cek,{passive:true});addEventListener('resize',cek);cek();
gs.addEventListener('keydown',e=>{const d={ArrowLeft:-1,ArrowRight:1}[e.key];if(d){e.preventDefault();maju(d)}});
const hd=$('header'),padat=()=>hd.classList.toggle('solid',scrollY>60);addEventListener('scroll',padat,{passive:true});padat();

$('#kredit').innerHTML=KREDIT.map(k=>`<li>${k}</li>`).join('');
const nav=$('#nav'),mn=$('#menu'),buka=v=>mn.setAttribute('aria-expanded',nav.classList.toggle('show',v));
mn.onclick=()=>buka();nav.onclick=e=>e.target.closest('a')&&buka(false);

$('#f').addEventListener('submit',e=>{e.preventDefault();
 const t='Halo RJ, saya ingin merencanakan trip.\n'+[...new FormData(e.target)].filter(x=>x[1].trim()).map(([k,v])=>`${k}: ${v.trim()}`).join('\n');
 $('#pesan').textContent=t;$('#kirim').href=wa(t);$('#hasil').hidden=false;$('#hasil').scrollIntoView({block:'nearest'})});
$('#f').addEventListener('input',()=>$('#hasil').hidden=true);
}
