// Data yang paling sering diubah ada di bagian atas berkas ini.
// Setiap teks baru perlu terjemahannya di bahasa.js.
{
const WA=RJ.wa||'6288213509165';
const src=f=>f.includes('/')?f:`img/${f}.jpg`;
// Foto galeri punya versi kecil berakhiran -640 (alat/foto.py, atau dibuat saat diunggah lewat dashboard)
const kecil=f=>/^(img\/[gt]-|unggahan\/).*\.jpg$/.test(src(f))?` srcset="${src(f)} ${src(f).startsWith('u')?1800:src(f)[4]=='t'?1200:960}w, ${src(f).replace('.jpg','-640.jpg')} 640w" sizes="(max-width:960px) 92vw, 50vw"`:'';
const KAWASAN=semua([
 {n:'Holyland',u:'holyland.html',f:'yerusalem',a:'Matahari terbenam di atas Kota Tua Yerusalem',t:'Tanah Perjanjian, jejak kehidupan Yesus dan para nabi'},
 {n:'Turkiye',u:'turkiye.html',f:'sardis',a:'Kompleks gimnasium Sardis',t:'Menelusuri Pewahyuan 7 Gereja Mula-Mula'},
 {n:'Eropa',u:'eropa.html',f:'roma',a:'Basilika Santo Petrus di Roma saat senja',t:'Mengalami Tuhan di negara-negara indah, dalam program I SEE JESUS'}]);
// nama, nama kota sekarang, ayat, isi surat, lintang, bujur, foto, teks alt
const KOTA=semua([
 ['Efesus','Selçuk','Wahyu 2:1–7','Diajak kembali kepada kasih yang semula.',37.94,27.34,'kota-efesus','Perpustakaan Celsus di Efesus'],
 ['Smirna','Izmir','Wahyu 2:8–11','Setia sampai mati, dan menerima mahkota kehidupan.',38.42,27.14,'smirna','Deretan tiang agora Smirna di Izmir'],
 ['Pergamus','Bergama','Wahyu 2:12–17','Bagi yang menang, manna tersembunyi dan batu putih.',39.13,27.18,'pergamus','Tiang Kuil Trajanus di Pergamus'],
 ['Tiatira','Akhisar','Wahyu 2:18–29','Berpegang pada apa yang ada sampai Tuhan datang.',38.92,27.84,'tiatira','Lengkungan batu Tiatira pada malam hari'],
 ['Sardis','Sart, dekat Salihli','Wahyu 3:1–6','Dipanggil untuk bangun dan menguatkan yang tersisa.',38.49,28.04,'sardis','Kompleks gimnasium Sardis'],
 ['Filadelfia','Alaşehir','Wahyu 3:7–13','Pintu yang terbuka, yang tidak dapat ditutup siapa pun.',38.35,28.52,'filadelfia','Reruntuhan Gereja Santo Yohanes di Filadelfia'],
 ['Laodikia','dekat Denizli','Wahyu 3:14–22','Teguran bagi yang suam-suam kuku: Aku berdiri di muka pintu dan mengetok.',37.84,29.11,'laodikia','Tiang yang rebah di Laodikia']]);
const POLAROID=semua([['kota-efesus','Efesus','Perpustakaan Celsus'],['sardis','Sardis','Gimnasium Sardis'],['laodikia','Laodikia','Reruntuhan Laodikia'],['pergamus','Pergamus','Kuil Trajanus']]);
// foto, judul, cerita, sumber
const KISAH=semua([
 ['kota-efesus','Paulus mengajar di Efesus','Selama dua tahun ia berbicara setiap hari di ruang kuliah Tiranus, sampai firman terdengar di seluruh Asia Kecil.','Kisah Para Rasul 19:9–10'],
 ['tiatira','Lidia berasal dari Tiatira','Penjual kain ungu ini membuka hati dan rumahnya di Filipi bagi Paulus.','Kisah Para Rasul 16:14–15'],
 ['smirna','Polikarpus setia di Smirna','Uskup Smirna ini mati sebagai martir pada abad kedua karena menolak menyangkal Kristus.','Tradisi gereja mula-mula'],
 ['laodikia','Surat yang dibacakan di Laodikia','Paulus meminta suratnya kepada jemaat Kolose dibacakan juga kepada jemaat Laodikia.','Kolose 4:16']]);
// galeri: foto, nama tempat, negara (urutan menentukan posisi di mosaik)
const GALERI=semua([
 ['g-balon','Lembah Kapadokia','Turkiye'],['g-petra','Al-Khazneh, Petra','Yordania'],['g-pergamus','Akropolis Pergamus','Turkiye'],['g-sardis','Gimnasium Sardis','Turkiye'],
 ['g-roma','Sungai Tiber dan Basilika Santo Petrus','Roma'],['g-yerusalem','Yerusalem dari Bukit Zaitun','Holyland'],['g-efesus','Perpustakaan Celsus, Efesus','Turkiye'],['g-kapadokia','Kapadokia dari udara','Turkiye'],['g-pantheon','Pantheon saat senja','Roma'],['g-smirna','Agora Smirna, Izmir','Turkiye'],
 // mulai dari sini hanya tampil di galeri.html
 ['t-makam','Taman Makam, Yerusalem','Holyland'],['t-kapernaum','Rumah ibadat Kapernaum','Holyland'],['t-korintus','Kuil Apolo, Korintus','Yunani'],['t-betlehem','Gereja Kelahiran, Betlehem','Holyland'],['t-lautmati','Laut Mati','Holyland'],['t-filipi','Reruntuhan Filipi','Yunani'],['t-nazaret','Basilika Kabar Sukacita, Nazaret','Holyland'],['t-yordan','Sungai Yordan','Holyland'],['t-atena','Areopagus, Atena','Yunani']]);
// testimoni asli dari peserta: [cerita, nama, asal kota atau gereja, trip]
// Contoh pengisian: ['Isi cerita peserta','Nama','Kota','Turkiye']
// Selama kosong, bagian ini menampilkan undangan berbagi cerita.
const TESTIMONI=semua(RJ.testimoni||[]);
const UNDANGAN=semua([['Momen yang paling membekas','Tempat, ibadah, atau percakapan yang masih Anda ingat sampai hari ini.'],['Ayat yang terasa berbeda','Bagian Alkitab yang Anda baca dengan cara baru setelah melihat tempatnya.'],['Pesan untuk calon peserta','Hal yang ingin Anda sampaikan kepada mereka yang baru akan berangkat.']]);
const KREDIT=[
 `<a href="https://commons.wikimedia.org/wiki/File:TR.IZ.Selcuk_Ephesus_Celsus-Library_32_3x2-R_5K.jpg">Efesus</a>: Roy Egloff, CC BY-SA 4.0, langit diganti, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Agora_of_İzmir,_July_2012.jpg">Smirna</a>: 31774, CC0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Bergama_traianus_tapinak3.jpg">Pergamus</a>: Burak0458, CC BY-SA 4.0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Columns_of_Thiatira.jpg">Tiatira</a>: Pragdon, CC0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:20230429_Gymnasium_at_Sardis_4.jpg">Sardis</a>: Basak, CC BY-SA 4.0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Alaşehir_Church_of_St._John_2.jpg">Filadelfia</a>: simonjenkins, CC BY-SA 2.0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Ancient_city_of_Laodicea,_2019_08.jpg">Laodikia</a>: Gargarapalvin, CC BY-SA 4.0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Al_Khazneh_1.jpg">Petra</a>: Rudolfo Kithera, CC0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Sunset_over_Jerusalem_from_the_Mount_of_Olives_01.jpg">Yerusalem</a>: Davide Mauro, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Bergama_(Pergamon)_Antik_Kenti.jpg">Latar akropolis Pergamus</a>: Ferit Baycuman, CC BY-SA 4.0, langit diganti, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Hot_Air_Balloons_over_Cappadocia_6.jpg">Kapadokia</a>: Slyronit, CC BY-SA 4.0, dipotong, warna diubah`,
 `<a href="https://commons.wikimedia.org/wiki/File:Rome_St.Peter%27s_Basilica_at_dusk.jpg">Roma</a>: Flickr 101165136@N07, CC BY 2.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Jerusalem_panorama_from_Mount_of_Olives_07112018.jpg">Galeri: Yerusalem dari Bukit Zaitun</a>: Beko, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Hot_Air_Balloons_over_Cappadocia_3.jpg">Galeri: Lembah Kapadokia</a>: Slyronit, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:The_Pantheon_at_dusk.jpg">Galeri: Pantheon</a>: Dark Rome Tours &amp; Walks, CC BY 2.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Efes_Celsus_Kütüphanesi.jpg">Galeri: Perpustakaan Celsus</a>: Hamdigumus, CC0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:The_Bath-Gymnasium_complex_at_Sardis,_late_2nd_-_early_3rd_century_AD,_Sardis,_Turkey_(17098680002).jpg">Galeri: Gimnasium Sardis</a>: Carole Raddato, CC BY-SA 2.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Acropolis_columns_of_Pergamon.jpg">Galeri: Akropolis Pergamus</a>: Antoloji, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Al_Khazna_(The_Treasury).jpg">Galeri: Al-Khazneh</a>: Qais E. Tweissi, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Cappadocia_Aerial_View_Landscape.jpg">Galeri: Kapadokia dari udara</a>: Benh Lieu Song, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Smyrna_Agora.jpg">Galeri: Agora Smirna</a>: Arkiyolok, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Ponte_Vittorio_Emanuele_II_San_Pietro,_Rome,_Italy.jpg">Galeri: Sungai Tiber</a>: Jebulon, CC BY-SA 3.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Jerusalem_Garden_Tomb_(43300924231).jpg">Taman Makam</a>: Gary Todd, CC0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Church_of_the_Nativity_(Bethlehem,_2008).jpg">Betlehem</a>: Berthold Werner, domain publik, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Nazareth_Basilica_of_the_Annunciation_Israel_2010.jpg">Nazaret</a>: Miłośnik Podróży, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Ruins_of_the_White_Synagoge_in_Capernaum_(34682858815).jpg">Kapernaum</a>: Eduard Marmet, CC BY-SA 2.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:127031_qasr_al-yahud_-_baptismal_site_in_jordan_PikiWiki_Israel.jpg">Sungai Yordan</a>: שלמה רודד, CC BY 2.5, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:2022-11-15_10-02-43_JO_day3_Dead_Sea_JH_(52594775449).jpg">Laut Mati</a>: Jan Helebrant, CC0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Αρχαία.jpg">Filipi</a>: Stavasile, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:At_the_foot_of_the_Areopagus_on_July_25,_2020.jpg">Atena</a>: George E. Koronaios, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Korinth_BW_2017-10-10_10-54-58.jpg">Korintus</a>: Berthold Werner, CC BY-SA 3.0, dipotong`];
const $=s=>document.querySelector(s),wa=t=>`https://wa.me/${WA}?text=${encodeURIComponent(t)}`;

if($('#reg'))$('#reg').innerHTML=KAWASAN.map(k=>`<a href="${k.u}"><img src="img/${k.f}.jpg" alt="${k.a}" loading="lazy"><h3>${k.n}</h3><p>${k.t}</p><u>${t('Lihat perjalanan')}</u></a>`).join('');
document.querySelectorAll('[data-wa]').forEach(a=>{a.href=wa(a.dataset.wa);a.target='_blank';a.rel='noopener'});

if($('#rute')){
// Peta: proyeksi yang sama dengan garis pantai (Natural Earth) di index.html
const xy=k=>[(k[5]-25.9)*.783*290,(39.55-k[4])*290],P=KOTA.map(xy);
const lengkung=P.slice(1).map(([x,y],i)=>{const [a,b]=P[i],s=i%2?-.16:.16;return `Q${(a+x)/2+(y-b)*s},${(b+y)/2-(x-a)*s} ${x},${y}`}).join('');
const LBL=[[-30,12,'end'],[-24,6,'end'],[0,-34,'middle'],[22,-10,'start'],[-8,46,'middle'],[24,4,'start'],[-26,30,'end']];
$('#rute').innerHTML=`<path d="M${P[0]}${lengkung}"/>`+KOTA.map((k,i)=>`<circle class="hl" cx="${P[i][0]}" cy="${P[i][1]}" r="24"/><circle cx="${P[i][0]}" cy="${P[i][1]}" r="8"/><text x="${P[i][0]+LBL[i][0]}" y="${P[i][1]+LBL[i][1]}" text-anchor="${LBL[i][2]}">${k[0]}</text>`).join('');
$('#pol').innerHTML=POLAROID.map(([f,n,a])=>`<figure><img src="img/${f}.jpg" alt="${a}" loading="lazy"><figcaption>${n}</figcaption></figure>`).join('');
}
if($('#kota')){
// Tujuh surat: kartu bertumpuk, yang terpilih di depan
const N=KOTA.length,kt=$('#kota');let kini=0;
kt.innerHTML=KOTA.map((k,i)=>`<article data-i="${i}"><img src="img/${k[6]}.jpg" alt="${k[7]}" loading="lazy"><div><h3>${k[0]}</h3><p>${k[3]}</p><small>${k[2]}<br>${t('Kini')} ${k[1]}</small></div></article>`).join('');
$('#titik').innerHTML=KOTA.map((k,i)=>`<button data-i="${i}" aria-label="${k[0]}"></button>`).join('');
const pilih=(n,suara=true)=>{kini=(n+N)%N;[...kt.children].forEach((c,i)=>{let o=(i-kini+N)%N;if(o>N/2)o-=N;c.dataset.o=o;c.style.setProperty('--o',o);c.style.setProperty('--a',Math.abs(o));c.style.zIndex=9-Math.abs(o)});
 [...$('#titik').children].forEach((b,i)=>b.setAttribute('aria-current',i==kini));if(suara)$('#kini').textContent=`${KOTA[kini][0]}. ${KOTA[kini][3]} ${KOTA[kini][2]}.`};
$('#kiri').onclick=()=>pilih(kini-1);$('#kanan').onclick=()=>pilih(kini+1);
let x0=null,geser=false;
kt.addEventListener('pointerdown',e=>{x0=e.clientX;geser=false});
kt.addEventListener('pointerup',e=>{if(x0==null)return;const d=e.clientX-x0;x0=null;if(Math.abs(d)>40){geser=true;pilih(kini+(d<0?1:-1))}});
kt.addEventListener('pointercancel',()=>x0=null);
kt.addEventListener('click',e=>{const c=e.target.closest('article');if(c&&!geser)pilih(+c.dataset.i)});
$('#titik').onclick=e=>e.target.dataset.i&&pilih(+e.target.dataset.i);
kt.addEventListener('keydown',e=>{const d={ArrowLeft:-1,ArrowRight:1}[e.key];if(d){e.preventDefault();pilih(kini+d)}});
pilih(0,false);
}
if($('#alur'))$('#alur').innerHTML=KISAH.map(([f,n,c,y])=>`<li><img src="img/${f}.jpg" alt="" loading="lazy"><div><h3>${n}</h3><p>${c}</p><small>${y}</small></div></li>`).join('');
if($('#cepat'))$('#cepat').addEventListener('submit',e=>{e.preventDefault();for(const k of['tuju','waktu','orang'])$('#'+k).value=$('#c-'+k).value;$('#hasil').hidden=true;$('#rencana').scrollIntoView();$('#nama').focus({preventScroll:true})});
// Testimoni
const aman=s=>s.replace(/[&<>"]/g,c=>`&#${c.charCodeAt()};`);
if($('#testi')){
$('#tket').textContent=t(TESTIMONI.length?'Dituturkan langsung oleh mereka yang sudah berangkat.':'Pernah berangkat bersama kami? Cerita Anda bisa menguatkan calon peserta berikutnya.');
$('#testi').innerHTML=TESTIMONI.length?TESTIMONI.map(([c,n,k,p])=>`<blockquote><p>${aman(c)}</p><footer><b>${aman(n)}</b>${aman([k,p].filter(Boolean).join(', '))}</footer></blockquote>`).join(''):
 UNDANGAN.map(([j,c])=>`<a href="${wa(`${t('Halo RJ, saya ingin berbagi cerita perjalanan.')}\n${j}: `)}" target="_blank" rel="noopener"><h3>${j}</h3><p>${c}</p><u>${t('Kirim cerita')}</u></a>`).join('');
}
if($('#mosaik')){
// Galeri
// Beranda menampilkan sepuluh foto pertama, galeri.html menampilkan semuanya dengan saringan
const GAL=RJ.galeri?semua(RJ.galeri):GALERI,penuh='semua' in $('#mosaik').dataset,KAW={Holyland:0,'Holy Land':0,Turkiye:1,Roma:2,Rome:2,Yunani:2,Greece:2};
$('#mosaik').innerHTML=(penuh?GAL:GAL.slice(0,10)).map(([f,n,g,k],i)=>`<button data-i="${i}" data-k="${k??KAW[g]??''}" aria-label="${t('Perbesar foto')} ${n}"><img src="${src(f)}"${kecil(f)} alt="${n}${g&&', '+g}" loading="lazy"><span><b>${n}</b>${g}</span></button>`).join('');
const bs=$('#besar');let ft=0;const tampil=()=>[...$('#mosaik').children].filter(b=>!b.hidden).map(b=>+b.dataset.i);
const geserFoto=d=>{const u=tampil();foto(u[(u.indexOf(ft)+d+u.length)%u.length])};
const foto=n=>{ft=n;const [f,a,g]=GAL[ft];$('#bfoto').src=src(f);$('#bfoto').alt=$('#bket').textContent=g?`${a}, ${g}`:a};
$('#mosaik').onclick=e=>{const b=e.target.closest('button');if(b){foto(+b.dataset.i);bs.showModal()}};
$('#bkiri').onclick=()=>geserFoto(-1);$('#bkanan').onclick=()=>geserFoto(1);
if($('.saring'))$('.saring').onclick=e=>{const k=e.target.dataset.k;if(k==null)return;[...$('.saring').children].forEach(b=>b.setAttribute('aria-pressed',b==e.target));[...$('#mosaik').children].forEach(b=>b.hidden=k!==''&&b.dataset.k!==k)};
$('#tutup').onclick=()=>bs.close();
bs.addEventListener('click',e=>e.target==bs&&bs.close());bs.addEventListener('keydown',e=>{const d={ArrowLeft:-1,ArrowRight:1}[e.key];if(d)geserFoto(d)});
}
// Foto kartu yang diganti lewat dashboard
if(RJ.foto)document.querySelectorAll('main img').forEach(i=>{if(i.closest('#mosaik'))return;const f=RJ.foto[i.getAttribute('src')];if(f)i.src=f});
// Latar foto diunduh saat bagiannya hampir terlihat
const lt=document.querySelectorAll('.trip,.surat,.kisah,.tujuan,.testi,.faq,.plan,.ajak'),pg=new IntersectionObserver(x=>x.forEach(e=>{if(e.isIntersecting){e.target.classList.add('dekat');pg.unobserve(e.target)}}),{rootMargin:'600px 0px'});lt.forEach(e=>pg.observe(e));
const hd=$('header'),padat=()=>hd.classList.toggle('solid',scrollY>60);addEventListener('scroll',padat,{passive:true});padat();

$('#kredit').innerHTML=KREDIT.map(k=>`<li>${LANG=='id'?k:k.replace('langit diganti','sky replaced').replace('warna diubah','colours changed').replace('dipotong','cropped').replace('domain publik','public domain')}</li>`).join('');
document.querySelectorAll('#nav a,.peta-situs a').forEach(a=>a.pathname==location.pathname&&a.setAttribute('aria-current','page'));
const nav=$('#nav'),mn=$('#menu'),buka=v=>mn.setAttribute('aria-expanded',nav.classList.toggle('show',v));
mn.onclick=()=>buka();nav.onclick=e=>e.target.closest('a')&&buka(false);

if($('#f')){
// kontak.html?tujuan=turkiye langsung memilih tujuan di formulir
const pil=['holyland','turkiye','eropa'].indexOf(new URLSearchParams(location.search).get('tujuan'));if(pil>=0)$('#tuju').selectedIndex=pil;
$('#f').addEventListener('submit',e=>{e.preventDefault();
 const psn=t('Halo RJ, saya ingin merencanakan trip.')+'\n'+[...new FormData(e.target)].filter(x=>x[1].trim()).map(([k,v])=>`${t(k)}: ${v.trim()}`).join('\n');
 $('#pesan').textContent=psn;$('#kirim').href=wa(psn);$('#hasil').hidden=false;$('#hasil').scrollIntoView({block:'nearest'})});
$('#f').addEventListener('input',()=>$('#hasil').hidden=true);
}
}
